<?php
session_start();
include 'audit_log.php';

if (isset($_SESSION['user_email'])) {
    logAction($_SESSION['user_email'], 'Logout', 'User logged out');
}

session_unset();
session_destroy();

header('Location: login.php');
exit;
?>
