<?php
// admin/newsletter_send_helper_all.php
require_once __DIR__ . "/../inc/mailer.php";

function send_newsletter_all_now(int $newsletter_id, mysqli $conn, string $BASE_URL): bool {
    // Load newsletter
    $stmt = $conn->prepare("SELECT * FROM newsletter_master WHERE id=?");
    $stmt->bind_param("i", $newsletter_id);
    $stmt->execute();
    $nl = $stmt->get_result()->fetch_assoc();
    if (!$nl) return false;

    // Decode sections JSON
    $sections = [];
    if (!empty($nl['sections_json'])) {
        $sections = json_decode($nl['sections_json'], true);
    }

    // Hero image
    $hero = $nl['image'] 
        ? "<img src='" . htmlspecialchars($nl['image']) . "' style='width:100%;border-radius:10px;margin:10px 0'>" 
        : "";

    // Video link (thumbnail + button)
    $videoBlock = "";
    if (!empty($nl['video'])) {
        $ytId = "";
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([a-zA-Z0-9_-]+)/', $nl['video'], $m)) {
            $ytId = $m[1];
        }
        if ($ytId) {
            $thumb = "https://img.youtube.com/vi/" . $ytId . "/hqdefault.jpg";
            $videoBlock = "
            <div style='margin:20px 0;text-align:center;'>
                <a href='" . htmlspecialchars($nl['video']) . "' target='_blank'>
                    <img src='{$thumb}' alt='Watch Video' style='max-width:100%;border-radius:8px;'>
                </a>
                <br>
                <a href='" . htmlspecialchars($nl['video']) . "' target='_blank'
                   style='display:inline-block;margin-top:8px;padding:10px 15px;
                          background:#e63946;color:#fff;text-decoration:none;border-radius:6px;'>
                    ▶ Watch Video
                </a>
            </div>";
        } else {
            $videoBlock = "
            <div style='margin:20px 0;text-align:center;'>
                <a href='" . htmlspecialchars($nl['video']) . "' target='_blank'
                   style='display:inline-block;padding:10px 15px;
                          background:#e63946;color:#fff;text-decoration:none;border-radius:6px;'>
                    🎬 Watch Video
                </a>
            </div>";
        }
    }

    // Categories labels
    $categories = [
        "this_week"   => "This Week’s Insights",
        "quick_bytes" => "Quick Bytes",
        "ai_tip"      => "AI Tip of the Week",
        "toolbox"     => "Toolbox",
        "market_news" => "Market News",
        "wellness"    => "Wellnessbyte",
        "quote"       => "Quote of the Day"
    ];

    // Build sections HTML
    $sectionsHtml = "";
    $plainText = "";
    foreach ($categories as $key => $label) {
        if (empty($sections[$key]['content'])) continue;

        $subcat = $sections[$key]['subcategory'] ?? '';
        $content = $sections[$key]['content'] ?? '';
        $postId = $sections[$key]['post_id'] ?? null;

        // Try to get post link if post_id exists
        $postLink = null;
        if ($postId) {
            $pstmt = $conn->prepare("SELECT id, slug FROM posts WHERE id=?");
            $pstmt->bind_param("i", $postId);
            $pstmt->execute();
            $post = $pstmt->get_result()->fetch_assoc();
            if ($post) {
                $postLink = rtrim($BASE_URL, '/') . "/public/post.php?id=" . $post['id'];
            }
        }

        // Section HTML
        $sectionsHtml .= "
        <div style='margin:25px 0'>
          <h3 style='color:#222;margin:0 0 6px 0;font-size:18px'>{$label}</h3>";
        if ($subcat) {
            $sectionsHtml .= "<div style='color:#777;font-size:13px;margin-bottom:6px'>".htmlspecialchars($subcat)."</div>";
        }
        $sectionsHtml .= "<div style='line-height:1.6;color:#333;font-size:14px'>{$content}</div>";
        if ($postLink) {
            $sectionsHtml .= "
            <div style='margin-top:10px'>
              <a href='{$postLink}' style='background:#fd5402;color:#fff;padding:10px 15px;
                 border-radius:6px;text-decoration:none;display:inline-block'>
                Read more →
              </a>
            </div>";
        }
        $sectionsHtml .= "</div>";

        // Plain text
        $plainText .= "\n\n=== {$label} ===\n";
        if ($subcat) $plainText .= "({$subcat})\n";
        $plainText .= strip_tags($content);
        if ($postLink) $plainText .= "\nRead more: {$postLink}";
    }

    // Build HTML template
    $html_template = "
    <div style='font-family:Arial,sans-serif;background:#f5f7fb;padding:20px'>
      <div style='max-width:640px;margin:auto;background:#fff;border-radius:12px;padding:20px'>
        <h2 style='margin:0 0 6px 0;color:#333'>".htmlspecialchars($nl['title'])."</h2>
        <div style='color:#666;font-size:13px;margin-bottom:8px'>Newsletter</div>
        {$hero}
        {$videoBlock}
        {$sectionsHtml}
        <hr style='margin:18px 0;border:none;border-top:1px solid #eee'>
        <div style='color:#999;font-size:12px;margin-top:16px;text-align:center'>
          You are receiving this because you subscribed. 
          <br>Unsubscribe: <a href='".rtrim($BASE_URL,'/')."/public/unsubscribe.php?email={email}' style='color:#666'>Unsubscribe</a>
        </div>
      </div>
    </div>";

    // Alt version
    $alt_template = strip_tags($nl['title']) . "\n\n" . $plainText;

    // Get subscribers
    $subs = $conn->query("SELECT name,email FROM subscribers WHERE status=1");

    $okCount=0; $failCount=0;
    while($s = $subs->fetch_assoc()){
        $email = $s['email'];
        $name = $s['name'] ?? '';

        // personalize unsubscribe
        $html = str_replace('{email}', urlencode($email), $html_template);
        $alt  = str_replace('{email}', urlencode($email), $alt_template);

        $ok = sendMailHTML($email, $name, $nl['title'], $html, $alt);

        // log
        $lg = $conn->prepare("INSERT INTO newsletter_logs (newsletter_id, subscriber_email, status, error_msg) VALUES (?, ?, ?, ?)");
        if ($ok) {
            $status='sent'; $err=NULL; $okCount++;
        } else {
            $status='failed'; $err='mailer_error'; $failCount++;
        }
        $lg->bind_param("isss", $newsletter_id, $email, $status, $err);
        $lg->execute();

        usleep(150000); // throttle
    }

    // update newsletter status
    $new_status = $failCount>0 && $okCount===0 ? 'failed' : 'sent';
    $u = $conn->prepare("UPDATE newsletter_master SET sent_status=? WHERE id=?");
    $u->bind_param("si", $new_status, $newsletter_id);
    $u->execute();

    return $okCount>0;
}
