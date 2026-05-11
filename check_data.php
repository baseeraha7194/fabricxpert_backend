<?php
include "config.php";

echo "Users:\n";
$result = $conn->query("SELECT id, email FROM users");
while ($row = $result->fetch_assoc()) {
    echo $row['id'] . " " . $row['email'] . "\n";
}

echo "\nScans:\n";
$result = $conn->query("SELECT id, user_id, result, quality FROM fabric_scans");
while ($row = $result->fetch_assoc()) {
    echo $row['id'] . " " . $row['user_id'] . " " . $row['result'] . " " . $row['quality'] . "\n";
}

echo "\nDefects:\n";
$result = $conn->query("SELECT scan_id, defect_name FROM defect_types");
while ($row = $result->fetch_assoc()) {
    echo $row['scan_id'] . " " . $row['defect_name'] . "\n";
}
?>