<?php
session_start();
include("config.php");

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../frontend/login.html");
    exit();
}

$admin_id = $_SESSION['admin_id'];


/* ===============================
   UPDATE FINANCIAL SETTINGS
=================================*/
if (isset($_POST['update_financial'])) {
    $error = '';
    $success = '';

    $monthly_fee = floatval($_POST['monthly_fee'] ?? 0);
    $yearly_wood_min = floatval($_POST['yearly_wood_min'] ?? 0);

    // Validation
    if ($monthly_fee <= 0 || $monthly_fee > 999999) {
        $error = "Monthly fee must be greater than 0";
    } elseif ($yearly_wood_min < 0 || $yearly_wood_min > 999999) {
        $error = "Yearly wood minimum value must be between 0 and 999,999";
    }

    if (!$error) {
        try {
            $stmt = $conn->prepare("UPDATE settings 
                                    SET monthly_fee=?, yearly_wood_min=? 
                                    WHERE id=1");

            if (!$stmt) {
                $error = "Database error: " . $conn->error;
            } else {
                $stmt->bind_param("dd", $monthly_fee, $yearly_wood_min);
                
                if ($stmt->execute()) {
                    $success = "Financial settings updated successfully";
                } else {
                    $error = "Failed to update financial settings";
                }
                $stmt->close();
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }

    header("Location: ../frontend/settings.php?error=" . urlencode($error) . "&success=" . urlencode($success));
    exit();
}

/* ===============================
   CHANGE USERNAME
=================================*/
if (isset($_POST['change_username'])) {
    $error = '';
    $success = '';

    $new_username = trim($_POST['new_username'] ?? '');

    // Validation
    if (empty($new_username)) {
        $error = "Username is required";
    } elseif (strlen($new_username) < 2) {
        $error = "Username must be at least 2 characters long";
    } elseif (strlen($new_username) > 100) {
        $error = "Username must not exceed 100 characters";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE admins SET name=? WHERE id=?");
            
            if (!$stmt) {
                $error = "Database error: " . $conn->error;
            } else {
                $stmt->bind_param("si", $new_username, $admin_id);
                
                if ($stmt->execute()) {
                    $success = "Username changed successfully";
                } else {
                    $error = "Failed to update username";
                }
                $stmt->close();
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }

    header("Location: ../frontend/settings.php?error=" . urlencode($error) . "&success=" . urlencode($success));
    exit();
}

/* ===============================
   CHANGE PASSWORD
=================================*/
if (isset($_POST['change_password'])) {
    $error = '';
    $success = '';

    $current = trim($_POST['current_password'] ?? '');
    $new = trim($_POST['new_password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    // Validation
    if (empty($current) || empty($new) || empty($confirm)) {
        $error = "All password fields are required";
    } elseif (strlen($new) < 6) {
        $error = "New password must be at least 6 characters long";
    } elseif ($new !== $confirm) {
        $error = "New password and confirmation do not match";
    } else {
        try {
            $stmt = $conn->prepare("SELECT password FROM admins WHERE id=?");
            
            if (!$stmt) {
                $error = "Database error: " . $conn->error;
            } else {
                $stmt->bind_param("i", $admin_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $admin = $result->fetch_assoc();
                $stmt->close();

                if (!$admin || !password_verify($current, $admin['password'])) {
                    $error = "Current password is incorrect";
                } else {
                    $hashed = password_hash($new, PASSWORD_DEFAULT);

                    $update_stmt = $conn->prepare("UPDATE admins SET password=? WHERE id=?");
                    
                    if (!$update_stmt) {
                        $error = "Database error: " . $conn->error;
                    } else {
                        $update_stmt->bind_param("si", $hashed, $admin_id);
                        
                        if ($update_stmt->execute()) {
                            $success = "Password changed successfully";
                        } else {
                            $error = "Failed to update password";
                        }
                        $update_stmt->close();
                    }
                }
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }

    header("Location: ../frontend/settings.php?error=" . urlencode($error) . "&success=" . urlencode($success));
    exit();
}

?>
