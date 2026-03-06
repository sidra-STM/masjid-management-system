<?php
// config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// This file connects PHP to the MySQL database

// Database credentials
$host = "localhost";      // Usually localhost
$user = "root";           // Default XAMPP MySQL user
$password = "";           // Default XAMPP password is empty
$database = "masjid_management";  // Name of your database

// Create connection
$conn = new mysqli($host, $user, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// echo "Connected successfully"; // For testing only
?>
