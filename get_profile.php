<?php
error_reporting(0);
ini_set('display_errors', 0);
header("Content-Type: application/json");
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

include "config.php";

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    /* READ JSON BODY */
    $input = json_decode(file_get_contents("php://input"), true);

    // Also try to get from POST if JSON parsing failed
    if (!$input) {
        $input = $_POST;
    }

    $user_id = $input['user_id'] ?? null;

    if (!$user_id) {
        echo json_encode([
            "status" => "error",
            "message" => "User ID missing"
        ]);
        exit;
    }

    // Check if required columns exist and create them if not
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(255) DEFAULT NULL");
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) DEFAULT NULL");

    // Update existing records to set username from full_name if username is null
    $conn->query("UPDATE users SET username = full_name WHERE username IS NULL AND full_name IS NOT NULL");

    /* QUERY - Try to get all columns, handle missing ones gracefully */
    $query = "SELECT id, email, created_at FROM users WHERE id = $user_id";

    $result = $conn->query($query);

    if (!$result) {
        echo json_encode([
            "status" => "error",
            "message" => "Database query failed: " . $conn->error
        ]);
        exit;
    }

    if ($result->num_rows == 0) {
        echo json_encode([
            "status" => "error",
            "message" => "User not found"
        ]);
        exit;
    }

    $row = $result->fetch_assoc();

    // Get username - try multiple approaches
    $username = "";
    try {
        // First try to get username column
        $usernameQuery = "SELECT username FROM users WHERE id = $user_id AND username IS NOT NULL";
        $usernameResult = $conn->query($usernameQuery);
        if ($usernameResult && $usernameResult->num_rows > 0) {
            $usernameRow = $usernameResult->fetch_assoc();
            $username = $usernameRow['username'];
        } else {
            // Fall back to full_name
            $fullNameQuery = "SELECT full_name FROM users WHERE id = $user_id";
            $fullNameResult = $conn->query($fullNameQuery);
            if ($fullNameResult && $fullNameResult->num_rows > 0) {
                $fullNameRow = $fullNameResult->fetch_assoc();
                $username = $fullNameRow['full_name'] ?? "";
            }
        }
    } catch (Exception $e) {
        // If queries fail, try basic approach
        $username = "";
    }

    // Get profile image - handle missing column gracefully
    $profileImage = null;
    try {
        $imageQuery = "SELECT profile_image FROM users WHERE id = $user_id AND profile_image IS NOT NULL";
        $imageResult = $conn->query($imageQuery);
        if ($imageResult && $imageResult->num_rows > 0) {
            $imageRow = $imageResult->fetch_assoc();
            $profileImage = $imageRow['profile_image'] ? 'http://10.0.2.2/textile/uploads/profile/' . $imageRow['profile_image'] : null;
        }
    } catch (Exception $e) {
        // Column doesn't exist or query failed
        $profileImage = null;
    }

    echo json_encode([
        "status" => "success",
        "data" => [
            "user_id" => $row['id'],
            "username" => $username,
            "email" => $row['email'],
            "profile_image" => $profileImage,
            "member_since" => date("F Y", strtotime($row['created_at'])),
            "account_created" => date("F d, Y", strtotime($row['created_at']))
        ]
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}
exit;
