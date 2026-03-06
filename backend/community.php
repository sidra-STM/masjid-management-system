<?php
// Backward compatibility redirect
// The Community module has been renamed to Payments
// All form submissions are now handled by payments.php

// Close the PHP tag and include payments to handle all requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    include("payments.php");
} else {
    header("Location: ../frontend/payments.php");
    exit();
}
?>



