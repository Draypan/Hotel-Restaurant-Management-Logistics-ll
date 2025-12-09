<?php

$DB_SERVER = 'localhost';
$DB_USER   = 'root';
$DB_PASS   = '';
$DB_NAME   = 'fleet_db';

$conn = new mysqli($DB_SERVER, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

mysqli_set_charset($conn, 'utf8mb4');
?>