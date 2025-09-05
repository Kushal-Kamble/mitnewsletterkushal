<?php
require_once "../config.php";
$cat_id = intval($_GET['cat_id'] ?? 0);

$subcats = [];
if ($cat_id > 0) {
    $sql = "SELECT DISTINCT subcategory FROM posts WHERE category_id=$cat_id AND subcategory<>'' ORDER BY subcategory ASC";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) {
        $subcats[] = $row['subcategory'];
    }
}
header('Content-Type: application/json');
echo json_encode($subcats);
