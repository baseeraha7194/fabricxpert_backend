<?php
header("Content-Type: application/json");
include "config.php";

$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID missing"
    ]);
    exit;
}

$sql = "
SELECT
    COUNT(*) AS total_items,
    SUM(stock_status = 'IN_STOCK') AS in_stock,
    SUM(stock_status = 'LOW') AS low_stock,
    SUM(stock_status = 'CRITICAL') AS critical
FROM inventory
WHERE user_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

echo json_encode([
    "status" => "success",
    "data" => $result
]);
