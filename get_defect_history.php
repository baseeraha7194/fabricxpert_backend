<?php
header("Content-Type: application/json");
include "config.php";

/* READ RAW JSON BODY */
$input = json_decode(file_get_contents("php://input"), true);

$user_id = $input['user_id'] ?? null;
$filter  = $input['filter'] ?? 'all';

if (!$user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID missing"
    ]);
    exit;
}

/* BASE QUERY */
$sql = "SELECT id, image_path, result, defects, quality, created_at 
        FROM fabric_scans 
        WHERE user_id = ?";

/* FILTER CONDITIONS */
if ($filter === "defects") {
    $sql .= " AND result = 'DEFECT'";
} elseif ($filter === "no_defects") {
    $sql .= " AND result = 'PASS'";
} elseif ($filter === "today") {
    $sql .= " AND DATE(created_at) = CURDATE()";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = [
        "id"        => $row['id'],
        "status"    => $row['result'],
        "defects"   => (int)$row['defects'],
        "quality"   => $row['quality'],
        "date"      => $row['created_at'],
        "image"     => $row['image_path']
    ];
}

echo json_encode([
    "status" => "success",
    "data"   => $data
]);
?>
