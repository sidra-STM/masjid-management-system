<?php
// Redirect to new Payments module
header("Location: payments.php");
exit();
?>
            <div class="header-top">
                <div class="header-title">
                    <h1>Community Volunteers</h1>
                    <p>Manage volunteer payments and records</p>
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
                        <div class="card-title">Total Members</div>
                        <div class="card-icon"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $totalMembers; ?></div>
                    <div class="card-change"><i class="fas fa-people"></i> Community</div>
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
                        <div class="card-title">Total Paid Overall</div>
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

            <!-- Add Member Form -->
            <div class="card">
                <h3><i class="fas fa-user-plus"></i> Add Community Member</h3>
                <form class="form-grid" method="POST" action="../backend/community.php">
                    <div class="form-group">
                        <label for="name">Member Name</label>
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
                            <i class="fas fa-plus"></i> Add Member
                        </button>
                    </div>
                </form>
            </div>

            <!-- Members Table -->
            <div class="card">
                <h3><i class="fas fa-list"></i> Community Members</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Contact</th>
                                <th>Email</th>
                                <th>Monthly Due</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $members = $conn->query("SELECT * FROM community_members ORDER BY name ASC");
                            if ($members && $members->num_rows > 0) {
                                while ($member = $members->fetch_assoc()) {
                                    echo "
                                    <tr>
                                        <td><strong>" . htmlspecialchars($member['name']) . "</strong></td>
                                        <td>" . htmlspecialchars($member['contact'] ?? '-') . "</td>
                                        <td>" . htmlspecialchars($member['email'] ?? '-') . "</td>
                                        <td>Rs. " . htmlspecialchars($member['monthly_fee'] ?? $monthlyFee) . "</td>
                                        <td>
                                            <div class='action-btns'>
                                                <button class='action-btn view-btn' onclick=\"showMemberDetails(" . $member['id'] . ")\">
                                                    <i class='fas fa-eye'></i>
                                                </button>
                                                <a href='?delete_id=" . $member['id'] . "' class='action-btn delete-btn' onclick=\"return confirm('Delete member?')\">
                                                    <i class='fas fa-trash'></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; padding: 40px;'>No members found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payments Section -->
            <div class="card">
                <h3><i class="fas fa-receipt"></i> Payments</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Month</th>
                                <th>Amount</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $payments = $conn->query("
                                SELECT cp.*, cm.name 
                                FROM community_payments cp
                                LEFT JOIN community_members cm ON cp.member_id = cm.id
                                ORDER BY cp.created_at DESC
                                LIMIT 20
                            ");
                            if ($payments && $payments->num_rows > 0) {
                                while ($payment = $payments->fetch_assoc()) {
                                    $statusClass = strtolower($payment['status']) === 'paid' ? 'badge-success' : 'badge-warning';
                                    echo "
                                    <tr>
                                        <td>" . htmlspecialchars($payment['name'] ?? 'Unknown') . "</td>
                                        <td>" . htmlspecialchars($payment['month'] ?? '-') . "/" . htmlspecialchars($payment['year'] ?? '-') . "</td>
                                        <td><strong>Rs. " . number_format($payment['amount'], 2) . "</strong></td>
                                        <td><span class='badge badge-info'>" . htmlspecialchars($payment['payment_type']) . "</span></td>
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
                                echo "<tr><td colspan='7' style='text-align: center; padding: 40px;'>No payments found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showMemberDetails(memberId) {
    // This can be expanded to show a modal with member details
    alert('Details for member ' + memberId);
}
</script>

</body>
</html>
