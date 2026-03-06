<?php
include 'config.php';

// Security: Verify admin session
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../frontend/login.html");
    exit();
}

/* ========================================
   GENERATE CSV REPORT
======================================== */
if (isset($_GET['action']) && $_GET['action'] === 'download_csv') {
    $member_id = intval($_GET['member_id'] ?? 0);
    $from_date = $_GET['from_date'] ?? '';
    $to_date = $_GET['to_date'] ?? '';
    
    if ($member_id <= 0) {
        header("Location: ../frontend/reports.php?error=Invalid member");
        exit();
    }
    
    try {
        // Get member details
        $stmt = $conn->prepare("SELECT id, name, contact_number FROM members WHERE id=?");
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $member = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$member) {
            header("Location: ../frontend/reports.php?error=Member not found");
            exit();
        }
        
        // Prepare date filter for payments
        $date_condition = " WHERE member_id = ?";
        $types = "i";
        $params = [$member_id];
        
        if (!empty($from_date) && strtotime($from_date)) {
            $date_condition .= " AND DATE(created_at) >= ?";
            $params[] = $from_date;
            $types .= "s";
        }
        
        if (!empty($to_date) && strtotime($to_date)) {
            $date_condition .= " AND DATE(created_at) <= ?";
            $params[] = $to_date;
            $types .= "s";
        }
        
        // Get payments
        $stmt = $conn->prepare("SELECT * FROM community_payments $date_condition ORDER BY year DESC, month DESC");
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $payments_result = $stmt->get_result();
        $payments = [];
        
        while ($row = $payments_result->fetch_assoc()) {
            $payments[] = $row;
        }
        $stmt->close();
        
        // Generate CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="volunteer_report_' . $member_id . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Report header
        fputcsv($output, ['VOLUNTEER PAYMENT REPORT']);
        fputcsv($output, []);
        fputcsv($output, ['Name', $member['name']]);
        fputcsv($output, ['Contact', htmlspecialchars($member['contact_number'] ?? '')]);
        fputcsv($output, ['Report Generated', date('d M Y H:i:s')]);
        fputcsv($output, []);
        
        // Payment details header
        fputcsv($output, ['Month', 'Year', 'Amount', 'Status', 'Payment Date']);
        
        // Payment rows
        $total_paid = 0;
        foreach ($payments as $payment) {
            $month_name = date('F', mktime(0, 0, 0, $payment['month'], 1));
            $total_paid += $payment['amount'];
            
            fputcsv($output, [
                $month_name,
                $payment['year'],
                'Rs. ' . number_format($payment['amount'], 2),
                htmlspecialchars($payment['status'] ?? ''),
                date('d M Y', strtotime($payment['created_at']))
            ]);
        }
        
        // Summary
        fputcsv($output, []);
        fputcsv($output, ['SUMMARY']);
        fputcsv($output, ['Total Payments', 'Rs. ' . number_format($total_paid, 2)]);
        fputcsv($output, ['Payment Count', count($payments)]);
        
        fclose($output);
        exit();
        
    } catch (Exception $e) {
        header("Location: ../frontend/reports.php?error=" . urlencode($e->getMessage()));
        exit();
    }
}

/* ========================================
   FETCH VOLUNTEERS FOR REPORTS
======================================== */
function getVolunteersForReports($conn) {
    $volunteers = [];
    
    try {
        $stmt = $conn->prepare("
            SELECT m.id, m.name, m.contact_number, m.status,
                   COUNT(DISTINCT CONCAT(cp.year, '-', cp.month)) as payment_count,
                   COALESCE(SUM(cp.amount), 0) as total_paid,
                   m.monthly_fee
            FROM members m
            LEFT JOIN community_members cm ON LOWER(m.name) = LOWER(cm.name)
            LEFT JOIN community_payments cp ON cm.id = cp.member_id AND cp.payment_type = 'monthly'
            WHERE m.role = 'Volunteer'
            GROUP BY m.id, m.name, m.contact_number, m.status, m.monthly_fee
            ORDER BY m.name ASC
        ");
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $volunteers[] = $row;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        // Return empty array on error
        return [];
    }
    
    return $volunteers;
}

/* ========================================
   GET VOLUNTEER PAYMENT DETAILS
======================================== */
function getVolunteerPaymentDetails($conn, $member_id, $from_date = '', $to_date = '') {
    $details = array(
        'member' => null,
        'payments' => [],
        'summary' => array('total_paid' => 0, 'payment_count' => 0)
    );
    
    try {
        // Get member from members table
        $stmt = $conn->prepare("SELECT id, name, contact_number, status, monthly_fee, created_at FROM members WHERE id = ?");
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $details['member'] = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$details['member']) {
            return $details;
        }
        
        // Get community member record
        $stmt = $conn->prepare("SELECT id FROM community_members WHERE LOWER(name) = LOWER(?)");
        $stmt->bind_param("s", $details['member']['name']);
        $stmt->execute();
        $cm_result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$cm_result) {
            return $details;
        }
        
        $community_member_id = $cm_result['id'];
        
        // Get payments
        $date_condition = "";
        $types = "i";
        $params = [$community_member_id];
        
        if (!empty($from_date) && strtotime($from_date)) {
            $date_condition .= " AND DATE(created_at) >= ?";
            $params[] = $from_date;
            $types .= "s";
        }
        
        if (!empty($to_date) && strtotime($to_date)) {
            $date_condition .= " AND DATE(created_at) <= ?";
            $params[] = $to_date;
            $types .= "s";
        }
        
        $query = "SELECT * FROM community_payments WHERE member_id = ? $date_condition ORDER BY year DESC, month DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $details['payments'][] = $row;
            $details['summary']['total_paid'] += $row['amount'];
            $details['summary']['payment_count']++;
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        // Return partial details on error
    }
    
    return $details;
}

/* ========================================
   GET SUMMARY STATISTICS
======================================== */
function getReportsSummary($conn) {
    $summary = array(
        'total_volunteers' => 0,
        'total_payments' => 0,
        'total_paid' => 0,
        'average_per_volunteer' => 0
    );
    
    try {
        // Total volunteers
        $result = $conn->query("SELECT COUNT(*) as count FROM members WHERE role = 'Volunteer'");
        $summary['total_volunteers'] = $result->fetch_assoc()['count'] ?? 0;
        
        // Total payments
        $result = $conn->query("SELECT COUNT(*) as count FROM community_payments");
        $summary['total_payments'] = $result->fetch_assoc()['count'] ?? 0;
        
        // Total paid
        $result = $conn->query("SELECT SUM(amount) as total FROM community_payments");
        $summary['total_paid'] = $result->fetch_assoc()['total'] ?? 0;
        
        // Average per volunteer
        if ($summary['total_volunteers'] > 0) {
            $summary['average_per_volunteer'] = $summary['total_paid'] / $summary['total_volunteers'];
        }
        
    } catch (Exception $e) {
        // Return default summary on error
    }
    
    return $summary;
}
?>
