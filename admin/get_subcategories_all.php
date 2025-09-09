<?php
// admin/get_subcategories_all.php
require_once "../config.php";
header('Content-Type: application/json; charset=utf-8');

// posts.category_id → categories.name mapping
// Ye tumhare categories table ke "id" aur "name" ke hisaab se match hoga
$categories = [
    "this_week"   => ["label" => "This Week’s Insights", "id" => 1],
    "quick_bytes" => ["label" => "Quick Bytes",          "id" => 2],
    "ai_tip"      => ["label" => "AI Tip of the Week",   "id" => 3],
    "toolbox"     => ["label" => "Toolbox",              "id" => 4],
    "market_news" => ["label" => "Market News",          "id" => 5],
    "wellness"    => ["label" => "Wellnessbyte",         "id" => 6],
    "quote"       => ["label" => "Quote of the Day",     "id" => 7]
];

$data = [];

foreach ($categories as $key => $meta) {
    $cat_id = (int)$meta['id'];
    $subcats = [];

    // Distinct subcategories from posts table
    $sql = "SELECT subcategory, DATE(created_at) AS created_date
            FROM posts
            WHERE category_id = $cat_id 
              AND subcategory <> ''
            GROUP BY subcategory
            ORDER BY subcategory ASC";

    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $subcatName = $row['subcategory'];
            $created    = $row['created_date'];

            // Check if this subcategory already used in newsletter_master
            $used = 0;
            $check_sql = "
                SELECT id 
                FROM newsletter_master 
                WHERE category_id = $cat_id 
                  AND subcategory = '".$conn->real_escape_string($subcatName)."' 
                LIMIT 1";
            $check = $conn->query($check_sql);

            if ($check && $check->num_rows > 0) {
                $used = 1;
            }

            $subcats[] = [
                "name"         => $subcatName,
                "is_used"      => $used,
                "created_date" => $created
            ];
        }
    }

    $data[$key] = $subcats;
}

echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
