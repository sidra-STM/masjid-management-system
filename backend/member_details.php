<?php
include("../backend/config.php");

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo "Invalid member ID";
    exit;
}

try {
    $member = $conn->query("SELECT * FROM community_members WHERE id=$id")->fetch_assoc();
    $payments = $conn->query("SELECT * FROM community_payments WHERE id=$id ORDER BY year DESC, month DESC");

    if (!$member) {
        echo "Member not found";
        exit;
    }

    // Calculate stats
    $total_paid = 0;
    $payment_count = 0;

    echo "<div style='margin-bottom: 20px;'>";
    echo "<h4 style='margin-top: 0;'>" . htmlspecialchars($member['name']) . "</h4>";
    echo "<p><strong>Contact:</strong> " . htmlspecialchars($member['contact'] ?? 'N/A') . "</p>";
    echo "<p><strong>Member Since:</strong> " . date('d M Y', strtotime($member['created_at'])) . "</p>";
    echo "</div>";

    echo "<div style='margin-bottom: 20px;'>";
    echo "<strong style='font-size: 16px;'>Payment Transactions</strong>";
    echo "</div>";

    echo "<table style='width:100%; border-collapse: collapse; font-size: 13px;'>";
    echo "<thead>";
    echo "<tr style='background-color: #f8f9fa;'>";
    echo "<th style='padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;'>Month</th>";
    echo "<th style='padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;'>Year</th>";
    echo "<th style='padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;'>Type</th>";
    echo "<th style='padding: 10px; text-align: right; border-bottom: 2px solid #dee2e6;'>Amount</th>";
    echo "<th style='padding: 10px; text-align: center; border-bottom: 2px solid #dee2e6;'>Status</th>";
    echo "<th style='padding: 10px; text-align: left; border-bottom: 2px solid #dee2e6;'>Date</th>";
    echo "</tr>";
    echo "</thead>";
    echo "<tbody>";

    if ($payments->num_rows === 0) {
        echo "<tr><td colspan='6' style='padding: 20px; text-align: center; color: #999;'>No payments recorded</td></tr>";
    } else {
        while ($p = $payments->fetch_assoc()) {
            $total_paid += $p['amount'];
            $payment_count++;

            $month_name = date('F', mktime(0, 0, 0, $p['month'], 1));
            $status = htmlspecialchars($p['status'] ?? 'Partial');
            $badge_color = ($status === 'Paid') ? '#d4edda' : '#fff3cd';
            $badge_text_color = ($status === 'Paid') ? '#155724' : '#856404';
            
            // Payment type badge
            $type = $p['payment_type'] ?? 'monthly';
            $type_badge_colors = [
                'monthly' => ['bg' => '#cfe2ff', 'text' => '#084298', 'label' => 'Monthly'],
                'donation' => ['bg' => '#fff3cd', 'text' => '#664d03', 'label' => 'Donation'],
                'wood' => ['bg' => '#d1ecf1', 'text' => '#0c5460', 'label' => 'Wood Fee']
            ];
            
            $type_info = $type_badge_colors[$type] ?? $type_badge_colors['monthly'];

            echo "<tr style='border-bottom: 1px solid #eee;'>";
            echo "<td style='padding: 10px;'>$month_name</td>";
            echo "<td style='padding: 10px;'>" . $p['year'] . "</td>";
            echo "<td style='padding: 10px;'>";
            echo "<span style='background-color: " . $type_info['bg'] . "; color: " . $type_info['text'] . "; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;'>";
            echo $type_info['label'];
            echo "</span>";
            echo "</td>";
            echo "<td style='padding: 10px; text-align: right;'>Rs. " . number_format($p['amount'], 2) . "</td>";
            echo "<td style='padding: 10px; text-align: center;'>";
            echo "<span style='background-color: $badge_color; color: $badge_text_color; padding: 4px 8px; border-radius: 4px; font-weight: 600;'>";
            echo $status;
            echo "</span>";
            echo "</td>";
            echo "<td style='padding: 10px;'>" . date('d M Y', strtotime($p['created_at'])) . "</td>";
            echo "</tr>";
        }
    }

    echo "</tbody>";
    echo "</table>";

    // Summary
    echo "<div style='margin-top: 20px; background-color: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #1f7a4d;'>";
    echo "<strong>Summary</strong><br>";
    echo "Total Payments: " . $payment_count . "<br>";
    echo "Total Amount Paid: <strong>Rs. " . number_format($total_paid, 2) . "</strong>";
    echo "</div>";

    // Action buttons
    echo "<div style='margin-top: 15px; display: flex; gap: 10px;'>";
    echo "<a href='../backend/reports.php?action=download_csv&member_id=$id' style='padding: 8px 15px; background: #1f7a4d; color: white; border-radius: 6px; text-decoration: none; font-weight: 600;'>";
    echo "<i class='fas fa-download'></i> Download Report";
    echo "</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "Error loading member details";
}
?>

