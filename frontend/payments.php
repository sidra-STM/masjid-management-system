<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit();
}

include("../backend/config.php");
include("../backend/payments.php");

$totalMembers = $conn->query("SELECT COUNT(*) as total FROM community_members")->fetch_assoc()['total'] ?? 0;
$monthlyFee = 500;

$currentMonth = date("n");
$currentYear = date("Y");

$totalPaidThisMonth = $conn->query("
    SELECT SUM(amount) as total 
    FROM community_payments 
    WHERE status='Paid' AND month=$currentMonth AND year=$currentYear
")->fetch_assoc()['total'] ?? 0;

$totalPaidOverall = $conn->query("SELECT SUM(amount) as total FROM community_payments")->fetch_assoc()['total'] ?? 0;

$totalExpected = 0;
$membersForExpected = $conn->query("SELECT created_at FROM community_members");
while($m = $membersForExpected->fetch_assoc()){
    $joinDate = strtotime($m['created_at']);
    $now = time();
    $months = (date("Y", $now) - date("Y", $joinDate)) * 12 + (date("n", $now) - date("n", $joinDate)) + 1;
    $totalExpected += $months * $monthlyFee;
}

$totalDues = max($totalExpected - $totalPaidOverall, 0);

// Get list of members for dropdown
$members = $conn->query("SELECT id, name FROM community_members ORDER BY name ASC");
$membersList = [];
if ($members) {
    while($m = $members->fetch_assoc()) {
        $membersList[] = $m;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Payments | Masjid Management System</title>
    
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
                    <h1>Volunteer Payments</h1>
                    <p>Manage monthly dues and advance payments</p>
                </div>
                <div class="header-actions">
                    <a href="../backend/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <div class="content-scroll">
            <?php
            // Display alerts if any
            if (!empty($_GET['error'])) {
                echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> " . htmlspecialchars(urldecode($_GET['error'])) . "</div>";
            }
            if (!empty($_GET['success'])) {
                echo "<div class='alert alert-success'><i class='fas fa-check-circle'></i> " . htmlspecialchars(urldecode($_GET['success'])) . "</div>";
            }
            ?>

            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Total Volunteers</div>
                        <div class="card-icon"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $totalMembers; ?></div>
                    <div class="card-change"><i class="fas fa-people"></i> Active</div>
                </div>

                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Paid This Month</div>
                        <div class="card-icon" style="background: rgba(39, 174, 96, 0.1); color: #27AE60;"><i class="fas fa-money-bill"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($totalPaidThisMonth, 2); ?></div>
                    <div class="card-change"><i class="fas fa-calendar"></i> This Month</div>
                </div>

                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Total Collected</div>
                        <div class="card-icon" style="background: rgba(52, 152, 219, 0.1); color: #3498DB;"><i class="fas fa-chart-line"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($totalPaidOverall, 2); ?></div>
                    <div class="card-change"><i class="fas fa-infinity"></i> All Time</div>
                </div>

                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Outstanding Dues</div>
                        <div class="card-icon" style="background: rgba(231, 76, 60, 0.1); color: #E74C3C;"><i class="fas fa-exclamation-triangle"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($totalDues, 2); ?></div>
                    <div class="card-change"><i class="fas fa-clock"></i> Pending</div>
                </div>
            </div>

            <!-- Add Volunteer Form -->
            <div class="card">
                <h3><i class="fas fa-user-plus"></i> Add Volunteer</h3>
                <form class="form-grid" method="POST" action="../backend/payments.php">
                    <div class="form-group">
                        <label for="name">Volunteer Name</label>
                        <input type="text" id="name" name="name" placeholder="Full name" required>
                    </div>

                    <div class="form-group">
                        <label for="contact">Contact</label>
                        <input type="text" id="contact" name="contact" placeholder="Phone number">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Email address">
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" name="add_member" class="btn btn-primary btn-block">
                            <i class="fas fa-plus"></i> Add Volunteer
                        </button>
                    </div>
                </form>
            </div>

            <!-- Payment Recording Form -->
            <div class="card">
                <h3><i class="fas fa-wallet"></i> Record Payment</h3>
                <p style="color: var(--text-light); font-size: 13px; margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i> Minimum monthly due: <strong>Rs. <?= number_format($monthlyFee, 2) ?></strong>
                </p>
                <form class="form-grid" method="POST" action="../backend/payments.php">
                    <div class="form-group">
                        <label for="member_id">Volunteer</label>
                        <select id="member_id" name="member_id" required>
                            <option value="">Select Volunteer</option>
                            <?php foreach($membersList as $member): ?>
                                <option value="<?php echo $member['id']; ?>"><?php echo htmlspecialchars($member['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount (Rs.)</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="1" placeholder="Enter amount" required>
                    </div>

                    <div class="form-group">
                        <label for="payment_date">Payment Date</label>
                        <input type="date" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="advance_months">Advance Payment (Months)</label>
                        <select id="advance_months" name="advance_months">
                            <option value="1">1 Month</option>
                            <option value="2">2 Months</option>
                            <option value="3">3 Months</option>
                            <option value="6">6 Months</option>
                            <option value="12">1 Year (12 Months)</option>
                        </select>
                        <small style="color: var(--text-light); display: block; margin-top: 5px;">
                            Amount will be distributed across selected months
                        </small>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" name="add_payment" class="btn btn-primary btn-block">
                            <i class="fas fa-check"></i> Record Payment
                        </button>
                    </div>
                </form>
            </div>

            <!-- Volunteers Table -->
            <div class="card">
                <h3><i class="fas fa-list"></i> Volunteers</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Contact</th>
                                <th>Email</th>
                                <th>Monthly Due</th>
                                <th>Total Paid</th>
                                <th>Outstanding</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $volunteers = $conn->query("SELECT * FROM community_members ORDER BY name ASC");
                            if ($volunteers && $volunteers->num_rows > 0) {
                                while ($vol = $volunteers->fetch_assoc()) {
                                    // Calculate total paid and outstanding
                                    $paid = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM community_payments WHERE member_id = " . $vol['id'])->fetch_assoc()['total'];
                                    
                                    $joinDate = strtotime($vol['created_at']);
                                    $now = time();
                                    $months = (date("Y", $now) - date("Y", $joinDate)) * 12 + (date("n", $now) - date("n", $joinDate)) + 1;
                                    $expected = $months * $monthlyFee;
                                    $outstanding = max($expected - $paid, 0);
                                    
                                    echo "
                                    <tr>
                                        <td><strong>" . htmlspecialchars($vol['name']) . "</strong></td>
                                        <td>" . htmlspecialchars($vol['contact'] ?? '-') . "</td>
                                        <td>" . htmlspecialchars($vol['email'] ?? '-') . "</td>
                                        <td>Rs. <?= number_format($monthlyFee, 2) ?></td>
                                        <td>Rs. " . number_format($paid, 2) . "</td>
                                        <td><span class='badge " . ($outstanding > 0 ? 'badge-warning' : 'badge-success') . "'>Rs. " . number_format($outstanding, 2) . "</span></td>
                                        <td>
                                            <div class='action-btns'>
                                                <a href='?delete_member=" . $vol['id'] . "' class='action-btn delete-btn' onclick=\"return confirm('Delete volunteer?')\">
                                                    <i class='fas fa-trash'></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7' style='text-align: center; padding: 40px;'>No volunteers found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment History Table -->
            <div class="card">
                <h3><i class="fas fa-receipt"></i> Payment History</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Volunteer</th>
                                <th>Month/Year</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $payments = $conn->query("
                                SELECT cp.*, cm.name 
                                FROM community_payments cp
                                LEFT JOIN community_members cm ON cp.member_id = cm.id
                                ORDER BY cp.payment_date DESC
                                LIMIT 30
                            ");
                            if ($payments && $payments->num_rows > 0) {
                                while ($payment = $payments->fetch_assoc()) {
                                    $statusClass = strtolower($payment['status']) === 'paid' ? 'badge-success' : (strtolower($payment['status']) === 'partial' ? 'badge-warning' : 'badge-info');
                                    echo "
                                    <tr>
                                        <td>" . htmlspecialchars($payment['name'] ?? 'Unknown') . "</td>
                                        <td>" . htmlspecialchars($payment['month'] ?? '-') . "/" . htmlspecialchars($payment['year'] ?? '-') . "</td>
                                        <td><strong>Rs. " . number_format($payment['amount'], 2) . "</strong></td>
                                        <td><span class='badge {$statusClass}'>" . htmlspecialchars($payment['status']) . "</span></td>
                                        <td>" . date('d M Y', strtotime($payment['payment_date'] ?? $payment['created_at'])) . "</td>
                                        <td>
                                            <div class='action-btns'>
                                                <a href='?delete_payment=" . $payment['id'] . "' class='action-btn delete-btn' onclick=\"return confirm('Delete payment?')\">
                                                    <i class='fas fa-trash'></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6' style='text-align: center; padding: 40px;'>No payments found</td></tr>";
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
