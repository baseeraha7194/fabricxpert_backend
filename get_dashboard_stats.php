<?php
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

/* TOTAL SCANS */
$total = $conn->query(
    "SELECT COUNT(*) FROM fabric_scans WHERE user_id = $user_id"
)->fetch_row()[0];

/* DEFECTS FOUND */
$defects = $conn->query(
    "SELECT COUNT(*) FROM fabric_scans 
     WHERE user_id = $user_id AND result='DEFECT'"
)->fetch_row()[0];

/* DEFECT RATE */
$defectRate = ($total > 0)
    ? round(($defects / $total) * 100, 2)
    : 0.00;

echo json_encode([
    "status" => "success",
    "data" => [
        "total_scans" => $total,
        "defects_found" => $defects,
        "defect_rate" => $defectRate
    ]
]);
