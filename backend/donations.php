<?php
session_start();
include 'config.php';

// SECURITY: Only logged-in admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../frontend/login.html");
    exit();
}

$error_message = '';
$success_message = '';

/* ========================================
   VALIDATION FUNCTIONS
======================================== */
function validateDonationInput($donor_name, $donation_type, $amount) {
    $errors = [];
    
    if (!empty($donor_name) && strlen($donor_name) > 100) {
        $errors[] = "Donor name cannot exceed 100 characters";
    }
    
    $valid_types = ['Zakat', 'Sadaqah', 'General'];
    if (!in_array($donation_type, $valid_types)) {
        $errors[] = "Invalid donation type";
    }
    
    if ($amount <= 0 || $amount > 9999999) {
        $errors[] = "Amount must be between 0.01 and 9,999,999";
    }
    
    return $errors;
}

/* ========================================
   ADD DONATION
======================================== */
if (isset($_POST['add_donation'])) {
    $donor_name = trim($_POST['donor_name'] ?? '');
    $donation_type = trim($_POST['donation_type'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Cash');
    $donation_date = trim($_POST['donation_date'] ?? date('Y-m-d'));
    
    $errors = validateDonationInput($donor_name, $donation_type, $amount);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO donations 
                (donor_name, donation_type, amount, payment_method, donation_date)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param(
                "ssdss",
                $donor_name,
                $donation_type,
                $amount,
                $payment_method,
                $donation_date
            );
            
            if ($stmt->execute()) {
                $success_message = "Donation recorded successfully";
            } else {
                $error_message = "Failed to record donation";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/donations.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   FETCH DONATIONS WITH SECURE FILTERS
======================================== */
$donations = [];
$where_conditions = [];
$types = "";
$params = [];

// Search by donor name
if (!empty($_GET['search'])) {
    $search = "%" . $_GET['search'] . "%";
    $where_conditions[] = "donor_name LIKE ?";
    $params[] = $search;
    $types .= "s";
}

// Filter by donation type
if (!empty($_GET['donation_type'])) {
    $valid_types = ['Zakat', 'Sadaqah', 'General'];
    if (in_array($_GET['donation_type'], $valid_types)) {
        $where_conditions[] = "donation_type = ?";
        $params[] = $_GET['donation_type'];
        $types .= "s";
    }
}

// Filter by payment method
if (!empty($_GET['payment_method'])) {
    $valid_methods = ['Cash', 'Online'];
    if (in_array($_GET['payment_method'], $valid_methods)) {
        $where_conditions[] = "payment_method = ?";
        $params[] = $_GET['payment_method'];
        $types .= "s";
    }
}

// Filter by date range
if (!empty($_GET['from_date'])) {
    $from = $_GET['from_date'];
    if (strtotime($from)) {
        $where_conditions[] = "DATE(donation_date) >= ?";
        $params[] = $from;
        $types .= "s";
    }
}

if (!empty($_GET['to_date'])) {
    $to = $_GET['to_date'];
    if (strtotime($to)) {
        $where_conditions[] = "DATE(donation_date) <= ?";
        $params[] = $to;
        $types .= "s";
    }
}

$where = empty($where_conditions) ? "1=1" : implode(" AND ", $where_conditions);
$sql = "SELECT * FROM donations WHERE $where ORDER BY donation_date DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $donations[] = $row;
}

$stmt->close();

/* ========================================
   DELETE DONATION
======================================== */
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    if ($delete_id > 0) {
        try {
            $stmt = $conn->prepare("DELETE FROM donations WHERE id=?");
            $stmt->bind_param("i", $delete_id);
            $stmt->execute();
            $stmt->close();
            
            $success_message = "Donation deleted successfully";
        } catch (Exception $e) {
            $error_message = "Error deleting donation";
        }
    }
    
    header("Location: ../frontend/donations.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   UPDATE DONATION
======================================== */
if (isset($_POST['update_donation'])) {
    $id = intval($_POST['donation_id'] ?? 0);
    $donor_name = trim($_POST['donor_name'] ?? '');
    $donation_type = trim($_POST['donation_type'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'Cash');
    $donation_date = trim($_POST['donation_date'] ?? date('Y-m-d'));
    
    $errors = validateDonationInput($donor_name, $donation_type, $amount);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                UPDATE donations SET 
                    donor_name = ?, 
                    donation_type = ?, 
                    amount = ?, 
                    payment_method = ?, 
                    donation_date = ?
                WHERE id = ?
            ");
            
            $stmt->bind_param(
                "ssdssi",
                $donor_name,
                $donation_type,
                $amount,
                $payment_method,
                $donation_date,
                $id
            );
            
            if ($stmt->execute()) {
                $success_message = "Donation updated successfully";
            } else {
                $error_message = "Failed to update donation";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/donations.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}
?>
