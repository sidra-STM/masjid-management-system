<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit();
}

include '../backend/config.php';

// Fetch current settings
$settings = $conn->query("SELECT * FROM settings WHERE id = 1")->fetch_assoc();

// Fetch current admin info
$admin = $conn->query("SELECT name FROM admins WHERE id = " . $_SESSION['admin_id'])->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Settings | Masjid Management System</title>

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
                    <h1>Settings</h1>
                    <p>Configure system settings and Masjid information</p>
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
            if (!empty($_GET['success'])) {
                echo "<div class='alert alert-success' style='display: flex; align-items: center; gap: 12px; padding: 16px; background: rgba(39, 174, 96, 0.1); border-left: 4px solid #27AE60; border-radius: 4px; margin-bottom: 20px;'>";
                echo "<i class='fas fa-check-circle' style='color: #27AE60; font-size: 18px;'></i>";
                echo "<span>" . htmlspecialchars(urldecode($_GET['success'])) . "</span>";
                echo "</div>";
            }
            if (!empty($_GET['error'])) {
                echo "<div class='alert alert-error' style='display: flex; align-items: center; gap: 12px; padding: 16px; background: rgba(231, 76, 60, 0.1); border-left: 4px solid #E74C3C; border-radius: 4px; margin-bottom: 20px;'>";
                echo "<i class='fas fa-exclamation-circle' style='color: #E74C3C; font-size: 18px;'></i>";
                echo "<span>" . htmlspecialchars(urldecode($_GET['error'])) . "</span>";
                echo "</div>";
            }
            ?>

            <div style="display: grid; grid-template-columns: 1fr; gap: 24px;">
                <!-- Financial Settings -->
                <div class="card">
                    <h3><i class="fas fa-coins"></i> Financial Settings</h3>
                    <form method="POST" action="../backend/settings.php" class="form-grid" style="grid-template-columns: 1fr;">
                        <div class="form-group">
                            <label for="monthly_fee">Monthly Volunteer Fee (Rs.)</label>
                            <input type="number" id="monthly_fee" name="monthly_fee" step="0.01" value="<?= htmlspecialchars($settings['monthly_fee'] ?? 0) ?>" required>
                            <small style="color: var(--text-light); margin-top: 4px; display: block;">Community member monthly contribution</small>
                        </div>

                        <div class="form-group">
                            <label for="yearly_wood_min">Yearly Wood Consumption Min (Rs.)</label>
                            <input type="number" id="yearly_wood_min" name="yearly_wood_min" step="0.01" value="<?= htmlspecialchars($settings['yearly_wood_min'] ?? 0) ?>" required>
                            <small style="color: var(--text-light); margin-top: 4px; display: block;">Minimum yearly wood consumption threshold in rupees</small>
                        </div>

                        <button type="submit" name="update_financial" class="btn btn-primary btn-block">
                            <i class="fas fa-save"></i> Save Financial Settings
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card">
                <h3><i class="fas fa-lock"></i> Change Password</h3>
                <form method="POST" action="../backend/settings.php" class="form-grid" style="grid-template-columns: 1fr;">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" placeholder="Enter your current password" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password (minimum 6 characters)" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                    </div>

                    <button type="submit" name="change_password" class="btn btn-primary btn-block">
                        <i class="fas fa-check"></i> Update Password
                    </button>
                </form>
            </div>

            <!-- Change Username -->
            <div class="card">
                <h3><i class="fas fa-user"></i> Change Username</h3>
                <form method="POST" action="../backend/settings.php" class="form-grid" style="grid-template-columns: 1fr;">
                    <div class="form-group">
                        <label>Current Username</label>
                        <input type="text" value="<?= htmlspecialchars($admin['name'] ?? 'Admin') ?>" disabled style="background: #f0f0f0; cursor: not-allowed;">
                    </div>

                    <div class="form-group">
                        <label for="new_username">New Username</label>
                        <input type="text" id="new_username" name="new_username" placeholder="Enter new username" required>
                        <small style="color: var(--text-light); margin-top: 4px; display: block;">Your display name in the system</small>
                    </div>

                    <button type="submit" name="change_username" class="btn btn-primary btn-block">
                        <i class="fas fa-check"></i> Update Username
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>

<script>
// Force refresh on page load to clear cache
window.addEventListener('load', function() {
    // Clear form caches
    localStorage.clear();
    sessionStorage.clear();
});

// Refresh page after successful form submission
document.addEventListener('DOMContentLoaded', function() {
    // If success message is displayed, reload page after 1 second
    if (window.location.search.includes('success=')) {
        setTimeout(function() {
            window.location.href = window.location.pathname;
        }, 1000);
    }
});
</script>
