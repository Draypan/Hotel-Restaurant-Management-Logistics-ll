<?php
$host = 'localhost';
$db = 'fleet_management';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);

$result = $conn->query("SELECT * FROM trip_data ORDER BY trip_date DESC");

$data = [];
while ($row = $result->fetch_assoc()) {
    $row['total'] = $row['fuel'] + $row['tolls'] + $row['other'];
    $data[] = $row;
}

echo json_encode($data);
?>
