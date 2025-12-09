<?php
$host = 'localhost';
$db = 'fleet_management';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$date = $_POST['tripDate'];
$fuel = $_POST['fuel'];
$tolls = $_POST['tolls'];
$other = $_POST['other'];

$sql = "INSERT INTO trip_data (trip_date, fuel, tolls, other) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sddd", $date, $fuel, $tolls, $other);
$stmt->execute();
$stmt->close();

echo "success";
?>
