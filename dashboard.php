<?php
header("Content-Type: application/json");
include "config.php";

$total = $conn->query("SELECT COUNT(*) AS t FROM fabric_scans")->fetch_assoc()['t'];
$defects = $conn->query("SELECT COUNT(*) AS d FROM fabric_scans WHERE result='DEFECT'")->fetch_assoc()['d'];
$passed = $conn->query("SELECT COUNT(*) AS p FROM fabric_scans WHERE result='PASS'")->fetch_assoc()['p'];

$defectRate = ($total > 0) ? round(($defects / $total) * 100, 2) : 0;

echo json_encode([
    "status" => "success",
    "data" => [
        "total_scans" => $total,
        "defects_found" => $defects,
        "passed" => $passed,
        "defect_rate" => $defectRate . "%"
    ]
]);
?>
