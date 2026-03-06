<?php
session_start();
session_destroy(); // End the session
header("Location: ../frontend/login.html"); // Redirect to login page
exit();
?>
