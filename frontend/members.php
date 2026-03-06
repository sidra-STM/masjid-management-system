<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit();
}

include '../backend/config.php';

$members = $conn->query("SELECT * FROM members ORDER BY name ASC");
$total_members = $members ? $members->num_rows : 0;
$active_members = $conn->query("SELECT COUNT(*) as total FROM members WHERE status='Active'")->fetch_assoc()['total'];
$volunteers = $conn->query("SELECT COUNT(*) as total FROM members WHERE role='Volunteer'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members | Masjid Management System</title>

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
                    <h1>Members</h1>
                    <p>Manage Masjid members and staff</p>
                </div>
                <div class="header-actions">
                    <a href="../backend/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <div class="content-scroll">
            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Total Members</div>
                        <div class="card-icon" style="background: rgba(27, 110, 79, 0.1); color: var(--primary-color);"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $total_members; ?></div>
                    <div class="card-change"><i class="fas fa-people"></i> All</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Active Members</div>
                        <div class="card-icon" style="background: rgba(39, 174, 96, 0.1); color: #27AE60;"><i class="fas fa-check-circle"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $active_members; ?></div>
                    <div class="card-change"><i class="fas fa-chart-pie"></i> Status</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Volunteers</div>
                        <div class="card-icon" style="background: rgba(212, 175, 55, 0.1); color: var(--accent-gold);"><i class="fas fa-handshake"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $volunteers; ?></div>
                    <div class="card-change"><i class="fas fa-service"></i> Role</div>
                </div>
            </div>

            <!-- Add Member Form -->
            <div class="card">
                <h3><i class="fas fa-user-plus"></i> Add New Member</h3>
                <form class="form-grid" method="POST" action="../backend/members.php">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" placeholder="Member name" required>
                    </div>

                    <div class="form-group">
                        <label for="contact">Contact Number</label>
                        <input type="text" id="contact" name="contact" placeholder="Phone number">
                    </div>

                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="">Select Role</option>
                            <option value="Admin">Admin</option>
                            <option value="Imam">Imam</option>
                            <option value="Committee Member">Committee Member</option>
                            <option value="Volunteer">Volunteer</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-plus"></i> Add Member
                        </button>
                    </div>
                </form>
            </div>

            <!-- Members Table -->
            <div class="card">
                <h3><i class="fas fa-list"></i> Members List</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Contact</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $members = $conn->query("SELECT * FROM members ORDER BY name ASC");
                            if($members && $members->num_rows > 0) {
                                while($member = $members->fetch_assoc()){
                                    $status = $member['status'] ?? 'Active';
                                    $statusClass = strtolower($status) === 'active' ? 'badge-success' : 'badge-warning';
                                    echo "
                                    <tr>
                                        <td><strong>" . htmlspecialchars($member['name']) . "</strong></td>
                                        <td>" . htmlspecialchars($member['contact_number'] ?? '-') . "</td>
                                        <td><span class='badge badge-primary'>" . htmlspecialchars($member['role']) . "</span></td>
                                        <td><span class='badge {$statusClass}'>{$status}</span></td>
                                        <td>
                                            <div class='action-btns'>
                                                <button class='action-btn edit-btn' onclick=\"openEditModal('" . htmlspecialchars(json_encode($member)) . "')\">
                                                    <i class='fas fa-pen'></i>
                                                </button>
                                                <a href='../backend/members.php?delete_id=" . $member['id'] . "' class='action-btn delete-btn' onclick=\"return confirm('Delete member?')\">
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
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal" id="editMemberModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-user-edit"></i> Edit Member</h3>
            <button type="button" class="modal-close-btn" onclick="closeMemberModal()">×</button>
        </div>

        <div class="modal-body">
            <form id="editMemberForm" class="form-grid" method="POST" action="../backend/members.php">
                <input type="hidden" name="id" id="editMemberId">

                <div class="form-group full-width">
                    <label for="editMemberName">Full Name</label>
                    <input type="text" id="editMemberName" name="name" required>
                </div>

                <div class="form-group full-width">
                    <label for="editMemberContact">Contact</label>
                    <input type="text" id="editMemberContact" name="contact">
                </div>

                <div class="form-group full-width">
                    <label for="editMemberRole">Role</label>
                    <select id="editMemberRole" name="role" required>
                        <option value="Admin">Admin</option>
                        <option value="Imam">Imam</option>
                        <option value="Committee Member">Committee Member</option>
                        <option value="Volunteer">Volunteer</option>
                    </select>
                </div>
            </form>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeMemberModal()">Cancel</button>
            <button type="submit" form="editMemberForm" name="update_member" class="btn btn-primary">
                <i class="fas fa-save"></i> Update
            </button>
        </div>
    </div>
</div>

<script>
const memberModal = document.getElementById('editMemberModal');

function openEditModal(memberJson) {
    const member = JSON.parse(memberJson);
    document.getElementById('editMemberId').value = member.id;
    document.getElementById('editMemberName').value = member.name;
    document.getElementById('editMemberContact').value = member.contact_number || '';
    document.getElementById('editMemberRole').value = member.role;
    memberModal.classList.add('open');
}

function closeMemberModal() {
    memberModal.classList.remove('open');
}

window.onclick = function(event) {
    if (event.target === memberModal) {
        closeMemberModal();
    }
}
</script>

</body>
</html>
