<?php
session_start();
include '../backend/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit();
}

$id = intval($_GET['id'] ?? 0);
$expense = null;

if ($id > 0) {
    $result = $conn->query("SELECT * FROM expenses WHERE id = $id");
    if ($result && $result->num_rows > 0) {
        $expense = $result->fetch_assoc();
    }
}

if (!$expense) {
    header("Location: expenses.php?error=" . urlencode("Expense not found"));
    exit();
}

$categories = [
    'Electricity Bill', 'Water Bill', 'Gas Bill', 'Imam Salary',
    'Moazzin Salary', 'Maintenance & Repairs', 'Cleaning Supplies',
    'Internet / CCTV', 'Generator / Fuel', 'Miscellaneous'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense | Masjid Management System</title>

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
                    <h1>Edit Expense</h1>
                    <p>Update expense record</p>
                </div>
                <div class="header-actions">
                    <a href="../backend/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <div class="content-scroll">
            <div style="max-width: 600px; margin: 0 auto;">
                <div class="card">
                    <h3><i class="fas fa-edit"></i> Edit Expense</h3>
                    
                    <form method="POST" action="../backend/expenses.php" class="form-grid" style="grid-template-columns: 1fr;">
                        <input type="hidden" name="id" value="<?= $expense['id'] ?>">

                        <div class="form-group">
                            <label for="category">Category</label>
                            <select id="category" name="category" required>
                                <option value="">Select Category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= $expense['category'] === $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="amount">Amount (Rs.)</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="1" value="<?= htmlspecialchars($expense['amount']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="expense_date">Date</label>
                            <input type="date" id="expense_date" name="expense_date" value="<?= htmlspecialchars($expense['expense_date']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="notes">Description</label>
                            <textarea id="notes" name="notes" rows="3" placeholder="Optional details..."><?= htmlspecialchars($expense['description'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group full-width" style="display: flex; gap: 12px;">
                            <button type="submit" name="update_expense" class="btn btn-primary" style="flex: 1;">
                                <i class="fas fa-save"></i> Update Expense
                            </button>
                            <a href="expenses.php" class="btn btn-secondary" style="flex: 1; text-align: center;">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
