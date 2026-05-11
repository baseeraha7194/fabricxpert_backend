<?php
header("Content-Type: application/json");
include "config.php";

$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$full_name = $data['full_name'] ?? '';
$age = $data['age'] ?? '';
$profile_image = $data['profile_image'] ?? '';

if ($email == "" || $password == "" || $full_name == "" || $age == "") {
    echo json_encode([
        "status" => "error",
        "message" => "All required fields must be filled"
    ]);
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check email exists
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Email already registered"
    ]);
    exit;
}

// Insert user
$stmt = $conn->prepare(
    "INSERT INTO users (email, password, full_name, age, profile_image) VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param("sssis", $email, $hashedPassword, $full_name, $age, $profile_image);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Account created successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Signup failed"
    ]);
}
?>
