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
function validateWoodContributionInput($volunteer_id, $amount, $year, $payment_date) {
    $errors = [];
    
    if (empty($volunteer_id) || intval($volunteer_id) <= 0) {
        $errors[] = "Please select a valid volunteer";
    }
    
    if ($amount < 1000 || $amount > 9999999) {
        $errors[] = "Amount must be at least 1000 PKR and not exceed 9,999,999";
    }
    
    if (empty($year) || intval($year) < 2020 || intval($year) > intval(date('Y')) + 1) {
        $errors[] = "Please select a valid year";
    }
    
    if (empty($payment_date) || !strtotime($payment_date)) {
        $errors[] = "Please select a valid payment date";
    }
    
    return $errors;
}

/* ========================================
   ADD WOOD CONTRIBUTION
======================================== */
if (isset($_POST['add_wood_contribution'])) {
    $volunteer_id = intval($_POST['volunteer_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $year = intval($_POST['year'] ?? 0);
    $payment_date = trim($_POST['payment_date'] ?? date('Y-m-d'));
    $notes = trim($_POST['notes'] ?? '');
    
    $errors = validateWoodContributionInput($volunteer_id, $amount, $year, $payment_date);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO wood_contributions 
                (volunteer_id, amount, year, payment_date, notes)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param(
                "idiss",
                $volunteer_id,
                $amount,
                $year,
                $payment_date,
                $notes
            );
            
            if ($stmt->execute()) {
                $success_message = "Wood contribution recorded successfully";
            } else {
                $error_message = "Failed to record wood contribution";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/donations.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message) . "&tab=wood");
    exit();
}

/* ========================================
   FETCH WOOD CONTRIBUTIONS
======================================== */
if (isset($_GET['fetch_wood_contributions'])) {
    $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    $volunteer_id = isset($_GET['volunteer_id']) ? intval($_GET['volunteer_id']) : 0;
    
    $where_conditions = [];
    $types = "";
    $params = [];
    
    // Filter by year
    if ($year > 0) {
        $where_conditions[] = "wc.year = ?";
        $params[] = $year;
        $types .= "i";
    }
    
    // Filter by volunteer
    if ($volunteer_id > 0) {
        $where_conditions[] = "wc.volunteer_id = ?";
        $params[] = $volunteer_id;
        $types .= "i";
    }
    
    $where = empty($where_conditions) ? "1=1" : implode(" AND ", $where_conditions);
    
    $sql = "
        SELECT 
            wc.id,
            wc.volunteer_id,
            cm.name as volunteer_name,
            wc.amount,
            wc.year,
            wc.payment_date,
            wc.notes,
            SUM(CASE WHEN wc.year = ? THEN wc.amount ELSE 0 END) as total_paid
        FROM wood_contributions wc
        JOIN community_members cm ON wc.volunteer_id = cm.id
        WHERE $where
        GROUP BY wc.volunteer_id, wc.year
        ORDER BY wc.year DESC, cm.name ASC
    ";
    
    $current_year = intval(date('Y'));
    array_unshift($params, $current_year);
    array_unshift($types, "i");
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $wood_contributions = [];
    while ($row = $result->fetch_assoc()) {
        $wood_contributions[] = $row;
    }
    
    $stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($wood_contributions);
    exit();
}

/* ========================================
   GET VOLUNTEER'S WOOD DUE FOR DASHBOARD
======================================== */
function getVolunteerWoodDue($conn, $volunteer_id, $year = null) {
    if (empty($year)) {
        $year = date('Y');
    }
    
    $sql = "
        SELECT 
            COALESCE(SUM(amount), 0) as total_paid
        FROM wood_contributions
        WHERE volunteer_id = ? AND year = ?
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $volunteer_id, $year);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    $total_paid = $result['total_paid'] ?? 0;
    $required_amount = 1000;
    $due = max($required_amount - $total_paid, 0);
    
    return [
        'total_paid' => $total_paid,
        'required_amount' => $required_amount,
        'due' => $due,
        'year' => $year
    ];
}

/* ========================================
   DELETE WOOD CONTRIBUTION
======================================== */
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    if ($delete_id > 0) {
        try {
            $stmt = $conn->prepare("DELETE FROM wood_contributions WHERE id=?");
            $stmt->bind_param("i", $delete_id);
            $stmt->execute();
            $stmt->close();
            
            $success_message = "Wood contribution deleted successfully";
        } catch (Exception $e) {
            $error_message = "Error deleting wood contribution";
        }
    }
    
    header("Location: ../frontend/donations.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message) . "&tab=wood");
    exit();
}

/* ========================================
   UPDATE WOOD CONTRIBUTION
======================================== */
if (isset($_POST['update_wood_contribution'])) {
    $id = intval($_POST['wood_id'] ?? 0);
    $volunteer_id = intval($_POST['volunteer_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $year = intval($_POST['year'] ?? 0);
    $payment_date = trim($_POST['payment_date'] ?? date('Y-m-d'));
    $notes = trim($_POST['notes'] ?? '');
    
    $errors = validateWoodContributionInput($volunteer_id, $amount, $year, $payment_date);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                UPDATE wood_contributions 
                SET volunteer_id=?, amount=?, year=?, payment_date=?, notes=?
                WHERE id=?
            ");
            
            $stmt->bind_param(
                "idissi",
                $volunteer_id,
                $amount,
                $year,
                $payment_date,
                $notes,
                $id
            );
            
            if ($stmt->execute()) {
                $success_message = "Wood contribution updated successfully";
            } else {
                $error_message = "Failed to update wood contribution";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/donations.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message) . "&tab=wood");
    exit();
}

?>
