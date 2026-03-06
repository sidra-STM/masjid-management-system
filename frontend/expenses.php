<?php
session_start();
include '../backend/config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit();
}

$where = [];

if (!empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $where[] = "description LIKE '%$search%'";
}

if (!empty($_GET['category'])) {
    $category = $conn->real_escape_string($_GET['category']);
    $where[] = "category = '$category'";
}

if (!empty($_GET['from_date'])) {
    $from = $_GET['from_date'];
    $where[] = "expense_date >= '$from'";
}

if (!empty($_GET['to_date'])) {
    $to = $_GET['to_date'];
    $where[] = "expense_date <= '$to'";
}

$sql = "SELECT * FROM expenses";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY expense_date DESC";

$expenses = $conn->query($sql);

$total_expenses = $conn->query("SELECT SUM(amount) as total FROM expenses")->fetch_assoc()['total'];
$total_categories = $conn->query("SELECT COUNT(DISTINCT category) as total FROM expenses")->fetch_assoc()['total'];
$avg_expense = $conn->query("SELECT AVG(amount) as total FROM expenses")->fetch_assoc()['total'];

// Get expense categories
$categories = $conn->query("SELECT DISTINCT category FROM expenses ORDER BY category");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses | Masjid Management System</title>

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
                    <h1>Expenses</h1>
                    <p>Manage Masjid operational expenses</p>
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
                <div class="summary-card expenses">
                    <div class="card-header">
                        <div class="card-title">Total Expenses</div>
                        <div class="card-icon"><i class="fas fa-money-bill-wave"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($total_expenses ?: 0, 2); ?></div>
                    <div class="card-change"><i class="fas fa-chart-line"></i> All Time</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Categories</div>
                        <div class="card-icon" style="background: rgba(52, 152, 219, 0.1); color: #3498DB;"><i class="fas fa-folder"></i></div>
                    </div>
                    <div class="card-amount"><?php echo $total_categories; ?></div>
                    <div class="card-change"><i class="fas fa-tag"></i> Unique</div>
                </div>
                <div class="summary-card">
                    <div class="card-header">
                        <div class="card-title">Average Expense</div>
                        <div class="card-icon" style="background: rgba(243, 156, 18, 0.1); color: #F39C12;"><i class="fas fa-calculator"></i></div>
                    </div>
                    <div class="card-amount">Rs. <?php echo number_format($avg_expense ?: 0, 2); ?></div>
                    <div class="card-change"><i class="fas fa-percent"></i> Avg</div>
                </div>
            </div>

            <!-- Add Expense Form -->
            <div class="card">
                <h3><i class="fas fa-plus-circle"></i> Record New Expense</h3>
                <?php if (!empty($_GET['error'])) { echo "<div class='alert alert-error'><i class='fas fa-exclamation'></i> " . htmlspecialchars($_GET['error']) . "</div>"; } ?>
                <?php if (!empty($_GET['success'])) { echo "<div class='alert alert-success'><i class='fas fa-check'></i> " . htmlspecialchars($_GET['success']) . "</div>"; } ?>
                <form class="form-grid" method="POST" action="../backend/expenses.php">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="Electricity Bill">Electricity Bill</option>
                            <option value="Water Bill">Water Bill</option>
                            <option value="Gas Bill">Gas Bill</option>
                            <option value="Imam Salary">Imam Salary</option>
                            <option value="Moazzin Salary">Moazzin Salary</option>
                            <option value="Maintenance & Repairs">Maintenance & Repairs</option>
                        
                            <option value="Generator / Fuel">Generator / Fuel</option>
                            <option value="Miscellaneous">Miscellaneous</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount (Rs.)</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="1" placeholder="Enter amount" required>
                    </div>

                    <div class="form-group">
                        <label for="expense_date">Date</label>
                        <input type="date" id="expense_date" name="expense_date" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" placeholder="Optional details..." rows="3"></textarea>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" name="add_expense" class="btn btn-primary btn-block">
                            <i class="fas fa-plus"></i> Record Expense
                        </button>
                    </div>
                </form>
            </div>

            <!-- Filter Section -->
            <div class="card" id="filterBox" style="display: none;">
                <h3><i class="fas fa-filter"></i> Filter Expenses</h3>
                <form class="form-grid" method="GET">
                    <div class="form-group">
                        <label for="search">Search Description</label>
                        <input type="text" id="search" name="search" placeholder="Search..." value="<?php echo $_GET['search'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="filter_category">Category</label>
                        <select id="filter_category" name="category">
                            <option value="">All Categories</option>
                            <?php 
                            $categories = $conn->query("SELECT DISTINCT category FROM expenses ORDER BY category");
                            while($cat = $categories->fetch_assoc()) {
                                $selected = ($_GET['category'] ?? '') === $cat['category'] ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($cat['category']) . "' $selected>" . htmlspecialchars($cat['category']) . "</option>";
                            }
                            ?>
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

            <!-- Expenses Table -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0;"><i class="fas fa-list"></i> Expense History</h3>
                    <button class="filter-toggle-btn" onclick="toggleFilters()">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if($expenses && $expenses->num_rows > 0) {
                                while ($row = $expenses->fetch_assoc()) {
                                    echo "
                                    <tr>
                                        <td>" . date('d M Y', strtotime($row['expense_date'])) . "</td>
                                        <td><span class='badge badge-primary'>" . htmlspecialchars($row['category']) . "</span></td>
                                        <td><strong>Rs. " . number_format($row['amount'], 2) . "</strong></td>
                                        <td>" . htmlspecialchars(substr($row['description'] ?? '', 0, 50)) . "</td>
                                        <td>
                                            <div class='action-btns'>
                                                <button type='button' class='action-btn edit-btn' onclick='openEditModal(" . $row['id'] . ")'>
                                                    <i class='fas fa-pen'></i>
                                                </button>
                                                <a href='../backend/expenses.php?delete_id=" . $row['id'] . "' class='action-btn delete-btn' onclick=\"return confirm('Delete this expense?')\">
                                                    <i class='fas fa-trash'></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; padding: 40px;'>No expenses found</td></tr>";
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
function toggleFilters() {
    const box = document.getElementById('filterBox');
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}

function openEditModal(expenseId) {
    // Fetch expense data
    fetch(`../backend/expenses.php?fetch_expense=${expenseId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const expense = data.expense;
                document.getElementById('editExpenseId').value = expense.id;
                document.getElementById('editCategory').value = expense.category;
                document.getElementById('editAmount').value = expense.amount;
                document.getElementById('editDate').value = expense.expense_date;
                document.getElementById('editDescription').value = expense.description || '';
                document.getElementById('editModal').classList.add('open');
            }
        })
        .catch(error => console.error('Error fetching expense:', error));
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('open');
}

function submitEditForm(e) {
    e.preventDefault();
    
    const formData = new FormData(document.getElementById('editExpenseForm'));
    
    fetch('../backend/expenses.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        // Page redirected successfully
        window.location.reload();
    })
    .catch(error => {
        console.error('Error updating expense:', error);
        alert('Error updating expense. Please try again.');
    });
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('editModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeEditModal();
            }
        });
    }
});
</script>

<!-- Edit Expense Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Edit Expense</h2>
            <button type="button" class="modal-close-btn" onclick="closeEditModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="editExpenseForm" onsubmit="submitEditForm(event)" class="form-grid">
            <input type="hidden" id="editExpenseId" name="id">
            <input type="hidden" name="update_expense" value="1">
            
            <div class="form-group">
                <label for="editCategory">Category</label>
                <select id="editCategory" name="category" required>
                    <option value="">Select Category</option>
                    <option value="Electricity Bill">Electricity Bill</option>
                    <option value="Water Bill">Water Bill</option>
                    <option value="Gas Bill">Gas Bill</option>
                    <option value="Imam Salary">Imam Salary</option>
                    <option value="Moazzin Salary">Moazzin Salary</option>
                    <option value="Maintenance & Repairs">Maintenance & Repairs</option>
                    <option value="Cleaning Supplies">Cleaning Supplies</option>
                    <option value="Internet / CCTV">Internet / CCTV</option>
                    <option value="Generator / Fuel">Generator / Fuel</option>
                    <option value="Miscellaneous">Miscellaneous</option>
                </select>
            </div>

            <div class="form-group">
                <label for="editAmount">Amount (Rs.)</label>
                <input type="number" id="editAmount" name="amount" step="0.01" min="1" required>
            </div>

            <div class="form-group">
                <label for="editDate">Date</label>
                <input type="date" id="editDate" name="expense_date" required>
            </div>

            <div class="form-group full-width">
                <label for="editDescription">Description</label>
                <textarea id="editDescription" name="description" placeholder="Optional details..." rows="3"></textarea>
            </div>
        </form>

        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
            <button type="submit" form="editExpenseForm" class="btn btn-primary">
                <i class="fas fa-save"></i> Update
            </button>
        </div>
    </div>
</div>

</body>
</html>
