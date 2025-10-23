<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$expenseId = 0;
$amount = $categoryId = $description = $date = "";
$amount_err = $category_err = $date_err = "";
$editMode = false;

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

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $expenseId = (int)$_GET['id'];
    
    $sql = "SELECT expenseId FROM expenses WHERE expenseId = ? AND userId = ? AND expenseType = 'regular'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $expenseId, $userId);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows == 0) {
        $_SESSION['error_msg'] = "You don't have permission to delete this expense.";
    } else {
        $stmt->close();
        
        $sql = "DELETE FROM expenses WHERE expenseId = ? AND userId = ? AND expenseType = 'regular'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $expenseId, $userId);
        
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Expense deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Error deleting expense. Please try again.";
        }
    }
    
    if (isset($stmt) && $stmt) {
        $stmt->close();
    }
    $conn->close();
    header("Location: list_expenses.php");
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $editMode = true;
    $expenseId = (int)$_GET['id'];
    
    $sql = "SELECT e.*, r.expenseDate, c.name as categoryName 
            FROM expenses e 
            JOIN regularExpenses r ON e.expenseId = r.expenseId
            JOIN categories c ON e.categoryId = c.categoryId 
            WHERE e.expenseId = ? AND e.userId = ? AND e.expenseType = 'regular'";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $expenseId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $expense = $result->fetch_assoc();
        $amount = $expense['amount'];
        $categoryId = $expense['categoryId'];
        $description = $expense['description'];
        $date = $expense['expenseDate'];
    } else {
        $_SESSION['error_msg'] = "You don't have permission to edit this expense.";
        $stmt->close();
        $conn->close();
        header("Location: list_expenses.php");
        exit;
    }
    
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_expense'])) {
    $expenseId = (int)$_POST['expense_id'];
    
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
    
    if (empty(trim($_POST["date"]))) {
        $date_err = "Please select a date.";
    } else {
        $date = sanitizeInput($_POST["date"]);
    }
    
    $description = sanitizeInput($_POST["description"]);
    
    if (empty($amount_err) && empty($category_err) && empty($date_err)) {
        $conn->begin_transaction();
        try {
            $sql = "UPDATE expenses SET amount = ?, categoryId = ?, description = ? 
                    WHERE expenseId = ? AND userId = ? AND expenseType = 'regular'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("disii", $amount, $categoryId, $description, $expenseId, $userId);
            $stmt->execute();
            
            $sql = "UPDATE regularExpenses SET expenseDate = ? WHERE expenseId = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $date, $expenseId);
            $stmt->execute();
            
            $conn->commit();
            $_SESSION['success_msg'] = "Expense updated successfully!";
            header("Location: list_expenses.php");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_msg'] = "Oops! Something went wrong. Please try again later.";
        }
    } else {
        $editMode = true;
    }
}

$search = "";
$searchCategory = "";
$dateFrom = "";
$dateTo = "";
$searchAmount = "";

if (isset($_GET['search']) || isset($_GET['category']) || isset($_GET['date_from']) || isset($_GET['date_to']) || isset($_GET['amount'])) {
    $search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : "";
    $searchCategory = isset($_GET['category']) && !empty($_GET['category']) ? (int)$_GET['category'] : "";
    $dateFrom = isset($_GET['date_from']) && !empty($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : "";
    $dateTo = isset($_GET['date_to']) && !empty($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : "";
    $searchAmount = isset($_GET['amount']) && !empty($_GET['amount']) ? floatval($_GET['amount']) : "";
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$whereClause = "e.userId = ? AND e.expenseType = 'regular'";
$params = [$userId];
$types = "i";

if (!empty($search)) {
    $whereClause .= " AND (e.description LIKE ? OR c.name LIKE ?)"; 
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (!empty($searchCategory)) {
    $whereClause .= " AND e.categoryId = ?";
    $params[] = $searchCategory;
    $types .= "i";
}

if (!empty($dateFrom)) {
    $whereClause .= " AND r.expenseDate >= ?";
    $params[] = $dateFrom;
    $types .= "s";
}

if (!empty($dateTo)) {
    $whereClause .= " AND r.expenseDate <= ?";
    $params[] = $dateTo;
    $types .= "s";
}

if (!empty($searchAmount)) {
    $whereClause .= " AND e.amount = ?";
    $params[] = $searchAmount;
    $types .= "d";
}

$sql = "SELECT COUNT(*) as total FROM expenses e 
        JOIN regularExpenses r ON e.expenseId = r.expenseId 
        JOIN categories c ON e.categoryId = c.categoryId 
        WHERE $whereClause";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$totalExpenses = $row['total'];

$totalPages = ceil($totalExpenses / $perPage);

$expenses = [];
$sql = "SELECT e.*, r.expenseDate, c.name as category, c.color as categoryColor 
        FROM expenses e 
        JOIN regularExpenses r ON e.expenseId = r.expenseId 
        JOIN categories c ON e.categoryId = c.categoryId 
        WHERE $whereClause
        ORDER BY r.expenseDate DESC 
        LIMIT ? OFFSET ?";

$params[] = $perPage;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $expenses[] = $row;
}

$stmt->close();
$conn->close();
?>


<?php include 'navbar.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Expenses</title>
</head>
<body>


    <div class="container mt-4">

        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                    echo $_SESSION['success_msg']; 
                    unset($_SESSION['success_msg']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                    echo $_SESSION['error_msg']; 
                    unset($_SESSION['error_msg']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($editMode): ?>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Expense</h4>
                        </div>
                        <div class="card-body">
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                                <input type="hidden" name="expense_id" value="<?php echo $expenseId; ?>">
                                <div class="mb-4">
                                    <label for="amount" class="form-label"><i class="bi bi-currency-dollar me-1"></i>Amount</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-cash"></i></span>
                                        <input type="number" step="0.01" name="amount" id="amount" class="form-control <?php echo (!empty($amount_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $amount; ?>" placeholder="0.00">
                                        <span class="invalid-feedback"><?php echo $amount_err; ?></span>
                                    </div>
                                    <small class="text-muted">Enter the expense amount</small>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="categoryId" class="form-label"><i class="bi bi-tag me-1"></i>Category</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-list-ul"></i></span>
                                        <select name="categoryId" id="categoryId" class="form-select <?php echo (!empty($category_err)) ? 'is-invalid' : ''; ?>">
                                            <option value="">Select a category</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['categoryId']; ?>" <?php echo ($categoryId == $cat['categoryId']) ? 'selected' : ''; ?> style="background-color: <?php echo $cat['color']; ?>20">
                                                    <?php echo $cat['name']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="invalid-feedback"><?php echo $category_err; ?></span>
                                    </div>
                                    <small class="text-muted">Choose the expense category</small>
                                </div>

                                <div class="mb-4">
                                    <label for="description" class="form-label"><i class="bi bi-card-text me-1"></i>Description (Optional)</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-pencil"></i></span>
                                        <textarea name="description" id="description" class="form-control" rows="3" placeholder="Enter details about this expense"><?php echo $description; ?></textarea>
                                    </div>
                                    <small class="text-muted">Add any additional details about this expense</small>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="date" class="form-label"><i class="bi bi-calendar-date me-1"></i>Date</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                                        <input type="date" name="date" id="date" class="form-control <?php echo (!empty($date_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $date; ?>">
                                        <span class="invalid-feedback"><?php echo $date_err; ?></span>
                                    </div>
                                    <small class="text-muted">Select the date of the expense</small>
                                </div>
                                
                                <div class="d-flex justify-content-between mt-4">
                                    <a href="list_expenses.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-2"></i>Cancel</a>
                                    <button type="submit" name="update_expense" class="btn btn-primary"><i class="bi bi-check-circle me-2"></i>Update Expense</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>

        <?php 
        $pageTitle = "Yours Expenses";
        $pageSubtitle = "View and manage your expense records";
        $showAddButton = true;
        $addButtonLink = "add_expense.php";
        $addButtonText = "Add New";
        include 'header.php'; 
        ?>
            
            <div class="card search-card mb-4">
                <div class="card-body">
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="get" class="search-form">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="search-input-wrapper">
                                    <label for="search" class="form-label"><i class="bi bi-search me-1"></i>Search</label>
                                    <input type="text" name="search" id="search" class="form-control search-input" placeholder="Search description or category" value="<?php echo htmlspecialchars($search); ?>">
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
                            <div class="col-md-2">
                                <label for="date_from" class="form-label"><i class="bi bi-calendar-date me-1"></i>From</label>
                                <input type="date" name="date_from" id="date_from" class="form-control search-date" value="<?php echo $dateFrom; ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="date_to" class="form-label"><i class="bi bi-calendar-date me-1"></i>To</label>
                                <input type="date" name="date_to" id="date_to" class="form-control search-date" value="<?php echo $dateTo; ?>">
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100 search-btn"><i class="bi bi-search"></i></button>
                            </div>
                        </div>
                        <?php if (!empty($search) || !empty($searchCategory) || !empty($dateFrom) || !empty($dateTo) || !empty($searchAmount)): ?>
                            <div class="mt-2 d-flex justify-content-end">
                                <a href="list_expenses.php" class="btn btn-sm btn-outline-secondary clear-search"><i class="bi bi-x-circle me-1"></i>Clear Filters</a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <?php if (empty($expenses)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-receipt-cutoff" style="font-size: 3rem; color: #ccc;"></i>
                            <p class="text-muted mt-3">No expenses found. Start tracking your spending by adding an expense.</p>
                            <a href="add_expense.php" class="btn btn-primary mt-2"><i class="bi bi-plus-lg me-2"></i>Add Your First Expense</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th><i class="bi bi-calendar me-2"></i>Date</th>
                                        <th><i class="bi bi-tag me-2"></i>Category</th>
                                        <th><i class="bi bi-card-text me-2"></i>Description</th>
                                        <th><i class="bi bi-currency-dollar me-2"></i>Amount</th>
                                        <th><i class="bi bi-gear me-2"></i>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expenses as $expense): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="date-icon me-2" style="background-color: <?php echo $expense['categoryColor']; ?>20; color: <?php echo $expense['categoryColor']; ?>; width: 40px; height: 40px; border-radius: 8px; display: flex; flex-direction: column; justify-content: center; align-items: center; font-size: 0.7rem; font-weight: bold;">
                                                        <span><?php echo date('M', strtotime($expense['expenseDate'])); ?></span>
                                                        <span><?php echo date('d', strtotime($expense['expenseDate'])); ?></span>
                                                    </div>
                                                    <?php echo date('Y', strtotime($expense['expenseDate'])); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="category-badge" style="background-color: <?php echo $expense['categoryColor']; ?>20; color: <?php echo $expense['categoryColor']; ?>">
                                                    <?php echo $expense['category']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $expense['description'] ?: '<span class="text-muted fst-italic">No description</span>'; ?></td>
                                            <td>
                                                <span class="fw-bold" style="color: #dc3545;">$<?php echo number_format($expense['amount'], 2); ?></span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <a href="list_expenses.php?action=edit&id=<?php echo $expense['expenseId']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                                    <a href="list_expenses.php?action=delete&id=<?php echo $expense['expenseId']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this expense?')"><i class="bi bi-trash"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if ($totalPages > 1): ?>
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <?php 
                                    $paginationUrl = "?";
                                    if (!empty($search)) $paginationUrl .= "search=" . urlencode($search) . "&";
                                    if (!empty($searchCategory)) $paginationUrl .= "category=" . $searchCategory . "&";
                                    if (!empty($dateFrom)) $paginationUrl .= "date_from=" . urlencode($dateFrom) . "&";
                                    if (!empty($dateTo)) $paginationUrl .= "date_to=" . urlencode($dateTo) . "&";
                                    if (!empty($searchAmount)) $paginationUrl .= "amount=" . $searchAmount . "&";
                                    
                                    for ($i = 1; $i <= $totalPages; $i++): 
                                    ?>
                                        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                                            <a class="page-link" href="<?php echo $paginationUrl . 'page=' . $i; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
