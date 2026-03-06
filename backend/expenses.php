<?php
include 'config.php';

// Security: Verify admin session
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../frontend/login.html");
    exit();
}

$error_message = '';
$success_message = '';

const VALID_CATEGORIES = [
    'Electricity Bill', 'Water Bill', 'Gas Bill', 'Imam Salary',
    'Moazzin Salary', 'Maintenance & Repairs', 'Cleaning Supplies',
    'Internet / CCTV', 'Generator / Fuel', 'Miscellaneous'
];

/* ========================================
   FETCH EXPENSE FOR MODAL EDITING
======================================== */
if (isset($_GET['fetch_expense'])) {
    $id = intval($_GET['fetch_expense']);
    $stmt = $conn->prepare("SELECT id, category, amount, expense_date, description FROM expenses WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    header('Content-Type: application/json');
    if ($result->num_rows > 0) {
        echo json_encode(['success' => true, 'expense' => $result->fetch_assoc()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Expense not found']);
    }
    $stmt->close();
    exit();
}

/* ========================================
   VALIDATION FUNCTIONS
======================================== */
function validateExpenseInput($category, $amount, $date) {
    $errors = [];
    
    if (!in_array($category, VALID_CATEGORIES)) {
        $errors[] = "Invalid category selected";
    }
    
    if ($amount <= 0 || $amount > 9999999) {
        $errors[] = "Amount must be between 0 and 9,999,999";
    }
    
    if (empty($date) || !strtotime($date)) {
        $errors[] = "Invalid date format";
    }
    
    return $errors;
}

/* ========================================
   DELETE EXPENSE
======================================== */
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    if ($id > 0) {
        try {
            $stmt = $conn->prepare("DELETE FROM expenses WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            $success_message = "Expense deleted successfully";
        } catch (Exception $e) {
            $error_message = "Error deleting expense";
        }
    }
    
    header("Location: ../frontend/expenses.php");
    exit();
}

/* ========================================
   UPDATE EXPENSE
======================================== */
if (isset($_POST['update_expense'])) {
    $id = intval($_POST['id'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $date = trim($_POST['expense_date'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    $errors = validateExpenseInput($category, $amount, $date);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                UPDATE expenses 
                SET category=?, amount=?, expense_date=?, description=? 
                WHERE id=?
            ");
            
            $stmt->bind_param("sdssi", $category, $amount, $date, $description, $id);
            
            if ($stmt->execute()) {
                $success_message = "Expense updated successfully";
            } else {
                $error_message = "Failed to update expense";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/expenses.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   SAVE NEW EXPENSE
======================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['update_expense'])) {
    $category = trim($_POST['category'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $date = trim($_POST['expense_date'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    $errors = validateExpenseInput($category, $amount, $date);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO expenses (category, amount, expense_date, description)
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->bind_param("sdss", $category, $amount, $date, $description);
            
            if ($stmt->execute()) {
                $success_message = "Expense added successfully";
            } else {
                $error_message = "Failed to add expense";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/expenses.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   FETCH EXPENSES WITH SECURE FILTERS
======================================== */
$expenses = [];
$where_conditions = [];
$types = "";
$params = [];

// Category filter
if (!empty($_GET['category']) && in_array($_GET['category'], VALID_CATEGORIES)) {
    $where_conditions[] = "category = ?";
    $params[] = $_GET['category'];
    $types .= "s";
}

// Date range filter
if (!empty($_GET['from_date'])) {
    $from = $_GET['from_date'];
    if (strtotime($from)) {
        $where_conditions[] = "DATE(expense_date) >= ?";
        $params[] = $from;
        $types .= "s";
    }
}

if (!empty($_GET['to_date'])) {
    $to = $_GET['to_date'];
    if (strtotime($to)) {
        $where_conditions[] = "DATE(expense_date) <= ?";
        $params[] = $to;
        $types .= "s";
    }
}

// Time period shortcuts
if (!empty($_GET['period'])) {
    $period = $_GET['period'];
    $today = date('Y-m-d');
    
    if ($period === 'today') {
        $where_conditions[] = "DATE(expense_date) = ?";
        $params[] = $today;
        $types .= "s";
    } elseif ($period === 'week') {
        $week_start = date('Y-m-d', strtotime('monday this week'));
        $where_conditions[] = "DATE(expense_date) >= ?";
        $params[] = $week_start;
        $types .= "s";
    } elseif ($period === 'month') {
        $month_start = date('Y-m-01');
        $where_conditions[] = "DATE(expense_date) >= ?";
        $params[] = $month_start;
        $types .= "s";
    }
}

$where = empty($where_conditions) ? "1=1" : implode(" AND ", $where_conditions);
$sql = "SELECT * FROM expenses WHERE $where ORDER BY expense_date DESC, created_at DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $expenses[] = $row;
}

$stmt->close();
?>
