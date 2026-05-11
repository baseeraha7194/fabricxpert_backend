<?php
error_reporting(0);
header("Content-Type: application/json");
include "config.php";

$data = json_decode(file_get_contents("php://input"), true);

$user_id   = $data['user_id'] ?? null;
$item_name = $data['item_name'] ?? null;
$sku       = $data['sku'] ?? null;
$category  = $data['category'] ?? null;
$quantity  = $data['quantity'] ?? null;

if (!$user_id || !$item_name || !$sku || !$category || $quantity === null) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing fields"
    ]);
    exit;
}

/* INSERT */
$stmt = $conn->prepare(
    "INSERT INTO stock_items (user_id, item_name, sku, category, quantity)
     VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "isssi",
    $user_id,
    $item_name,
    $sku,
    $category,
    $quantity
);

$stmt->execute();

echo json_encode([
    "status" => "success",
    "message" => "Item added"
]);
