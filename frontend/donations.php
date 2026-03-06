<?php
session_start();
include '../backend/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit();
}

// Determine active tab
$active_tab = isset($_GET['tab']) && in_array($_GET['tab'], ['donations', 'wood']) ? $_GET['tab'] : 'donations';

// ===== DONATIONS TAB DATA =====
$where = [];

if (!empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $where[] = "donor_name LIKE '%$search%'";
}

if (!empty($_GET['donation_type'])) {
    $type = $conn->real_escape_string($_GET['donation_type']);
    $where[] = "donation_type = '$type'";
}

if (!empty($_GET['payment_method'])) {
    $payment = $conn->real_escape_string($_GET['payment_method']);
    $where[] = "payment_method = '$payment'";
}

if (!empty($_GET['from_date'])) {
    $from = $_GET['from_date'];
    $where[] = "donation_date >= '$from'";
}

if (!empty($_GET['to_date'])) {
    $to = $_GET['to_date'];
    $where[] = "donation_date <= '$to'";
}

$sql = "SELECT * FROM donations";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY donation_date DESC";

$donations = $conn->query($sql);

$total_donations = $conn->query("SELECT SUM(amount) as total FROM donations")->fetch_assoc()['total'];
$total_donors = $conn->query("SELECT COUNT(DISTINCT donor_name) as total FROM donations")->fetch_assoc()['total'];
$total_cash = $conn->query("SELECT SUM(amount) as total FROM donations WHERE payment_method='Cash'")->fetch_assoc()['total'];
$total_online = $conn->query("SELECT SUM(amount) as total FROM donations WHERE payment_method='Online'")->fetch_assoc()['total'];

// ===== WOOD CONTRIBUTIONS TAB DATA =====
$wood_year = isset($_GET['wood_year']) ? intval($_GET['wood_year']) : date('Y');
$wood_volunteer = isset($_GET['wood_volunteer']) ? intval($_GET['wood_volunteer']) : 0;

// Get all volunteers for dropdown
$volunteers = $conn->query("SELECT id, name FROM community_members ORDER BY name ASC");
$volunteer_list = [];
if ($volunteers) {
    while ($v = $volunteers->fetch_assoc()) {
        $volunteer_list[] = $v;
    }
}

// Get wood contributions with dues
$wood_contributions = [];
$wood_by_volunteer_year = [];
$table_exists = false;

try {
    $wood_sql = "
        SELECT 
            wc.id,
            wc.volunteer_id,
            cm.name as volunteer_name,
            wc.amount,
            wc.year,
            wc.payment_date,
            wc.notes,
            wc.created_at
        FROM wood_contributions wc
        JOIN community_members cm ON wc.volunteer_id = cm.id
        WHERE 1=1
    ";

    if ($wood_volunteer > 0) {
        $wood_sql .= " AND wc.volunteer_id = $wood_volunteer";
    }

    $wood_sql .= " ORDER BY wc.year DESC, wc.payment_date DESC";

    $wood_result = $conn->query($wood_sql);
    
    if ($wood_result) {
        $table_exists = true;
        
        while ($row = $wood_result->fetch_assoc()) {
            $wood_contributions[] = $row;
            $key = $row['volunteer_id'] . '_' . $row['year'];
            if (!isset($wood_by_volunteer_year[$key])) {
                $wood_by_volunteer_year[$key] = [
                    'volunteer_id' => $row['volunteer_id'],
                    'volunteer_name' => $row['volunteer_name'],
                    'year' => $row['year'],
                    'total_paid' => 0,
                    'remaining_due' => 1000
                ];
            }
            $wood_by_volunteer_year[$key]['total_paid'] += $row['amount'];
            $wood_by_volunteer_year[$key]['remaining_due'] = max(1000 - $wood_by_volunteer_year[$key]['total_paid'], 0);
        }
    }
} catch (Exception $e) {
    $table_exists = false;
    $wood_contributions = [];
    $wood_by_volunteer_year = [];
}

// Calculate totals for wood contributions (only if table exists)
$wood_total_amount = 0;
$wood_total_volunteers = 0;
$wood_current_year = 0;
$wood_pending = 0;

if ($table_exists) {
    try {
        $result = $conn->query("SELECT SUM(amount) as total FROM wood_contributions");
        if ($result) {
            $wood_total_amount = $result->fetch_assoc()['total'] ?? 0;
        }
        
        $result = $conn->query("SELECT COUNT(DISTINCT volunteer_id) as total FROM wood_contributions");
        if ($result) {
            $wood_total_volunteers = $result->fetch_assoc()['total'] ?? 0;
        }
        
        $result = $conn->query("SELECT SUM(amount) as total FROM wood_contributions WHERE year = " . date('Y'));
        if ($result) {
            $wood_current_year = $result->fetch_assoc()['total'] ?? 0;
        }
        
        $result = $conn->query("SELECT COUNT(DISTINCT volunteer_id) as total FROM community_members WHERE id NOT IN (SELECT DISTINCT volunteer_id FROM wood_contributions WHERE year = " . date('Y') . ")");
        if ($result) {
            $wood_pending = $result->fetch_assoc()['total'] ?? 0;
        }
    } catch (Exception $e) {
        // Table exists check didn't catch it, set defaults
        $wood_total_amount = 0;
        $wood_total_volunteers = 0;
        $wood_current_year = 0;
        $wood_pending = 0;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donations | Masjid Management System</title>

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
                    <h1>Donations</h1>
                    <p>Manage Masjid donation records</p>
                </div>
                <div class="header-actions">
                    <a href="../backend/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <div class="content-scroll">
            <!-- Tab Navigation -->
            <div style="display: flex; gap: 0; border-bottom: 2px solid #e0e0e0; margin-bottom: 30px;">
                <a href="?tab=donations" 
                   style="padding: 16px 24px; border-bottom: 3px solid <?php echo $active_tab === 'donations' ? '#1B6E4F' : 'transparent'; ?>; color: <?php echo $active_tab === 'donations' ? '#1B6E4F' : '#666'; ?>; text-decoration: none; font-weight: <?php echo $active_tab === 'donations' ? '600' : '500'; ?>; transition: all 0.3s;">
                    <i class="fas fa-hand-holding-heart"></i> Donations
                </a>
                <a href="?tab=wood" 
                   style="padding: 16px 24px; border-bottom: 3px solid <?php echo $active_tab === 'wood' ? '#1B6E4F' : 'transparent'; ?>; color: <?php echo $active_tab === 'wood' ? '#1B6E4F' : '#666'; ?>; text-decoration: none; font-weight: <?php echo $active_tab === 'wood' ? '600' : '500'; ?>; transition: all 0.3s;">
                    <i class="fas fa-tree"></i> Wood Contribution
                </a>
            </div>

            <?php if ($active_tab === 'donations'): ?>

            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card donations">
                    <div class="card-header">
                        <div class="card-title">Total Donations</div>
                        <div class="card-icon"><i class="fas fa-hand-holding-heart"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($total_donations ?: 0, 2); ?></div>
                    <div class="card-change"><i class="fas fa-chart-line"></i> All Time</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Total Donors</div>
                        <div class="card-icon" style="background: rgba(52, 152, 219, 0.1); color: #3498DB;"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $total_donors; ?></div>
                    <div class="card-change"><i class="fas fa-people"></i> Contributors</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Cash Donations</div>
                        <div class="card-icon" style="background: rgba(39, 174, 96, 0.1); color: #27AE60;"><i class="fas fa-money-bill"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($total_cash ?: 0, 2); ?></div>
                    <div class="card-change"><i class="fas fa-coins"></i> Cash</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Online Donations</div>
                        <div class="card-icon" style="background: rgba(212, 175, 55, 0.1); color: var(--accent-gold);"><i class="fas fa-credit-card"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($total_online ?: 0, 2); ?></div>
                    <div class="card-change"><i class="fas fa-online"></i> Online</div>
                </div>
            </div>

            <!-- Add Donation Form -->
            <div class="card">
                <h3><i class="fas fa-hand-holding-heart"></i> Record New Donation</h3>
                <form class="form-grid" method="POST" action="../backend/donations.php">
                    <div class="form-group">
                        <label for="donor_name">Donor Name</label>
                        <input type="text" id="donor_name" name="donor_name" placeholder="Optional - Leave blank for anonymous">
                    </div>

                    <div class="form-group">
                        <label for="donation_type">Donation Type</label>
                        <select id="donation_type" name="donation_type" required>
                            <option value="">Select Type</option>
                            <option>Zakat</option>
                            <option>Sadaqah</option>
                            <option>General</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount (Rs.)</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="0.01" placeholder="Enter donation amount" required>
                    </div>

                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Select Method</option>
                            <option>Cash</option>
                            <option>Online</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="donation_date">Donation Date</label>
                        <input type="date" id="donation_date" name="donation_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" name="add_donation" class="btn btn-primary btn-block">
                            <i class="fas fa-plus-circle"></i> Record Donation
                        </button>
                    </div>
                </form>
            </div>

            <!-- Filter Section -->
            <div class="card" id="filterBox" style="display: none;">
                <h3><i class="fas fa-filter"></i> Filter Donations</h3>
                <form class="form-grid" method="GET">
                    <div class="form-group">
                        <label for="search">Search by Donor Name</label>
                        <input type="text" id="search" name="search" placeholder="Search..." value="<?php echo $_GET['search'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="filter_type">Donation Type</label>
                        <select id="filter_type" name="donation_type">
                            <option value="">All Types</option>
                            <option <?php if(($_GET['donation_type'] ?? '')=='Zakat') echo 'selected'; ?>>Zakat</option>
                            <option <?php if(($_GET['donation_type'] ?? '')=='Sadaqah') echo 'selected'; ?>>Sadaqah</option>
                            <option <?php if(($_GET['donation_type'] ?? '')=='General') echo 'selected'; ?>>General</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="filter_method">Payment Method</label>
                        <select id="filter_method" name="payment_method">
                            <option value="">All Methods</option>
                            <option <?php if(($_GET['payment_method'] ?? '')=='Cash') echo 'selected'; ?>>Cash</option>
                            <option <?php if(($_GET['payment_method'] ?? '')=='Online') echo 'selected'; ?>>Online</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="from_date">From Date</label>
                        <input type="date" id="from_date" name="from_date" value="<?php echo $_GET['from_date'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="to_date">To Date</label>
                        <input type="date" id="to_date" name="to_date" value="<?php echo $_GET['to_date'] ?? ''; ?>">
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- Donation History Table -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0;"><i class="fas fa-list"></i> Donation History</h3>
                    <button class="filter-toggle-btn" onclick="toggleFilters()">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Donor</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if($donations && $donations->num_rows > 0) {
                                while ($row = $donations->fetch_assoc()) {
                                    echo "
                                    <tr>
                                        <td>" . date('d M Y', strtotime($row['donation_date'])) . "</td>
                                        <td>" . htmlspecialchars($row['donor_name'] ?: 'Anonymous') . "</td>
                                        <td><span class='badge badge-info'>" . $row['donation_type'] . "</span></td>
                                        <td><strong>Rs. " . number_format($row['amount'], 2) . "</strong>lass='badge badge-primary'>" . $row['payment_method'] . "</span></td>
                                        <td>
                                            <div class='action-btns'>
                                                <button class='action-btn edit-btn' onclick='openEditModal(" . json_encode(json_decode(json_encode($row), true)) . ")'>
                                                    <i class='fas fa-pen'></i>
                                                </button>
                                                <a href='../backend/donations.php?delete_id=" . $row['id'] . "' class='action-btn delete-btn' onclick=\"return confirm('Delete this donation?')\">
                                                    <i class='fas fa-trash'></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7' style='text-align: center; padding: 40px;'>No donations found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php endif; ?>

            <?php if ($active_tab === 'wood'): ?>
            
            <?php if (!$table_exists): ?>
                <!-- Setup Required Alert -->
                <div style="background: #FFF3CD; border: 1px solid #FFEAA7; border-radius: 4px; padding: 20px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 24px; color: #FF9800;"></i>
                    <div>
                        <h4 style="margin: 0 0 8px 0; color: #F57C00;">⚙️ Setup Required</h4>
                        <p style="margin: 0; color: #666;">The Wood Contribution feature needs to be set up. Click the button below to create the database table.</p>
                    </div>
                    <a href="../backend/setup-wood-table.php" style="padding: 10px 20px; background: #FF9800; color: white; text-decoration: none; border-radius: 4px; white-space: nowrap; margin-left: auto; display: inline-block; font-weight: 600;">
                        <i class="fas fa-cogs"></i> Setup Now
                    </a>
                </div>
            <?php else: ?>
            
            <!-- Wood Contributions Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Total Wood Collected</div>
                        <div class="card-icon"><i class="fas fa-tree"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($wood_total_amount, 2); ?></div>
                    <div class="card-change"><i class="fas fa-chart-line"></i> All Time</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Contributors</div>
                        <div class="card-icon" style="background: rgba(52, 152, 219, 0.1); color: #3498DB;"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $wood_total_volunteers; ?></div>
                    <div class="card-change"><i class="fas fa-user-check"></i> Paid</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Current Year Collection</div>
                        <div class="card-icon" style="background: rgba(39, 174, 96, 0.1); color: #27AE60;"><i class="fas fa-money-bill"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($wood_current_year, 2); ?></div>
                    <div class="card-change"><i class="fas fa-calendar"></i> <?php echo date('Y'); ?></div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Pending Contributors</div>
                        <div class="card-icon" style="background: rgba(231, 76, 60, 0.1); color: #E74C3C;"><i class="fas fa-exclamation-triangle"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $wood_pending; ?></div>
                    <div class="card-change"><i class="fas fa-clock"></i> Outstanding</div>
                </div>
            </div>

            <!-- Add Wood Contribution Form -->
            <div class="card">
                <h3><i class="fas fa-tree"></i> Record Wood Contribution</h3>
                <form class="form-grid" method="POST" action="../backend/wood-contributions.php">
                    <div class="form-group">
                        <label for="volunteer_id">Volunteer Name <span style="color: #E74C3C;">*</span></label>
                        <select id="volunteer_id" name="volunteer_id" required>
                            <option value="">Select Volunteer</option>
                            <?php foreach ($volunteer_list as $vol): ?>
                                <option value="<?php echo $vol['id']; ?>"><?php echo htmlspecialchars($vol['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount (Rs.) <span style="color: #E74C3C;">*</span></label>
                        <input type="number" id="amount" name="amount" step="0.01" min="1000" max="9999999" placeholder="Minimum 1000 PKR required" required>
                        <small style="color: var(--text-light); margin-top: 4px; display: block;">Minimum yearly requirement: 1000 PKR</small>
                    </div>

                    <div class="form-group">
                        <label for="year">Year <span style="color: #E74C3C;">*</span></label>
                        <select id="year" name="year" required>
                            <option value="">Select Year</option>
                            <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $y == date('Y') ? 'selected' : ''; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="payment_date">Payment Date <span style="color: #E74C3C;">*</span></label>
                        <input type="date" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="notes">Notes (Optional)</label>
                        <textarea id="notes" name="notes" placeholder="Add any notes about this payment..." style="min-height: 80px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; resize: vertical;"></textarea>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" name="add_wood_contribution" class="btn btn-primary btn-block">
                            <i class="fas fa-plus-circle"></i> Record Contribution
                        </button>
                    </div>
                </form>
            </div>

            <!-- Wood Contributions History Table -->
            <div class="card">
                <h3><i class="fas fa-list"></i> Wood Contribution History</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Volunteer</th>
                                <th>Year</th>
                                <th>Payment Date</th>
                                <th>Amount</th>
                                <th>Total Paid</th>
                                <th>Remaining Due</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if (!empty($wood_by_volunteer_year)) {
                                foreach ($wood_by_volunteer_year as $entry):
                                    $status_color = $entry['remaining_due'] > 0 ? '#E74C3C' : '#27AE60';
                                    $status_icon = $entry['remaining_due'] > 0 ? 'fa-exclamation-circle' : 'fa-check-circle';
                                    echo "
                                    <tr>
                                        <td><strong>" . htmlspecialchars($entry['volunteer_name']) . "</strong></td>
                                        <td>" . $entry['year'] . "</td>
                                        <td>" . date('d M Y', strtotime($wood_contributions[0]['payment_date'] ?? date('Y-m-d'))) . "</td>
                                        <td><strong>Rs. " . number_format($entry['total_paid'], 2) . "</strong></td>
                                        <td>Rs. " . number_format($entry['total_paid'], 2) . "</td>
                                        <td style='color: $status_color;'><i class='fas $status_icon'></i> Rs. " . number_format($entry['remaining_due'], 2) . "</td>
                                        <td>
                                            <div class='action-btns'>
                                                <a href='../backend/wood-contributions.php?delete_id=" . $entry['volunteer_id'] . "' class='action-btn delete-btn' onclick=\"return confirm('Delete this contribution?')\">
                                                    <i class='fas fa-trash'></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                endforeach;
                            } else {
                                echo "<tr><td colspan='7' style='text-align: center; padding: 40px;'>No wood contributions recorded</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Error and Success Messages -->
<?php if (!empty($_GET['error'])) { ?>
    <script>
        window.addEventListener('load', function() {
            alert("Error: <?php echo htmlspecialchars(urldecode($_GET['error'])); ?>");
        });
    </script>
<?php } ?>
<?php if (!empty($_GET['success'])) { ?>
    <script>
        window.addEventListener('load', function() {
            alert("<?php echo htmlspecialchars(urldecode($_GET['success'])); ?>");
        });
    </script>
<?php } ?>

<!-- Edit Donation Modal -->
<div class="modal" id="editDonationModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-pen-to-square"></i> Edit Donation</h3>
            <button type="button" class="modal-close-btn" onclick="closeEditModal()">×</button>
        </div>

        <div class="modal-body">
            <form id="editDonationForm" class="form-grid" method="POST" action="../backend/donations.php">
                <input type="hidden" name="donation_id" id="editDonationId">

                <div class="form-group full-width">
                    <label for="editDonorName">Donor Name</label>
                    <input type="text" id="editDonorName" name="donor_name" placeholder="Optional">
                </div>

                <div class="form-group">
                    <label for="editDonationType">Type</label>
                    <select id="editDonationType" name="donation_type" required>
                        <option value="">Select</option>
                        <option>Zakat</option>
                        <option>Sadaqah</option>
                        <option>General</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="editAmount">Amount</label>
                    <input type="number" id="editAmount" name="amount" step="0.01" min="0.01" required>
                </div>

                <div class="form-group">
                    <label for="editPaymentMethod">Payment Method</label>
                    <select id="editPaymentMethod" name="payment_method" required>
                        <option value="">Select</option>
                        <option>Cash</option>
                        <option>Online</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="editDonationDate">Date</label>
                    <input type="date" id="editDonationDate" name="donation_date" required>
                </div>
            </form>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
            <button type="submit" form="editDonationForm" name="update_donation" class="btn btn-primary">
                <i class="fas fa-save"></i> Update
            </button>
        </div>
    </div>
</div>

<script>
function toggleFilters() {
    const box = document.getElementById('filterBox');
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}

const modal = document.getElementById('editDonationModal');

function openEditModal(donation) {
    document.getElementById('editDonationId').value = donation.id;
    document.getElementById('editDonorName').value = donation.donor_name || '';
    document.getElementById('editDonationType').value = donation.donation_type;
    document.getElementById('editAmount').value = donation.amount;
    document.getElementById('editPaymentMethod').value = donation.payment_method;
    document.getElementById('editDonationDate').value = donation.donation_date;
    modal.classList.add('open');
}

function closeEditModal() {
    modal.classList.remove('open'

window.onclick = function(event) {
    if (event.target === modal) {
        closeEditModal();
    }
}
</script>

</body>
</html>
