<?php
include("config.php");

// Security: Verify admin session
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../frontend/login.html");
    exit();
}

$error_message = '';
$success_message = '';

// Fetch dynamic settings
$settings = $conn->query("SELECT monthly_fee FROM settings WHERE id = 1")->fetch_assoc();
$monthlyFee = $settings['monthly_fee'] ?? 500;

/* ========================================
   VALIDATION FUNCTIONS
======================================== */
function validatePaymentInput($member_id, $amount, $advance_months) {
    global $monthlyFee;
    $errors = [];
    
    if ($member_id <= 0) {
        $errors[] = "Invalid volunteer selected";
    }
    
    if (!is_numeric($amount) || $amount <= 0 || $amount > 9999999) {
        $errors[] = "Amount must be between 0 and 9,999,999";
    }
    
    if (!is_numeric($advance_months) || $advance_months < 1 || $advance_months > 12) {
        $errors[] = "Invalid advance months selection";
    }
    
    // Minimum payment check: should be at least for the minimum due (advance_months * 500)
    $minimumDue = $advance_months * $monthlyFee;
    // Note: We allow partial payments, but warn about it
    
    return $errors;
}

/* ========================================
   ADD VOLUNTEER MEMBER
======================================== */
if(isset($_POST['add_member'])){
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($name) || strlen($name) > 100) {
        $error_message = "Invalid volunteer name";
    } else {
        try {
            $now = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO community_members (name, contact, email, monthly_fee, created_at) VALUES (?, ?, ?, ?, ?)");
            $fee = floatval($monthlyFee);
            $stmt->bind_param("sssds", $name, $contact, $email, $fee, $now);
            
            if ($stmt->execute()) {
                $success_message = "Volunteer added successfully";
            } else {
                $error_message = "Failed to add volunteer";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
    
    header("Location: ../frontend/payments.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   RECORD PAYMENT WITH ADVANCE MONTHS
======================================== */
if(isset($_POST['add_payment'])){
    $member_id = intval($_POST['member_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $payment_date = trim($_POST['payment_date'] ?? date('Y-m-d'));
    $advance_months = intval($_POST['advance_months'] ?? 1);
    
    $errors = validatePaymentInput($member_id, $amount, $advance_months);
    
    if (!empty($errors)) {
        $error_message = implode(", ", $errors);
    } else {
        try {
            // Validate payment date
            if (!strtotime($payment_date)) {
                throw new Exception("Invalid payment date");
            }
            
            // Get member's info
            $stmt = $conn->prepare("SELECT id FROM community_members WHERE id = ?");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $memberResult = $stmt->get_result();
            $stmt->close();
            
            if ($memberResult->num_rows == 0) {
                throw new Exception("Volunteer not found");
            }
            
            // Get the starting month and year
            $paymentDateTime = strtotime($payment_date);
            $startMonth = intval(date("n", $paymentDateTime));
            $startYear = intval(date("Y", $paymentDateTime));
            
            // Calculate amount per month
            $amountPerMonth = $amount / $advance_months;
            $now = date('Y-m-d H:i:s');
            
            // Distribute payment across multiple months
            $monthsProcessed = 0;
            for ($i = 0; $i < $advance_months; $i++) {
                $currentMonth = $startMonth + $i;
                $currentYear = $startYear;
                
                // Handle month overflow (e.g., 13 becomes 1 of next year)
                if ($currentMonth > 12) {
                    $currentMonth = $currentMonth - 12;
                    $currentYear++;
                }
                
                // Determine payment status for this month
                $expectedFee = $monthlyFee;
                $status = 'Paid';
                if ($amountPerMonth < $expectedFee) {
                    $status = 'Partial';
                } elseif ($amountPerMonth > $expectedFee) {
                    $status = 'Overpaid';
                }
                
                // Check if payment already exists for this month
                $stmt = $conn->prepare("
                    SELECT id, amount FROM community_payments 
                    WHERE member_id = ? AND month = ? AND year = ?
                ");
                $stmt->bind_param("iii", $member_id, $currentMonth, $currentYear);
                $stmt->execute();
                $existing = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                
                if($existing) {
                    // Update existing payment
                    $newAmount = $existing['amount'] + $amountPerMonth;
                    $newStatus = 'Paid';
                    if ($newAmount < $expectedFee) {
                        $newStatus = 'Partial';
                    } elseif ($newAmount > $expectedFee) {
                        $newStatus = 'Overpaid';
                    }
                    
                    $stmt = $conn->prepare("
                        UPDATE community_payments 
                        SET amount = ?, status = ?, updated_at = ? 
                        WHERE id = ?
                    ");
                    $stmt->bind_param("dssi", $newAmount, $newStatus, $now, $existing['id']);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    // Create new payment record
                    $stmt = $conn->prepare("
                        INSERT INTO community_payments 
                        (member_id, month, year, amount, status, payment_date, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("iiidssss", $member_id, $currentMonth, $currentYear, $amountPerMonth, $status, $payment_date, $now, $now);
                    $stmt->execute();
                    $stmt->close();
                }
                
                $monthsProcessed++;
            }
            
            $success_message = "Payment recorded for {$monthsProcessed} month(s) successfully";
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    header("Location: ../frontend/payments.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   DELETE VOLUNTEER MEMBER
======================================== */
if(isset($_GET['delete_member'])){
    $member_id = intval($_GET['delete_member']);

    if ($member_id > 0) {
        try {
            // Delete all payments of this volunteer
            $stmt = $conn->prepare("DELETE FROM community_payments WHERE member_id = ?");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $stmt->close();

            // Delete the volunteer
            $stmt = $conn->prepare("DELETE FROM community_members WHERE id = ?");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $stmt->close();
            $success_message = "Volunteer deleted successfully";
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }

    header("Location: ../frontend/payments.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   DELETE PAYMENT
======================================== */
if(isset($_GET['delete_payment'])){
    $payment_id = intval($_GET['delete_payment']);
    
    if ($payment_id > 0) {
        try {
            $stmt = $conn->prepare("DELETE FROM community_payments WHERE id = ?");
            $stmt->bind_param("i", $payment_id);
            $stmt->execute();
            $stmt->close();
            $success_message = "Payment deleted successfully";
        } catch (Exception $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    header("Location: ../frontend/payments.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

?>
