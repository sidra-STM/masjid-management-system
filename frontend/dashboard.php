<?php
require_once __DIR__ . '/../backend/auth-check.php';
require_once __DIR__ . '/../backend/config.php';

// Get the time period from request (default: today)
$period = isset($_GET['period']) && in_array($_GET['period'], ['today', 'week', 'month']) ? $_GET['period'] : 'today';

// Calculate date ranges
$today = date('Y-m-d');
$startDate = $today;
$endDate = $today;

switch($period) {
    case 'week':
        $startDate = date('Y-m-d', strtotime('monday this week'));
        $endDate = date('Y-m-d', strtotime('sunday this week'));
        break;
    case 'month':
        $startDate = date('Y-m-01');
        $endDate = date('Y-m-t');
        break;
    case 'today':
    default:
        $startDate = $today;
        $endDate = $today;
        break;
}

/* ---------------------------
   TOTAL DONATIONS (from donations table)
--------------------------- */
$donationQuery = "
    SELECT COALESCE(SUM(amount), 0) AS total_donations 
    FROM donations 
    WHERE DATE(donation_date) BETWEEN ? AND ?
";
$stmt = $conn->prepare($donationQuery);
if (!$stmt) {
    $totalDonations = 0;
} else {
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $donationData = $stmt->get_result()->fetch_assoc();
    $totalDonations = $donationData['total_donations'] ?? 0;
    $stmt->close();
}

/* ---------------------------
   TOTAL EXPENSES
--------------------------- */
$expenseQuery = "SELECT COALESCE(SUM(amount), 0) AS total_expenses FROM expenses WHERE DATE(expense_date) BETWEEN ? AND ?";
$stmt = $conn->prepare($expenseQuery);
if (!$stmt) {
    $totalExpenses = 0;
} else {
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $expenseData = $stmt->get_result()->fetch_assoc();
    $totalExpenses = $expenseData['total_expenses'] ?? 0;
    $stmt->close();
}

/* ---------------------------
   REMAINING BALANCE
--------------------------- */
$remainingBalance = $totalDonations - $totalExpenses;

/* ---------------------------
   MONTHLY GOAL PROGRESS
--------------------------- */
// Fetch monthly goal from settings
$goalQuery = "SELECT monthly_fee FROM settings WHERE id = 1 LIMIT 1";
$goalResult = $conn->query($goalQuery);
$monthly_goal = 200000; // Default fallback
if ($goalResult && $goalResult->num_rows > 0) {
    $goalData = $goalResult->fetch_assoc();
    $monthly_goal = $goalData['monthly_fee'] ? intval($goalData['monthly_fee']) * 10 : 200000; // Assuming ~10 volunteers
}

$monthlyPaidQuery = "
    SELECT COALESCE(SUM(amount), 0) AS total 
    FROM community_payments 
    WHERE payment_type = 'monthly' 
    AND DATE(created_at) BETWEEN ? AND ?
";
$stmt = $conn->prepare($monthlyPaidQuery);
if (!$stmt) {
    $monthlyPaid = 0;
} else {
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $monthlyPaidData = $stmt->get_result()->fetch_assoc();
    $monthlyPaid = $monthlyPaidData['total'] ?? 0;
    $stmt->close();
}

$monthlyGoalProgress = $monthly_goal > 0 ? min(($monthlyPaid / $monthly_goal) * 100, 100) : 0;

/* ---------------------------
   TOTAL ACTIVE VOLUNTEERS
--------------------------- */
$activeVolunteersQuery = "
    SELECT COUNT(*) AS total 
    FROM members 
    WHERE role='Volunteer' AND status='Active'
";
$stmt = $conn->prepare($activeVolunteersQuery);
if (!$stmt) {
    $activeVolunteers = 0;
} else {
    $stmt->execute();
    $activeVolunteerData = $stmt->get_result()->fetch_assoc();
    $activeVolunteers = $activeVolunteerData['total'] ?? 0;
    $stmt->close();
}

/* ---------------------------
   WOOD CONSUMPTION TRACKING
--------------------------- */
// Initialize wood variables with defaults
$woodPaid = 0;
$wood_dues = 0;
$total_volunteers = 0;
$wood_contributors_current_year = 0;

try {
    // Wood fees paid this period (from both sources)
    $woodPaidQuery = "
        SELECT COALESCE(SUM(amount), 0) AS total 
        FROM community_payments 
        WHERE payment_type = 'wood' 
        AND DATE(payment_date) BETWEEN ? AND ?
        
        UNION ALL
        
        SELECT COALESCE(SUM(amount), 0) as total
        FROM wood_contributions
        WHERE DATE(payment_date) BETWEEN ? AND ?
    ";
    $stmt = $conn->prepare($woodPaidQuery);
    if ($stmt) {
        $stmt->bind_param("ssss", $startDate, $endDate, $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        $woodPaid = 0;
        while ($row = $result->fetch_assoc()) {
            $woodPaid += $row['total'];
        }
        $stmt->close();
    }

    // Total outstanding wood dues (current year - from wood_contributions table)
    $current_year = date('Y');
    $result = $conn->query("SELECT COUNT(*) as count FROM community_members");
    if ($result) {
        $total_volunteers = $result->fetch_assoc()['count'] ?? 0;
    }
    
    $result = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM wood_contributions WHERE year = $current_year");
    if ($result) {
        $wood_paid_current_year = $result->fetch_assoc()['total'] ?? 0;
    }

    // Calculate wood dues: volunteers that haven't paid 1000 PKR this year
    $woodDuesQuery = "
        SELECT COUNT(DISTINCT wc.volunteer_id) as contributors, COALESCE(SUM(wc.amount), 0) as total_paid
        FROM wood_contributions wc
        WHERE wc.year = $current_year
    ";
    $result = $conn->query($woodDuesQuery);
    if ($result) {
        $woodDuesData = $result->fetch_assoc();
        $wood_contributors_current_year = $woodDuesData['contributors'] ?? 0;
        $wood_dues = max(($total_volunteers - $wood_contributors_current_year) * 1000, 0);
    }
} catch (Exception $e) {
    // Table doesn't exist, use defaults
    $woodPaid = 0;
    $wood_dues = 0;
    $total_volunteers = $conn->query("SELECT COUNT(*) as count FROM community_members")->fetch_assoc()['count'] ?? 0;
    $wood_contributors_current_year = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Masjid Management System</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/style-modern.css">
</head>
<body>

<div class="dashboard">
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <!-- Header -->
        <div class="content-header">
            <div class="header-top">
                <div class="header-title">
                    <h1>Dashboard</h1>
                    <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></strong></p>
                </div>
                <div class="header-actions">
                    <a href="../backend/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <div class="content-scroll">
            <!-- Period Tabs -->
            <div class="tabs-container">
                <button class="tab-btn <?= $period === 'today' ? 'active' : '' ?>" onclick="switchTab('today')">
                    <i class="fas fa-calendar-day"></i> Today
                </button>
                <button class="tab-btn <?= $period === 'week' ? 'active' : '' ?>" onclick="switchTab('week')">
                    <i class="fas fa-calendar-week"></i> Week
                </button>
                <button class="tab-btn <?= $period === 'month' ? 'active' : '' ?>" onclick="switchTab('month')">
                    <i class="fas fa-calendar-alt"></i> Month
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card donations">
                    <div class="card-header">
                        <div class="card-title">Total Donations</div>
                        <div class="card-icon"><i class="fas fa-hand-holding-heart"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($totalDonations) ?></div>
                    <div class="card-change"><i class="fas fa-arrow-up"></i> Period Total</div>
                </div>

                <div class="summary-card expenses">
                    <div class="card-header">
                        <div class="card-title">Total Expenses</div>
                        <div class="card-icon"><i class="fas fa-money-bill-wave"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($totalExpenses) ?></div>
                    <div class="card-change"><i class="fas fa-arrow-up"></i> Period Total</div>
                </div>

                <div class="summary-card balance">
                    <div class="card-header">
                        <div class="card-title">Remaining Balance</div>
                        <div class="card-icon"><i class="fas fa-wallet"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($remainingBalance) ?></div>
                    <div class="card-change"><i class="fas fa-balance-scale"></i> Net</div>
                </div>

                <div class="summary-card volunteers">
                    <div class="card-header">
                        <div class="card-title">Active Volunteers</div>
                        <div class="card-icon"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-amount"><?= $activeVolunteers ?></div>
                    <div class="card-change"><i class="fas fa-check-circle"></i> Active</div>
                </div>

                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Monthly Goal Progress</div>
                        <div class="card-icon" style="background: rgba(212, 175, 55, 0.1); color: var(--accent-gold);"><i class="fas fa-chart-line"></i></div>
                    </div>
                    <div class="card-amount"><?= number_format($monthlyGoalProgress, 1) ?>%</div>
                    <div class="progress-bar">
                        <div class="progress-bar-fill" style="width: <?= min($monthlyGoalProgress, 100) ?>%"></div>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Volunteer Dues Outstanding</div>
                        <div class="card-icon" style="background: rgba(231, 76, 60, 0.1); color: #E74C3C;"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?= number_format($wood_dues ?? 0) ?></div>
                    <div class="card-change"><i class="fas fa-info-circle"></i> Outstanding</div>
                </div>
            </div>

            <!-- Recent Activity Section -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 32px;">
                <!-- Recent Donations -->
                <div class="card">
                    <h3><i class="fas fa-hand-holding-heart"></i> Recent Donations</h3>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Donor</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $recentDonations = $conn->query("
                                    SELECT donor_name, amount, donation_date
                                    FROM donations
                                    ORDER BY donation_date DESC
                                    LIMIT 5
                                ");
                                
                                if($recentDonations && $recentDonations->num_rows > 0) {
                                    while($don = $recentDonations->fetch_assoc()){
                                        $donorName = $don['donor_name'] ?: 'Anonymous Donor';
                                        $amount = number_format($don['amount'], 2);
                                        $date = date('d M Y', strtotime($don['donation_date']));
                                        echo "
                                        <tr>
                                            <td>" . htmlspecialchars($donorName) . "</td>
                                            <td><strong>Rs. {$amount}</strong></td>
                                            <td>{$date}</td>
                                        </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='3' style='text-align: center; padding: 40px;'>No recent donations</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Volunteer Records -->
                <div class="card">
                    <h3><i class="fas fa-users"></i> Volunteer Records (Outstanding Dues)</h3>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Outstanding Dues</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $volunteers = null;
                                $query_error = false;
                                
                                try {
                                    $volunteers = $conn->query("
                                        SELECT 
                                            cm.id, 
                                            cm.name,
                                            cm.monthly_fee,
                                            DATEDIFF(NOW(), cm.created_at) DIV 30 as months_since_join,
                                            COALESCE(SUM(cp.amount), 0) as total_paid,
                                            COALESCE(SUM(wc.amount), 0) as total_wood_paid
                                        FROM community_members cm
                                        LEFT JOIN community_payments cp ON cm.id = cp.member_id
                                        LEFT JOIN wood_contributions wc ON cm.id = wc.volunteer_id AND wc.year = YEAR(NOW())
                                        GROUP BY cm.id, cm.name, cm.monthly_fee, cm.created_at
                                        ORDER BY name ASC
                                        LIMIT 10
                                    ");
                                } catch (Exception $e) {
                                    // Fallback query without wood_contributions table
                                    $query_error = true;
                                    $volunteers = $conn->query("
                                        SELECT 
                                            cm.id, 
                                            cm.name,
                                            cm.monthly_fee,
                                            DATEDIFF(NOW(), cm.created_at) DIV 30 as months_since_join,
                                            COALESCE(SUM(cp.amount), 0) as total_paid,
                                            0 as total_wood_paid
                                        FROM community_members cm
                                        LEFT JOIN community_payments cp ON cm.id = cp.member_id
                                        GROUP BY cm.id, cm.name, cm.monthly_fee, cm.created_at
                                        ORDER BY name ASC
                                        LIMIT 10
                                    ");
                                }
                                
                                if($volunteers && $volunteers->num_rows > 0) {
                                    $displayed_count = 0;
                                    while($vol = $volunteers->fetch_assoc()){
                                        $months = max(1, $vol['months_since_join']);
                                        $expected_paid = $vol['monthly_fee'] * $months;
                                        $monthly_outstanding = max(0, $expected_paid - $vol['total_paid']);
                                        
                                        // Wood contribution outstanding (minimum 1000 per year)
                                        $wood_outstanding = max(0, 1000 - $vol['total_wood_paid']);
                                        
                                        // Total outstanding
                                        $total_outstanding = $monthly_outstanding + $wood_outstanding;
                                        
                                        if ($total_outstanding > 0 && $displayed_count < 5) {
                                            echo "
                                            <tr>
                                                <td><strong>" . htmlspecialchars($vol['name']) . "</strong></td>
                                                <td>
                                                    <div style='font-weight: 600;'>
                                                        <span style='color: #E74C3C;'>Rs. " . number_format($total_outstanding, 2) . "</span>
                                                        <br>
                                                        <small style='color: #999; font-weight: 400; font-size: 11px;'>
                                                            Monthly: Rs. " . number_format($monthly_outstanding, 2) . " | Wood: Rs. " . number_format($wood_outstanding, 2) . "
                                                        </small>
                                                    </div>
                                                </td>
                                            </tr>";
                                            $displayed_count++;
                                        }
                                    }
                                    
                                    if ($displayed_count == 0) {
                                        echo "<tr><td colspan='2' style='text-align: center; padding: 40px;'>No volunteers with outstanding dues</td></tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='2' style='text-align: center; padding: 40px;'>No volunteers found</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(period) {
    window.location.href = '?period=' + period;
}
</script>

</body>
</html>
