<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

include 'config.php';

$type = isset($_POST['type']) ? trim($_POST['type']) : '';
$month = isset($_POST['month']) ? intval($_POST['month']) : date('m');
$year = isset($_POST['year']) ? intval($_POST['year']) : date('Y');
$volunteer_id = isset($_POST['volunteer_id']) ? intval($_POST['volunteer_id']) : 0;

if ($type === 'overall') {
    downloadOverallReportCSV($conn, $month, $year);
} elseif ($type === 'overall_pdf') {
    downloadOverallReportPDF($conn, $month, $year);
} elseif ($type === 'volunteer') {
    downloadVolunteerReportCSV($conn, $volunteer_id);
} elseif ($type === 'volunteer_pdf') {
    downloadVolunteerReportPDF($conn, $volunteer_id);
} else {
    http_response_code(400);
    exit('Invalid report type');
}

function downloadOverallReportCSV($conn, $month, $year) {
    $monthName = date('F', mktime(0, 0, 0, $month, 1));
    $filename = "report_{$monthName}_{$year}_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
    
    // Header
    fputcsv($output, ['MASJID MANAGEMENT SYSTEM - MONTHLY REPORT']);
    fputcsv($output, ['Month: ' . $monthName . ' ' . $year]);
    fputcsv($output, ['Generated: ' . date('d-m-Y H:i:s')]);
    fputcsv($output, []);
    
    // Summary Section
    $monthlyDonations = $conn->query("
        SELECT SUM(amount) as total FROM donations 
        WHERE MONTH(donation_date) = $month AND YEAR(donation_date) = $year
    ")->fetch_assoc()['total'] ?? 0;

    $monthlyExpenses = $conn->query("
        SELECT SUM(amount) as total FROM expenses 
        WHERE MONTH(expense_date) = $month AND YEAR(expense_date) = $year
    ")->fetch_assoc()['total'] ?? 0;

    $yearlyDonations = $conn->query("
        SELECT SUM(amount) as total FROM donations WHERE YEAR(donation_date) = $year
    ")->fetch_assoc()['total'] ?? 0;

    $yearlyExpenses = $conn->query("
        SELECT SUM(amount) as total FROM expenses WHERE YEAR(expense_date) = $year
    ")->fetch_assoc()['total'] ?? 0;
    
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Metric', 'Amount (Rs.)']);
    fputcsv($output, ['Monthly Donations', number_format($monthlyDonations, 2)]);
    fputcsv($output, ['Monthly Expenses', number_format($monthlyExpenses, 2)]);
    fputcsv($output, ['Monthly Balance', number_format($monthlyDonations - $monthlyExpenses, 2)]);
    fputcsv($output, ['Yearly Donations', number_format($yearlyDonations, 2)]);
    fputcsv($output, ['Yearly Expenses', number_format($yearlyExpenses, 2)]);
    fputcsv($output, ['Yearly Balance', number_format($yearlyDonations - $yearlyExpenses, 2)]);
    fputcsv($output, []);
    
    // Donation Breakdown
    fputcsv($output, ['DONATION BREAKDOWN']);
    fputcsv($output, ['Type', 'Count', 'Total Amount (Rs.)', 'Percentage']);
    
    $donationTypes = $conn->query("
        SELECT donation_type, COUNT(*) as count, SUM(amount) as total
        FROM donations
        WHERE MONTH(donation_date) = $month AND YEAR(donation_date) = $year
        GROUP BY donation_type
    ");
    
    if ($donationTypes && $donationTypes->num_rows > 0) {
        while ($type = $donationTypes->fetch_assoc()) {
            $percentage = $monthlyDonations > 0 ? ($type['total'] / $monthlyDonations * 100) : 0;
            fputcsv($output, [
                $type['donation_type'],
                $type['count'],
                number_format($type['total'], 2),
                number_format($percentage, 1) . '%'
            ]);
        }
    }
    
    fputcsv($output, []);
    
    // Expense Breakdown
    fputcsv($output, ['EXPENSE BREAKDOWN']);
    fputcsv($output, ['Category', 'Count', 'Total Amount (Rs.)', 'Percentage']);
    
    $expenseTypes = $conn->query("
        SELECT category, COUNT(*) as count, SUM(amount) as total
        FROM expenses
        WHERE MONTH(expense_date) = $month AND YEAR(expense_date) = $year
        GROUP BY category
    ");
    
    if ($expenseTypes && $expenseTypes->num_rows > 0) {
        while ($category = $expenseTypes->fetch_assoc()) {
            $percentage = $monthlyExpenses > 0 ? ($category['total'] / $monthlyExpenses * 100) : 0;
            fputcsv($output, [
                $category['category'],
                $category['count'],
                number_format($category['total'], 2),
                number_format($percentage, 1) . '%'
            ]);
        }
    }
    
    fclose($output);
    exit();
}

function downloadOverallReportPDF($conn, $month, $year) {
    $monthName = date('F', mktime(0, 0, 0, $month, 1));
    
    $monthlyDonations = $conn->query("
        SELECT SUM(amount) as total FROM donations 
        WHERE MONTH(donation_date) = $month AND YEAR(donation_date) = $year
    ")->fetch_assoc()['total'] ?? 0;

    $monthlyExpenses = $conn->query("
        SELECT SUM(amount) as total FROM expenses 
        WHERE MONTH(expense_date) = $month AND YEAR(expense_date) = $year
    ")->fetch_assoc()['total'] ?? 0;

    $yearlyDonations = $conn->query("
        SELECT SUM(amount) as total FROM donations WHERE YEAR(donation_date) = $year
    ")->fetch_assoc()['total'] ?? 0;

    $yearlyExpenses = $conn->query("
        SELECT SUM(amount) as total FROM expenses WHERE YEAR(expense_date) = $year
    ")->fetch_assoc()['total'] ?? 0;
    
    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #1B6E4F; padding-bottom: 15px; }
            .header h1 { color: #1B6E4F; margin: 0; }
            .header p { margin: 5px 0; color: #666; }
            .section { margin-bottom: 30px; }
            .section h2 { color: #1B6E4F; border-left: 5px solid #D4AF37; padding-left: 10px; margin-top: 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background-color: #1B6E4F; color: white; padding: 12px; text-align: left; }
            td { padding: 10px; border-bottom: 1px solid #ddd; }
            tr:hover { background-color: #f5f5f5; }
            .amount { text-align: right; font-weight: bold; }
            .percentage { text-align: center; }
            .summary-box { background-color: #f9f9f9; border: 2px solid #1B6E4F; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .summary-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #ddd; }
            .summary-row:last-child { border-bottom: none; }
            .summary-label { font-weight: bold; color: #333; }
            .summary-value { color: #1B6E4F; font-weight: bold; font-size: 16px; }
            .footer { text-align: center; margin-top: 30px; color: #999; font-size: 12px; border-top: 1px solid #ddd; padding-top: 15px; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>MASJID MANAGEMENT SYSTEM</h1>
            <h2>Monthly Report</h2>
            <p><strong>$monthName $year</strong></p>
            <p>Generated: " . date('d-m-Y H:i:s') . "</p>
        </div>
        
        <div class='section'>
            <h2>Summary</h2>
            <div class='summary-box'>
                <div class='summary-row'>
                    <span class='summary-label'>Monthly Donations:</span>
                    <span class='summary-value'>Rs. " . number_format($monthlyDonations, 2) . "</span>
                </div>
                <div class='summary-row'>
                    <span class='summary-label'>Monthly Expenses:</span>
                    <span class='summary-value'>Rs. " . number_format($monthlyExpenses, 2) . "</span>
                </div>
                <div class='summary-row'>
                    <span class='summary-label'>Monthly Balance:</span>
                    <span class='summary-value'>Rs. " . number_format($monthlyDonations - $monthlyExpenses, 2) . "</span>
                </div>
                <div class='summary-row'>
                    <span class='summary-label'>Yearly Donations:</span>
                    <span class='summary-value'>Rs. " . number_format($yearlyDonations, 2) . "</span>
                </div>
                <div class='summary-row'>
                    <span class='summary-label'>Yearly Expenses:</span>
                    <span class='summary-value'>Rs. " . number_format($yearlyExpenses, 2) . "</span>
                </div>
                <div class='summary-row'>
                    <span class='summary-label'>Yearly Balance:</span>
                    <span class='summary-value'>Rs. " . number_format($yearlyDonations - $yearlyExpenses, 2) . "</span>
                </div>
            </div>
        </div>
        
        <div class='section'>
            <h2>Donation Breakdown</h2>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th class='percentage'>Count</th>
                        <th class='amount'>Total Amount</th>
                        <th class='percentage'>Percentage</th>
                    </tr>
                </thead>
                <tbody>";
    
    $donationTypes = $conn->query("
        SELECT donation_type, COUNT(*) as count, SUM(amount) as total
        FROM donations
        WHERE MONTH(donation_date) = $month AND YEAR(donation_date) = $year
        GROUP BY donation_type
    ");
    
    if ($donationTypes && $donationTypes->num_rows > 0) {
        while ($type = $donationTypes->fetch_assoc()) {
            $percentage = $monthlyDonations > 0 ? ($type['total'] / $monthlyDonations * 100) : 0;
            $html .= "
                    <tr>
                        <td>" . htmlspecialchars($type['donation_type']) . "</td>
                        <td class='percentage'>" . $type['count'] . "</td>
                        <td class='amount'>Rs. " . number_format($type['total'], 2) . "</td>
                        <td class='percentage'>" . number_format($percentage, 1) . "%</td>
                    </tr>";
        }
    } else {
        $html .= "<tr><td colspan='4' style='text-align: center;'>No donations this period</td></tr>";
    }
    
    $html .= "
                </tbody>
            </table>
        </div>
        
        <div class='section'>
            <h2>Expense Breakdown</h2>
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class='percentage'>Count</th>
                        <th class='amount'>Total Amount</th>
                        <th class='percentage'>Percentage</th>
                    </tr>
                </thead>
                <tbody>";
    
    $expenseTypes = $conn->query("
        SELECT category, COUNT(*) as count, SUM(amount) as total
        FROM expenses
        WHERE MONTH(expense_date) = $month AND YEAR(expense_date) = $year
        GROUP BY category
    ");
    
    if ($expenseTypes && $expenseTypes->num_rows > 0) {
        while ($category = $expenseTypes->fetch_assoc()) {
            $percentage = $monthlyExpenses > 0 ? ($category['total'] / $monthlyExpenses * 100) : 0;
            $html .= "
                    <tr>
                        <td>" . htmlspecialchars($category['category']) . "</td>
                        <td class='percentage'>" . $category['count'] . "</td>
                        <td class='amount'>Rs. " . number_format($category['total'], 2) . "</td>
                        <td class='percentage'>" . number_format($percentage, 1) . "%</td>
                    </tr>";
        }
    } else {
        $html .= "<tr><td colspan='4' style='text-align: center;'>No expenses this period</td></tr>";
    }
    
    $html .= "
                </tbody>
            </table>
        </div>
        
        <div class='footer'>
            <p>This is an automatically generated report. For questions, please contact the admin.</p>
        </div>
    </body>
    </html>";
    
    $filename = "report_{$monthName}_{$year}_" . date('Ymd_His') . ".html";
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo $html;
    exit();
}

function downloadVolunteerReportCSV($conn, $volunteer_id) {
    $volunteer = $conn->query("SELECT name FROM community_members WHERE id = $volunteer_id")->fetch_assoc();
    if (!$volunteer) {
        http_response_code(404);
        exit('Volunteer not found');
    }
    
    $filename = "volunteer_report_" . str_replace(' ', '_', $volunteer['name']) . "_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
    
    // Header
    fputcsv($output, ['VOLUNTEER PAYMENT REPORT']);
    fputcsv($output, ['Volunteer: ' . $volunteer['name']]);
    fputcsv($output, ['Generated: ' . date('d-m-Y H:i:s')]);
    fputcsv($output, []);
    
    // Get volunteer details
    $volunteerData = $conn->query("
        SELECT cm.id, cm.name, cm.contact, cm.email, cm.monthly_fee, cm.created_at,
               COALESCE(SUM(cp.amount), 0) as total_paid,
               DATEDIFF(NOW(), cm.created_at) DIV 30 as months_since_join
        FROM community_members cm
        LEFT JOIN community_payments cp ON cm.id = cp.member_id
        WHERE cm.id = $volunteer_id
        GROUP BY cm.id
    ")->fetch_assoc();
    
    if ($volunteerData) {
        $months = max(1, $volunteerData['months_since_join']);
        $expected_paid = $volunteerData['monthly_fee'] * $months;
        $outstanding = max(0, $expected_paid - $volunteerData['total_paid']);
        
        fputcsv($output, ['DETAILS']);
        fputcsv($output, ['Field', 'Value']);
        fputcsv($output, ['Name', $volunteerData['name']]);
        fputcsv($output, ['Contact', $volunteerData['contact']]);
        fputcsv($output, ['Email', $volunteerData['email']]);
        fputcsv($output, ['Monthly Fee (Rs.)', number_format($volunteerData['monthly_fee'], 2)]);
        fputcsv($output, ['Registration Date', date('d-m-Y', strtotime($volunteerData['created_at']))]);
        fputcsv($output, ['Months Active', $months]);
        fputcsv($output, ['Expected Payment (Rs.)', number_format($expected_paid, 2)]);
        fputcsv($output, ['Total Paid (Rs.)', number_format($volunteerData['total_paid'], 2)]);
        fputcsv($output, ['Outstanding (Rs.)', number_format($outstanding, 2)]);
        fputcsv($output, []);
    }
    
    // Payment history
    fputcsv($output, ['PAYMENT HISTORY']);
    fputcsv($output, ['Month/Year', 'Amount (Rs.)', 'Status', 'Payment Date']);
    
    $payments = $conn->query("
        SELECT month, year, amount, status, payment_date
        FROM community_payments
        WHERE member_id = $volunteer_id
        ORDER BY year DESC, month DESC
    ");
    
    if ($payments && $payments->num_rows > 0) {
        while ($payment = $payments->fetch_assoc()) {
            fputcsv($output, [
                sprintf('%02d/%04d', $payment['month'], $payment['year']),
                number_format($payment['amount'], 2),
                ucfirst($payment['status']),
                $payment['payment_date'] ? date('d-m-Y', strtotime($payment['payment_date'])) : 'N/A'
            ]);
        }
    } else {
        fputcsv($output, ['No payments recorded', '', '', '']);
    }
    
    fclose($output);
    exit();
}

function downloadVolunteerReportPDF($conn, $volunteer_id) {
    $volunteer = $conn->query("SELECT name FROM community_members WHERE id = $volunteer_id")->fetch_assoc();
    if (!$volunteer) {
        http_response_code(404);
        exit('Volunteer not found');
    }
    
    // Get volunteer details
    $volunteerData = $conn->query("
        SELECT cm.id, cm.name, cm.contact, cm.email, cm.monthly_fee, cm.created_at,
               COALESCE(SUM(cp.amount), 0) as total_paid,
               DATEDIFF(NOW(), cm.created_at) DIV 30 as months_since_join
        FROM community_members cm
        LEFT JOIN community_payments cp ON cm.id = cp.member_id
        WHERE cm.id = $volunteer_id
        GROUP BY cm.id
    ")->fetch_assoc();
    
    if (!$volunteerData) {
        http_response_code(404);
        exit('Volunteer not found');
    }
    
    $months = max(1, $volunteerData['months_since_join']);
    $expected_paid = $volunteerData['monthly_fee'] * $months;
    $outstanding = max(0, $expected_paid - $volunteerData['total_paid']);
    
    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #1B6E4F; padding-bottom: 15px; }
            .header h1 { color: #1B6E4F; margin: 0; }
            .header p { margin: 5px 0; color: #666; }
            .section { margin-bottom: 30px; }
            .section h2 { color: #1B6E4F; border-left: 5px solid #D4AF37; padding-left: 10px; margin-top: 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background-color: #1B6E4F; color: white; padding: 12px; text-align: left; }
            td { padding: 10px; border-bottom: 1px solid #ddd; }
            tr:hover { background-color: #f5f5f5; }
            .amount { text-align: right; font-weight: bold; }
            .details-box { background-color: #f9f9f9; border: 2px solid #1B6E4F; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .detail-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #ddd; }
            .detail-row:last-child { border-bottom: none; }
            .detail-label { font-weight: bold; color: #333; }
            .detail-value { color: #1B6E4F; font-weight: bold; }
            .status-paid { color: #27AE60; background-color: #d4edda; padding: 4px 8px; border-radius: 3px; }
            .status-partial { color: #F39C12; background-color: #fff3cd; padding: 4px 8px; border-radius: 3px; }
            .status-overpaid { color: #27AE60; background-color: #d4edda; padding: 4px 8px; border-radius: 3px; }
            .footer { text-align: center; margin-top: 30px; color: #999; font-size: 12px; border-top: 1px solid #ddd; padding-top: 15px; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>MASJID MANAGEMENT SYSTEM</h1>
            <h2>Volunteer Payment Report</h2>
            <p><strong>" . htmlspecialchars($volunteer['name']) . "</strong></p>
            <p>Generated: " . date('d-m-Y H:i:s') . "</p>
        </div>
        
        <div class='section'>
            <h2>Volunteer Details</h2>
            <div class='details-box'>
                <div class='detail-row'>
                    <span class='detail-label'>Name:</span>
                    <span class='detail-value'>" . htmlspecialchars($volunteerData['name']) . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Contact:</span>
                    <span class='detail-value'>" . htmlspecialchars($volunteerData['contact']) . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Email:</span>
                    <span class='detail-value'>" . htmlspecialchars($volunteerData['email']) . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Monthly Fee:</span>
                    <span class='detail-value'>Rs. " . number_format($volunteerData['monthly_fee'], 2) . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Registration Date:</span>
                    <span class='detail-value'>" . date('d-m-Y', strtotime($volunteerData['created_at'])) . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Months Active:</span>
                    <span class='detail-value'>" . $months . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Expected Payment:</span>
                    <span class='detail-value'>Rs. " . number_format($expected_paid, 2) . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label'>Total Paid:</span>
                    <span class='detail-value'>Rs. " . number_format($volunteerData['total_paid'], 2) . "</span>
                </div>
                <div class='detail-row'>
                    <span class='detail-label' style='color: #E74C3C;'>Outstanding:</span>
                    <span class='detail-value' style='color: #E74C3C;'>Rs. " . number_format($outstanding, 2) . "</span>
                </div>
            </div>
        </div>
        
        <div class='section'>
            <h2>Payment History</h2>
            <table>
                <thead>
                    <tr>
                        <th>Month/Year</th>
                        <th class='amount'>Amount</th>
                        <th>Status</th>
                        <th>Payment Date</th>
                    </tr>
                </thead>
                <tbody>";
    
    $payments = $conn->query("
        SELECT month, year, amount, status, payment_date
        FROM community_payments
        WHERE member_id = $volunteer_id
        ORDER BY year DESC, month DESC
    ");
    
    if ($payments && $payments->num_rows > 0) {
        while ($payment = $payments->fetch_assoc()) {
            $statusClass = 'status-' . strtolower($payment['status']);
            $html .= "
                    <tr>
                        <td>" . sprintf('%02d/%04d', $payment['month'], $payment['year']) . "</td>
                        <td class='amount'>Rs. " . number_format($payment['amount'], 2) . "</td>
                        <td><span class='$statusClass'>" . ucfirst($payment['status']) . "</span></td>
                        <td>" . ($payment['payment_date'] ? date('d-m-Y', strtotime($payment['payment_date'])) : 'N/A') . "</td>
                    </tr>";
        }
    } else {
        $html .= "<tr><td colspan='4' style='text-align: center;'>No payments recorded</td></tr>";
    }
    
    $html .= "
                </tbody>
            </table>
        </div>
        
        <div class='footer'>
            <p>This is an automatically generated report. For questions, please contact the admin.</p>
        </div>
    </body>
    </html>";
    
    $filename = "volunteer_report_" . str_replace(' ', '_', $volunteer['name']) . "_" . date('Ymd_His') . ".html";
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo $html;
    exit();
}
?>
