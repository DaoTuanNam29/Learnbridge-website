<?php
// One-off helper. login.php already creates the admin account automatically,
// so this file is NOT needed for submission. Delete it after use.
require_once 'settings.php';

$conn = new mysqli($host, $user, $pwd, $sql_db);
if ($conn->connect_error) {
    die("Database connection failed");
}

$res = $conn->query("SELECT COUNT(*) AS total FROM `user` WHERE Username = 'admin'");
if ($res && (int)$res->fetch_assoc()['total'] > 0) {
    die("Admin already exists. Delete this file.");
}

$username = "admin";
$password = password_hash("admin", PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO `user` (Username, PasswordHash) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $password);
echo $stmt->execute() ? "Admin account created successfully!" : "Error: " . $stmt->error;
$stmt->close();
$conn->close();