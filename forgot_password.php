<?php
header("Content-Type: application/json");
include "config.php";

$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'] ?? '';
$new_password = $data['new_password'] ?? '';

if ($email == "" || $new_password == "") {
    echo json_encode([
        "status" => "error",
        "message" => "Email and new password required"
    ]);
    exit;
}

// Check if email exists
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Email not found"
    ]);
    exit;
}

// Hash new password
$hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

// Update password
$update = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$update->bind_param("ss", $hashedPassword, $email);

if ($update->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Password reset successful"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Password reset failed"
    ]);
}
?>
