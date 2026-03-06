<?php
// Get current page to set active state
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Modern Sidebar -->
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-mosque"></i> Masjid Admin
        </div>
        <div class="sidebar-subtitle">Management System</div>
    </div>

    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
        </li>
         <li>
            <a href="members.php" class="<?= $current_page === 'members.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Members</span>
            </a>
        </li>

        <li>
            <a href="donations.php" class="<?= $current_page === 'donations.php' ? 'active' : '' ?>">
                <i class="fas fa-hand-holding-heart"></i>
                <span>Donations</span>
            </a>
        </li>
        <li>
            <a href="payments.php" class="<?= $current_page === 'payments.php' ? 'active' : '' ?>">
                <i class="fas fa-hand-holding-dollar"></i>
                <span>Payments</span>
            </a>
        </li>


        <li>
            <a href="expenses.php" class="<?= $current_page === 'expenses.php' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Expenses</span>
            </a>
        </li>

       

        
        <li>
            <a href="reports.php" class="<?= $current_page === 'reports.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        </li>

        <li>
            <a href="settings.php" class="<?= $current_page === 'settings.php' ? 'active' : '' ?>">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <p>🤍 Made By S.T.M</p>
       
    </div>
</aside>
