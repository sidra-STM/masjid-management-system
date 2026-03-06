<?php
include 'config.php';

// Security: Verify admin session
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../frontend/login.html");
    exit();
}

// Initialize error message
$error_message = '';
$success_message = '';

/* ========================================
   VALIDATION FUNCTIONS
======================================== */
function validateMemberInput($name, $contact, $role) {
    $errors = [];
    
    if (empty(trim($name))) {
        $errors[] = "Member name is required";
    } elseif (strlen($name) > 100) {
        $errors[] = "Name cannot exceed 100 characters";
    }
    
    if (!empty($contact) && strlen($contact) > 20) {
        $errors[] = "Contact number cannot exceed 20 characters";
    }
    
    $valid_roles = ['Admin', 'Imam', 'Committee Member', 'Volunteer'];
    if (!in_array($role, $valid_roles)) {
        $errors[] = "Invalid role selected";
    }
    
    return $errors;
}

/* ========================================
   DELETE MEMBER
======================================== */
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    if ($id > 0) {
        try {
            $stmt = $conn->prepare("DELETE FROM members WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            
            $success_message = "Member deleted successfully";
        } catch (Exception $e) {
            $error_message = "Error deleting member";
        }
    }
    
    header("Location: ../frontend/members.php?success=" . urlencode($success_message));
    exit();
}

/* ========================================
   UPDATE MEMBER
======================================== */
if (isset($_POST['update_member'])) {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $role = trim($_POST['role'] ?? '');
    
    $errors = validateMemberInput($name, $contact, $role);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                "UPDATE members 
                 SET name=?, contact_number=?, role=?
                 WHERE id=?"
            );
            $stmt->bind_param("sssi", $name, $contact, $role, $id);
            
            if ($stmt->execute()) {
                $success_message = "Member updated successfully";
                
                // If role changed to Volunteer, mirror in community if not exists
                if ($role === 'Volunteer') {
                    $check = $conn->prepare("SELECT id FROM community_members WHERE id=?");
                    $check->bind_param("i", $id);
                    $check->execute();
                    $check->store_result();
                    
                    if ($check->num_rows == 0) {
                        $now = date('Y-m-d H:i:s');
                        $insert = $conn->prepare("INSERT INTO community_members (id, name, contact, created_at) VALUES (?, ?, ?, ?)");
                        $insert->bind_param("isss", $id, $name, $contact, $now);
                        $insert->execute();
                        $insert->close();
                    }
                    $check->close();
                }
            } else {
                $error_message = "Failed to update member";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/members.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   SAVE NEW MEMBER
======================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['update_member'])) {
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $role = trim($_POST['role'] ?? '');
    
    $errors = validateMemberInput($name, $contact, $role);
    
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                "INSERT INTO members (name, contact_number, role)
                 VALUES (?, ?, ?)"
            );
            $stmt->bind_param("sss", $name, $contact, $role);
            
            if ($stmt->execute()) {
                $id = $stmt->insert_id;
                $success_message = "Member added successfully";
                
                // If Volunteer role, mirror in community
                if ($role === 'Volunteer') {
                    $now = date('Y-m-d H:i:s');
                    $insert = $conn->prepare("INSERT INTO community_members (id, name, contact, created_at) VALUES (?, ?, ?, ?)");
                    $insert->bind_param("isss", $id, $name, $contact, $now);
                    $insert->execute();
                    $insert->close();
                }
            } else {
                $error_message = "Failed to add member";
            }
            $stmt->close();
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode(", ", $errors);
    }
    
    header("Location: ../frontend/members.php?error=" . urlencode($error_message) . "&success=" . urlencode($success_message));
    exit();
}

/* ========================================
   FETCH MEMBERS (WITH FILTER) - SECURE
======================================== */
$members = [];
$where_conditions = [];
$types = "";
$params = [];

// Safe role filter
if (!empty($_GET['role'])) {
    $role = $_GET['role'];
    $valid_roles = ['Admin', 'Imam', 'Committee Member', 'Volunteer'];
    if (in_array($role, $valid_roles)) {
        $where_conditions[] = "role = ?";
        $params[] = $role;
        $types .= "s";
    }
}

// Safe name filter
if (!empty($_GET['name'])) {
    $name_search = "%" . $_GET['name'] . "%";
    $where_conditions[] = "name LIKE ?";
    $params[] = $name_search;
    $types .= "s";
}

$where = empty($where_conditions) ? "1=1" : implode(" AND ", $where_conditions);
$sql = "SELECT * FROM members WHERE $where ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}

$stmt->close();
?>
