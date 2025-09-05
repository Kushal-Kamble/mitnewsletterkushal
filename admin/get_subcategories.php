<?php
require_once "../config.php";

$cat_id = intval($_GET['cat_id'] ?? 0);

$subcats = [];

if ($cat_id > 0) {
    $stmt = $conn->prepare("SELECT DISTINCT subcategory 
                             FROM posts 
                             WHERE category_id = ? AND subcategory <> '' 
                             ORDER BY subcategory ASC");
    $stmt->bind_param("i", $cat_id);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $subcats[] = $row['subcategory'];
    }
    $stmt->close();
}

header('Content-Type: application/json');
echo json_encode($subcats, JSON_UNESCAPED_UNICODE);
