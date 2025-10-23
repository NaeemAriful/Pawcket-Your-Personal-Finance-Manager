<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$success_msg = $error_msg = "";

$conn = getDbConnection();
$sql = "SELECT * FROM categories WHERE userId = ? ORDER BY name";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['delete']) && !empty($_POST['recurring_id'])) {
        $expenseId = (int)$_POST['recurring_id'];
        $conn = getDbConnection();
        
        $checkSql = "SELECT expenseId FROM expenses WHERE expenseId = ? AND userId = ? AND expenseType = 'recurring'";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ii", $expenseId, $userId);
        $checkStmt->execute();
        $checkStmt->store_result();
        if ($checkStmt->num_rows === 0) {
            $_SESSION['error_msg'] = "Recurring expense not found or you do not have permission to delete it.";
        }
        $checkStmt->close();
        
        $sql = "DELETE FROM expenses WHERE expenseId = ? AND userId = ? AND expenseType = 'recurring'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $expenseId, $userId);
        
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Recurring expense deleted successfully!";
            header("Location: list_recurring_expense.php");
            exit;
        } else {
            $error_msg = "Error deleting recurring expense.";
        }
        
        $stmt->close();
        $conn->close();
    } 
    elseif (isset($_POST['edit']) && !empty($_POST['recurring_id'])) {
        if (empty(trim($_POST["name"]))) {
            $name_err = "Please enter a name.";
        } else {
            $name = sanitizeInput($_POST["name"]);
        }
        
        if (empty(trim($_POST["amount"]))) {
            $amount_err = "Please enter an amount.";
        } elseif (!is_numeric($_POST["amount"]) || floatval($_POST["amount"]) <= 0) {
            $amount_err = "Please enter a valid positive amount.";
        } else {
            $amount = floatval($_POST["amount"]);
        }
        
        if (empty(trim($_POST["categoryId"]))) {
            $category_err = "Please select a category.";
        } else {
            $categoryId = (int)$_POST["categoryId"];
        }
        
        if (empty(trim($_POST["frequency"]))) {
            $frequency_err = "Please select a frequency.";
        } else {
            $frequency = sanitizeInput($_POST["frequency"]);
        }
        
        if (empty(trim($_POST["start_date"]))) {
            $start_date_err = "Please select a start date.";
        } else {
            $start_date = sanitizeInput($_POST["start_date"]);
        }
        
        $end_date = !empty($_POST["end_date"]) ? sanitizeInput($_POST["end_date"]) : NULL;
        
        if (empty($name_err) && empty($amount_err) && empty($category_err) && empty($frequency_err) && empty($start_date_err)) {
            $expenseId = (int)$_POST['recurring_id'];
            
            $conn = getDbConnection();
            
            $conn->begin_transaction();
            
            try {
                $sql = "UPDATE expenses SET amount = ?, categoryId = ?, description = ? 
                        WHERE expenseId = ? AND userId = ? AND expenseType = 'recurring'";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("disii", $amount, $categoryId, $name, $expenseId, $userId);
                $stmt->execute();
                
                $sql = "UPDATE recurringExpenses SET name = ?, frequency = ?, startDate = ?, endDate = ? 
                        WHERE expenseId = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssi", $name, $frequency, $start_date, $end_date, $expenseId);
                $stmt->execute();
                
                $conn->commit();
                
                $_SESSION['success_msg'] = "Recurring expense updated successfully!";
                
                header("Location: list_recurring_expense.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $error_msg = "Error updating recurring expense: " . $e->getMessage();
            }
            
            $stmt->close();
            $conn->close();
        }
    }
}

if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

$search = "";
$searchCategory = "";
$searchFrequency = "";

if (isset($_GET['search']) || isset($_GET['category']) || isset($_GET['frequency'])) {
    $search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : "";
    $searchCategory = isset($_GET['category']) && !empty($_GET['category']) ? (int)$_GET['category'] : "";
    $searchFrequency = isset($_GET['frequency']) && !empty($_GET['frequency']) ? sanitizeInput($_GET['frequency']) : "";
}

$whereClause = "e.userId = ? AND e.expenseType = 'recurring'";
$params = [$userId];
$types = "i";

if (!empty($search)) {
    $whereClause .= " AND (r.name LIKE ? OR c.name LIKE ?)"; 
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (!empty($searchCategory)) {
    $whereClause .= " AND e.categoryId = ?";
    $params[] = $searchCategory;
    $types .= "i";
}

if (!empty($searchFrequency)) {
    $whereClause .= " AND r.frequency = ?";
    $params[] = $searchFrequency;
    $types .= "s";
}

$conn = getDbConnection();
$sql = "SELECT e.expenseId, e.userId, e.categoryId, e.amount, 
               r.name, r.frequency, r.startDate, r.endDate,
               c.name as categoryName, c.color as categoryColor 
        FROM expenses e
        JOIN recurringExpenses r ON e.expenseId = r.expenseId
        JOIN categories c ON e.categoryId = c.categoryId 
        WHERE $whereClause
        ORDER BY r.name";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$recurring_expenses = [];
while ($row = $result->fetch_assoc()) {
    $recurring_expenses[] = $row;
}
$stmt->close();
$conn->close();
?>


<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recurring Expenses - Expense Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <?php 
        $pageTitle = "Your Recurring Expenses";
        $pageSubtitle = "Manage your recurring expense subscriptions";
        $showAddButton = true;
        $addButtonLink = "add_recurring_expense.php";
        $addButtonText = "Add New";
        include 'header.php'; 
        ?>
        <div class="card search-card mb-4">
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="get" class="search-form">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <div class="search-input-wrapper">
                                <label for="search" class="form-label"><i class="bi bi-search me-1"></i>Search</label>
                                <input type="text" name="search" id="search" class="form-control search-input" placeholder="Search name or category" value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="category" class="form-label"><i class="bi bi-tag me-1"></i>Category</label>
                            <select name="category" id="category" class="form-select search-select">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['categoryId']; ?>" <?php echo ($searchCategory == $cat['categoryId']) ? 'selected' : ''; ?> style="background-color: <?php echo $cat['color']; ?>20">
                                        <?php echo $cat['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="frequency" class="form-label"><i class="bi bi-arrow-repeat me-1"></i>Frequency</label>
                            <select name="frequency" id="frequency" class="form-select search-select">
                                <option value="">All Frequencies</option>
                                <option value="daily" <?php echo ($searchFrequency == "daily") ? 'selected' : ''; ?>>Daily</option>
                                <option value="weekly" <?php echo ($searchFrequency == "weekly") ? 'selected' : ''; ?>>Weekly</option>
                                <option value="monthly" <?php echo ($searchFrequency == "monthly") ? 'selected' : ''; ?>>Monthly</option>
                                <option value="yearly" <?php echo ($searchFrequency == "yearly") ? 'selected' : ''; ?>>Yearly</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100 search-btn"><i class="bi bi-search"></i></button>
                        </div>
                    </div>
                    <?php if (!empty($search) || !empty($searchCategory) || !empty($searchFrequency)): ?>
                        <div class="mt-2 d-flex justify-content-end">
                            <a href="list_recurring_expense.php" class="btn btn-sm btn-outline-secondary clear-search"><i class="bi bi-x-circle me-1"></i>Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <div class="card shadow">
            <div class="card-header">
                <h5 class="mb-0">Your Recurring Expenses</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recurring_expenses)): ?>
                    <p class="text-muted">No recurring expenses found. <a href="add_recurring_expense.php">Add your first recurring expense!</a></p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Amount</th>
                                    <th>Frequency</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recurring_expenses as $expense): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($expense['name']); ?></td>
                                        <td><span class="category-badge" style="background-color: <?php echo isset($expense['categoryColor']) ? $expense['categoryColor'] . '20' : 'rgba(98, 0, 238, 0.08)'; ?>; color: <?php echo isset($expense['categoryColor']) ? $expense['categoryColor'] : 'var(--primary)'; ?>"><?php echo htmlspecialchars($expense['categoryName']); ?></span></td>
                                        <td>$<?php echo number_format($expense['amount'], 2); ?></td>
                                        <td><?php echo ucfirst($expense['frequency']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($expense['startDate'])); ?></td>
                                        <td><?php echo $expense['endDate'] ? date('M d, Y', strtotime($expense['endDate'])) : 'Never'; ?></td>
                                        <td>
                                            <div class="d-flex justify-content-end">
                                                <button type="button" class="btn btn-sm btn-primary me-1 edit-recurring" 
                                                        data-id="<?php echo $expense['expenseId']; ?>" 
                                                        data-name="<?php echo htmlspecialchars($expense['name']); ?>"
                                                        data-amount="<?php echo $expense['amount']; ?>"
                                                        data-category="<?php echo $expense['categoryId']; ?>"
                                                        data-frequency="<?php echo $expense['frequency']; ?>"
                                                        data-start="<?php echo $expense['startDate']; ?>"
                                                        data-end="<?php echo $expense['endDate']; ?>">
                                                    Edit
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger delete-recurring" 
                                                        data-id="<?php echo $expense['expenseId']; ?>" 
                                                        data-name="<?php echo htmlspecialchars($expense['name']); ?>">
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="editRecurringModal" tabindex="-1" aria-labelledby="editRecurringModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecurringModalLabel">Edit Recurring Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="recurring_id" id="edit_recurring_id">
                        <input type="hidden" name="edit" value="1">
                        
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_amount" class="form-label">Amount ($)</label>
                            <input type="number" step="0.01" name="amount" id="edit_amount" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_category" class="form-label">Category</label>
                            <select name="categoryId" id="edit_category" class="form-select" required>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['categoryId']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_frequency" class="form-label">Frequency</label>
                            <select name="frequency" id="edit_frequency" class="form-select" required>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_start_date" class="form-label">Start Date</label>
                            <input type="date" name="start_date" id="edit_start_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_end_date" class="form-label">End Date (Optional)</label>
                            <input type="date" name="end_date" id="edit_end_date" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="deleteRecurringModal" tabindex="-1" aria-labelledby="deleteRecurringModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteRecurringModalLabel">Delete Recurring Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the recurring expense "<span id="delete_recurring_name"></span>"?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <input type="hidden" name="recurring_id" id="delete_recurring_id">
                        <input type="hidden" name="delete" value="1">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const editButtons = document.querySelectorAll('.edit-recurring');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const amount = this.getAttribute('data-amount');
                const category = this.getAttribute('data-category');
                const frequency = this.getAttribute('data-frequency');
                const startDate = this.getAttribute('data-start');
                const endDate = this.getAttribute('data-end');
                
                document.getElementById('edit_recurring_id').value = id;
                document.getElementById('edit_name').value = name;
                document.getElementById('edit_amount').value = amount;
                document.getElementById('edit_category').value = category;
                document.getElementById('edit_frequency').value = frequency;
                document.getElementById('edit_start_date').value = startDate;
                document.getElementById('edit_end_date').value = endDate || '';
                
                const editModal = new bootstrap.Modal(document.getElementById('editRecurringModal'));
                editModal.show();
            });
        });
        
        const deleteButtons = document.querySelectorAll('.delete-recurring');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                
                document.getElementById('delete_recurring_id').value = id;
                document.getElementById('delete_recurring_name').textContent = name;
                
                const deleteModal = new bootstrap.Modal(document.getElementById('deleteRecurringModal'));
                deleteModal.show();
            });
        });
    </script>
</body>
</html>

