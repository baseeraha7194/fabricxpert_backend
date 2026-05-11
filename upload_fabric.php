<?php
header("Content-Type: application/json");
include "config.php";

// Check user id
$user_id = $_POST['user_id'] ?? 0;

if ($user_id == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "User ID missing"
    ]);
    exit;
}

// Check image
if (!isset($_FILES['image'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Image not provided"
    ]);
    exit;
}

// Get image data
$imageData = file_get_contents($_FILES['image']['tmp_name']);
if ($imageData === false) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to read image data"
    ]);
    exit;
}

// Dummy AI result (for project)
$result = (rand(0,1) == 1) ? "PASS" : "DEFECT";

// Insert into database
$stmt = $conn->prepare(
    "INSERT INTO fabric_scans (user_id, image_data, result) VALUES (?, ?, ?)"
);
if (!$stmt) {
    echo json_encode([
        "status" => "error",
        "message" => "Prepare failed: " . $conn->error
    ]);
    exit;
}
$stmt->bind_param("isb", $user_id, $imageData, $result);
$stmt->send_long_data(1, $imageData);
if (!$stmt->execute()) {
    echo json_encode([
        "status" => "error",
        "message" => "Execute failed: " . $stmt->error
    ]);
    exit;
}

// Response
echo json_encode([
    "status" => "success",
    "message" => "Fabric uploaded successfully",
    "result" => $result
]);
?>