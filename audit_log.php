<?php
include 'config_login.php';

function logAction($user_email, $action, $details) {
    global $conn;

    $user_email = $_SESSION['user_email'] ?? 'Unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    if ($ip === '::1') $ip = '127.0.0.1'; 

    $stmt = $conn->prepare("INSERT INTO audit_logs (user_email, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $user_email, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
}
?>
