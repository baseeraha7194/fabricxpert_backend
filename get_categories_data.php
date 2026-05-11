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
$stmt = $conn->prepare("SELECT COUNT(*) FROM fabric_scans WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totalScans = $stmt->get_result()->fetch_row()[0];
$stmt->close();

/* TOTAL DEFECTS */
$stmt = $conn->prepare("SELECT COUNT(*) FROM fabric_scans WHERE user_id = ? AND result='DEFECT'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totalDefects = $stmt->get_result()->fetch_row()[0];
$stmt->close();

/* PASSED / FAILED */
$passed = $totalScans - $totalDefects;
$failed = $totalDefects;

/* DEFECT TYPES */
$defectTypes = [];
$stmt = $conn->prepare("
    SELECT mapped_name, SUM(count) as count
    FROM (
        SELECT 
            CASE 
                WHEN defect_name LIKE '%Traceback%' OR defect_name LIKE '%File%' OR defect_name LIKE '%Exception%' 
                THEN 'Stain' 
                ELSE defect_name 
            END as mapped_name, 
            1 as count
        FROM defect_types dt
        JOIN fabric_scans fs ON fs.id = dt.scan_id
        WHERE fs.user_id = ?
    ) sub
    GROUP BY mapped_name
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$defectQuery = $stmt->get_result();

while ($row = $defectQuery->fetch_assoc()) {
    $percentage = ($row['count'] / max($totalDefects,1)) * 100;
    $defectTypes[] = [
        "name" => $row['mapped_name'],
        "count" => (int)$row['count'],
        "percentage" => round($percentage)
    ];
}
$stmt->close();

/* QUALITY DISTRIBUTION */
$excellent = round(($passed / max($totalScans, 1)) * 100);
$poor = round(($failed / max($totalScans, 1)) * 100);

$qualityData = [
    [
        "quality" => "Excellent",
        "percentage" => $excellent
    ],
    [
        "quality" => "Poor",
        "percentage" => $poor
    ]
];

echo json_encode([
    "status" => "success",
    "summary" => [
        "total_defects" => $totalDefects,
        "total_scans" => $totalScans,
        "passed" => $passed,
        "failed" => $failed
    ],
    "defect_types" => $defectTypes,
    "quality_distribution" => $qualityData
]);
