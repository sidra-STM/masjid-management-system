<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit();
}

include '../backend/config.php';

// Get date range for reports
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : date('m');

// Generate monthly report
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Masjid Management System</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/style-modern.css">
</head>
<body>

<div class="dashboard">
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="content-header">
            <div class="header-top">
                <div class="header-title">
                    <h1>Reports</h1>
                    <p>View financial and operational reports</p>
                </div>
                <div class="header-actions">
                    <a href="../backend/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <div class="content-scroll">
            <!-- Period Selection -->
            <div class="card">
                <h3><i class="fas fa-calendar"></i> Report Period</h3>
                <form class="form-grid" method="GET" action="" style="display: flex; gap: 12px; align-items: flex-end;">
                    <div class="form-group" style="flex: 1; margin: 0;">
                        <label for="month">Month</label>
                        <select id="month" name="month">
                            <?php for($i = 1; $i <= 12; $i++) { ?>
                                <option value="<?=$i?>" <?= $i == $month ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 1; margin: 0;">
                        <label for="year">Year</label>
                        <select id="year" name="year">
                            <?php for($y = 2020; $y <= date('Y'); $y++) { ?>
                                <option value="<?=$y?>" <?= $y == $year ? 'selected' : '' ?>><?=$y?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin: 0;">
                        <i class="fas fa-search"></i> View Report
                    </button>
                </form>
            </div>

            <!-- Download Options -->
            <div class="card">
                <h3><i class="fas fa-download"></i> Download Reports</h3>
                <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                    <form method="POST" action="../backend/download-report.php" style="display: inline;">
                        <input type="hidden" name="month" value="<?=$month?>">
                        <input type="hidden" name="year" value="<?=$year?>">
                        <input type="hidden" name="type" value="overall">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-file-csv"></i> Download Overall Report (CSV)
                        </button>
                    </form>
                    <form method="POST" action="../backend/download-report.php" style="display: inline;">
                        <input type="hidden" name="month" value="<?=$month?>">
                        <input type="hidden" name="year" value="<?=$year?>">
                        <input type="hidden" name="type" value="overall_pdf">
                        <button type="submit" class="btn btn-secondary">
                            <i class="fas fa-file-pdf"></i> Download Overall Report (PDF)
                        </button>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card donations">
                    <div class="card-header">
                        <div class="card-title">Monthly Donations</div>
                        <div class="card-icon"><i class="fas fa-hand-holding-heart"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($monthlyDonations, 2) ?></div>
                    <div class="card-change"><i class="fas fa-calendar"></i> This Month</div>
                </div>

                <div class="summary-card expenses">
                    <div class="card-header">
                        <div class="card-title">Monthly Expenses</div>
                        <div class="card-icon"><i class="fas fa-money-bill-wave"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($monthlyExpenses, 2) ?></div>
                    <div class="card-change"><i class="fas fa-calendar"></i> This Month</div>
                </div>

                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Yearly Donations</div>
                        <div class="card-icon" style="background: rgba(39, 174, 96, 0.1); color: #27AE60;"><i class="fas fa-gift"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($yearlyDonations, 2) ?></div>
                    <div class="card-change"><i class="fas fa-calendar-year"></i> Year <?=$year?></div>
                </div>

                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Yearly Expenses</div>
                        <div class="card-icon" style="background: rgba(231, 76, 60, 0.1); color: #E74C3C;"><i class="fas fa-building"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($yearlyExpenses, 2) ?></div>
                    <div class="card-change"><i class="fas fa-calendar-year"></i> Year <?=$year?></div>
                </div>
            </div>

            <!-- Donation Breakdown -->
            <div class="card">
                <h3><i class="fas fa-chart-pie"></i> Monthly Donation Breakdown</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Count</th>
                                <th>Total Amount</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $donationTypes = $conn->query("
                                SELECT donation_type, COUNT(*) as count, SUM(amount) as total
                                FROM donations
                                WHERE MONTH(donation_date) = $month AND YEAR(donation_date) = $year
                                GROUP BY donation_type
                            ");
                            
                            if ($donationTypes && $donationTypes->num_rows > 0) {
                                while ($type = $donationTypes->fetch_assoc()) {
                                    $percentage = $monthlyDonations > 0 ? ($type['total'] / $monthlyDonations * 100) : 0;
                                    echo "
                                    <tr>
                                        <td><span class='badge badge-info'>" . htmlspecialchars($type['donation_type']) . "</span></td>
                                        <td>" . $type['count'] . "</td>
                                        <td><strong>Rs. " . number_format($type['total'], 2) . "</strong></td>
                                        <td>" . number_format($percentage, 1) . "%</td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align: center; padding: 20px;'>No donations this period</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Expense Breakdown -->
            <div class="card">
                <h3><i class="fas fa-chart-bar"></i> Monthly Expense Breakdown</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Count</th>
                                <th>Total Amount</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $expenseTypes = $conn->query("
                                SELECT category, COUNT(*) as count, SUM(amount) as total
                                FROM expenses
                                WHERE MONTH(expense_date) = $month AND YEAR(expense_date) = $year
                                GROUP BY category
                            ");
                            
                            if ($expenseTypes && $expenseTypes->num_rows > 0) {
                                while ($category = $expenseTypes->fetch_assoc()) {
                                    $percentage = $monthlyExpenses > 0 ? ($category['total'] / $monthlyExpenses * 100) : 0;
                                    echo "
                                    <tr>
                                        <td><span class='badge badge-primary'>" . htmlspecialchars($category['category']) . "</span></td>
                                        <td>" . $category['count'] . "</td>
                                        <td><strong>Rs. " . number_format($category['total'], 2) . "</strong></td>
                                        <td>" . number_format($percentage, 1) . "%</td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align: center; padding: 20px;'>No expenses this period</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Volunteer Reports -->
            <div class="card">
                <h3><i class="fas fa-users"></i> Volunteer Payment Reports</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Volunteer Name</th>
                                <th>Contact</th>
                                <th>Monthly Due</th>
                                <th>Total Paid</th>
                                <th>Outstanding</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $volunteers = $conn->query("
                                SELECT cm.id, cm.name, cm.contact, cm.monthly_fee,
                                       COALESCE(SUM(cp.amount), 0) as total_paid,
                                       DATEDIFF(NOW(), cm.created_at) DIV 30 as months_since_join
                                FROM community_members cm
                                LEFT JOIN community_payments cp ON cm.id = cp.member_id
                                GROUP BY cm.id, cm.name, cm.contact, cm.monthly_fee, cm.created_at
                                ORDER BY cm.created_at DESC
                            ");
                            
                            if ($volunteers && $volunteers->num_rows > 0) {
                                while ($volunteer = $volunteers->fetch_assoc()) {
                                    $months = max(1, $volunteer['months_since_join']);
                                    $expected_paid = $volunteer['monthly_fee'] * $months;
                                    $outstanding = max(0, $expected_paid - $volunteer['total_paid']);
                                    
                                    echo "
                                    <tr>
                                        <td><strong>" . htmlspecialchars($volunteer['name']) . "</strong></td>
                                        <td>" . htmlspecialchars($volunteer['contact']) . "</td>
                                        <td>Rs. " . number_format($volunteer['monthly_fee'], 2) . "</td>
                                        <td>Rs. " . number_format($volunteer['total_paid'], 2) . "</td>
                                        <td><span style='color: #E74C3C; font-weight: 600;'>Rs. " . number_format($outstanding, 2) . "</span></td>
                                        <td>
                                            <form method='POST' action='../backend/download-report.php' style='display: inline;'>
                                                <input type='hidden' name='volunteer_id' value='" . $volunteer['id'] . "'>
                                                <input type='hidden' name='type' value='volunteer'>
                                                <button type='submit' class='btn btn-sm' style='padding: 6px 12px; font-size: 12px;' title='Download CSV'>
                                                    <i class='fas fa-download'></i> CSV
                                                </button>
                                            </form>
                                            <form method='POST' action='../backend/download-report.php' style='display: inline;'>
                                                <input type='hidden' name='volunteer_id' value='" . $volunteer['id'] . "'>
                                                <input type='hidden' name='type' value='volunteer_pdf'>
                                                <button type='submit' class='btn btn-sm btn-secondary' style='padding: 6px 12px; font-size: 12px;' title='Download PDF'>
                                                    <i class='fas fa-file-pdf'></i> PDF
                                                </button>
                                            </form>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6' style='text-align: center; padding: 20px;'>No volunteers registered</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
