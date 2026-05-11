<?php
error_reporting(0);
header("Content-Type: application/json");
include "config.php";

$input = json_decode(file_get_contents("php://input"), true);
$user_id = $input['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID missing"
    ]);
    exit;
}

/* SUMMARY COUNTS */
$summaryQuery = $conn->query(
    "SELECT 
        COUNT(*) as total_items,
        SUM(CASE WHEN quantity > 10 THEN 1 ELSE 0 END) as in_stock,
        SUM(CASE WHEN quantity BETWEEN 6 AND 10 THEN 1 ELSE 0 END) as low_stock,
        SUM(CASE WHEN quantity BETWEEN 1 AND 5 THEN 1 ELSE 0 END) as critical,
        SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) as out_of_stock
     FROM stock_items WHERE user_id=$user_id"
);

$summary = $summaryQuery->fetch_assoc();

$totalItems = (int)($summary['total_items'] ?? 0);
$inStock = (int)($summary['in_stock'] ?? 0);
$lowStock = (int)($summary['low_stock'] ?? 0);
$critical = (int)($summary['critical'] ?? 0);
$outOfStock = (int)($summary['out_of_stock'] ?? 0);

/* STOCK LIST */
$items = [];
$query = $conn->query(
    "SELECT item_name, sku, category, quantity 
     FROM stock_items WHERE user_id=$user_id"
);

while ($row = $query->fetch_assoc()) {
    $quantity = (int)($row['quantity'] ?? 0);
    if ($quantity == 0) {
        $status = "Out of Stock";
    } elseif ($quantity <= 5) {
        $status = "Critical";
    } elseif ($quantity <= 10) {
        $status = "Low Stock";
    } else {
        $status = "In Stock";
    }
    $row['status'] = $status;
    $items[] = $row;
}

echo json_encode([
    "status" => "success",
    "summary" => [
        "total_items" => $totalItems,
        "in_stock" => $inStock,
        "low_stock" => $lowStock,
        "critical" => $critical,
        "out_of_stock" => $outOfStock
    ],
    "items" => $items
]);
