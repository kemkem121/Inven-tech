<?php
// db.php - Improved connection with error handling
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'pc_inventory';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if(!$conn){
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Error reporting (only in development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Enable query logging for debugging (optional)
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
?>