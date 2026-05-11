<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

require_once 'config.php';

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
        exit;
    }

    $user_id = null;
    $imageData = null;

    // Check if it's multipart upload
    if (isset($_FILES['image'])) {
        // Multipart upload
        $user_id = $_POST['user_id'] ?? null;
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'File upload error']);
            exit;
        }
        $imageData = file_get_contents($file['tmp_name']);
    } else {
        // JSON upload
        $input = json_decode(file_get_contents("php://input"), true);
        if (!$input) {
            $input = $_POST;
        }
        $user_id = $input['user_id'] ?? null;
        $base64Image = $input['profile_image'] ?? null;
        if ($base64Image) {
            $imageDataStr = str_replace('data:image/jpeg;base64,', '', $base64Image);
            $imageDataStr = str_replace('data:image/png;base64,', '', $imageDataStr);
            $imageDataStr = str_replace('data:image/gif;base64,', '', $imageDataStr);
            $imageData = base64_decode($imageDataStr);
        }
    }

    if (!$user_id) {
        echo json_encode(['status' => 'error', 'message' => 'Missing user ID']);
        exit;
    }

    if (!$imageData) {
        echo json_encode(['status' => 'error', 'message' => 'No image data provided']);
        exit;
    }

    if (!$imageData) {
        file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - Invalid image data for user $user_id\n", FILE_APPEND);
        echo json_encode(['status' => 'error', 'message' => 'Invalid image data']);
        exit;
    }

    // Check file size (5MB limit)
    $size = strlen($imageData);
    if ($size > 5 * 1024 * 1024) {
        file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - File too large: $size bytes for user $user_id\n", FILE_APPEND);
        echo json_encode(['status' => 'error', 'message' => 'File too large. Maximum size is 5MB']);
        exit;
    }

    // Create uploads/profile directory if it doesn't exist
    $upload_dir = 'uploads/profile/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - Failed to create directory $upload_dir\n", FILE_APPEND);
            echo json_encode(['status' => 'error', 'message' => 'Failed to create upload directory']);
            exit;
        }
    }

    if (!is_writable($upload_dir)) {
        file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - Directory not writable: $upload_dir\n", FILE_APPEND);
        echo json_encode(['status' => 'error', 'message' => 'Upload directory not writable']);
        exit;
    }

    // Generate unique filename
    $filename = 'profile_' . $user_id . '_' . time() . '.jpg';
    $filepath = $upload_dir . $filename;
    // Save the decoded image
    if (file_put_contents($filepath, $imageData)) {
        file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - File saved: $filepath for user $user_id\n", FILE_APPEND);
    // Check if required columns exist and create them if not
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(255) DEFAULT NULL");
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) DEFAULT NULL");

    // Update existing records to set username from full_name if username is null
    $conn->query("UPDATE users SET username = full_name WHERE username IS NULL AND full_name IS NOT NULL");
        // Check if profile_image column exists, create if not
        $columnCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
        if (!$columnCheck || $columnCheck->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL");
        }

        // Check if username column exists, create if not
        $usernameCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'username'");
        if (!$usernameCheck || $usernameCheck->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD COLUMN username VARCHAR(255) DEFAULT NULL");
            // Copy full_name to username for existing users
            $conn->query("UPDATE users SET username = full_name WHERE username IS NULL");
        }

        // Update user profile with image path
        $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        $stmt->bind_param("si", $filename, $user_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - DB updated for user $user_id with $filename\n", FILE_APPEND);
            echo json_encode([
                'status' => 'success',
                'message' => 'Profile image uploaded successfully',
                'image_path' => $filename
            ]);
        } else {
            file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - DB update failed for user $user_id\n", FILE_APPEND);
            echo json_encode(['status' => 'error', 'message' => 'Failed to update database']);
        }
    } catch (Exception $e) {
        // Delete uploaded file if database update fails
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - DB error for user $user_id: " . $e->getMessage() . "\n", FILE_APPEND);
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    file_put_contents('upload_debug.log', date('Y-m-d H:i:s') . " - Failed to save file for user $user_id\n", FILE_APPEND);
    echo json_encode(['status' => 'error', 'message' => 'Failed to save image file']);
}
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
