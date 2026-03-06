<?php
// backend/login.php
session_start();
include 'config.php'; // Connect to database

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['username'];
    $password = $_POST['password'];

    // Fetch admin from database using name
    $stmt = $conn->prepare("SELECT * FROM admins WHERE name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        // Verify password
        if (password_verify($password, $admin['password'])) {
            // Correct password → start session
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            header("Location: ../frontend/dashboard.php"); // Redirect to dashboard
            exit();
        } else {
            echo "Incorrect password!";
        }
    } else {
        echo "Admin not found!";
    }
} else {
    echo "Invalid request!";
}
?>
