<?php
header("Content-Type: application/json");
include "config.php";

/* READ JSON BODY */
$input = json_decode(file_get_contents("php://input"), true);

$user_id = $input['user_id'] ?? null;
$days    = $input['days'] ?? 7; // default = 7 days

if (!$user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID missing"
    ]);
    exit;
}

/* DATE CONDITION */
$dateCondition = "created_at >= DATE_SUB(CURDATE(), INTERVAL $days DAY)";

/* TOTAL SCANS */
$totalScansQuery = "
    SELECT COUNT(*) 
    FROM fabric_scans 
    WHERE user_id = $user_id AND $dateCondition
";
$totalScans = $conn->query($totalScansQuery)->fetch_row()[0];

/* DEFECT SCANS */
$defectScansQuery = "
    SELECT COUNT(*) 
    FROM fabric_scans 
    WHERE user_id = $user_id 
    AND result = 'DEFECT'
    AND $dateCondition
";
$defects = $conn->query($defectScansQuery)->fetch_row()[0];

/* PASSED SCANS */
$passed = $totalScans - $defects;

/* SUCCESS RATE */
$successRate = ($totalScans > 0)
    ? round(($passed / $totalScans) * 100, 2) . "%"
    : "0%";

/* DAILY STATS */
$dailyStatsQuery = "
    SELECT 
        DATE(created_at) AS scan_date,
        SUM(result='DEFECT') AS defects,
        SUM(result='PASS') AS passed
    FROM fabric_scans
    WHERE user_id = $user_id
    AND $dateCondition
    GROUP BY DATE(created_at)
    ORDER BY scan_date ASC
";

$dailyStatsResult = $conn->query($dailyStatsQuery);
$dailyStats = [];

while ($row = $dailyStatsResult->fetch_assoc()) {
    $dailyStats[] = [
        "date"    => date("m/d", strtotime($row['scan_date'])),
        "defects" => (int)$row['defects'],
        "passed"  => (int)$row['passed']
    ];
}

/* FINAL RESPONSE */
echo json_encode([
    "status" => "success",
    "summary" => [
        "total_scans"  => (int)$totalScans,
        "defects"      => (int)$defects,
        "passed"       => (int)$passed,
        "success_rate" => $successRate
    ],
    "daily_stats" => $dailyStats
]);

