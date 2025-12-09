<?php 
$host = "localhost";
$user = "root";
$password = "";
$database = "fleet_db";

$conn = new mysqli($host, $user, $password, $database);
if ($conn->conect_error) {
    die("Connection failed: ". $conn->connect_error);
}
?>