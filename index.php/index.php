<?php
include 'backend/config.php';

$password = "admin123"; // the password you want to use
$hashed = password_hash($password, PASSWORD_DEFAULT);

$sql = "UPDATE admins SET password='$hashed' WHERE username='admin'";
$conn->query($sql);

echo "Password updated successfully!";
?>
