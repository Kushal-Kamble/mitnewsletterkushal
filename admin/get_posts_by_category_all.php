<?php
require_once "../config.php";
header('Content-Type: application/json; charset=utf-8');

$cat_id = intval($_GET['cat_id'] ?? 0);

$posts = [];
if ($cat_id > 0) {
    $sql = "SELECT id, title, subcategory 
            FROM posts 
            WHERE category_id=$cat_id AND status='published' 
            ORDER BY created_at DESC";
    $res = $conn->query($sql);

    while ($row = $res->fetch_assoc()) {
        $posts[] = [
            "id"   => $row['id'],
            "title"=> $row['title'],
            "subcategory" => $row['subcategory']
        ];
    }
}

echo json_encode($posts, JSON_UNESCAPED_UNICODE);
