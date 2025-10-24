<?php
// Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "live";

$connect = new mysqli($host, $user, $pass, $db);

if ($connect->connect_error) {
  die("Database connection failed: " . $connect->connect_error);
}
?>
