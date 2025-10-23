<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$amount = $categoryId = $description = $date = "";
$amount_err = $category_err = $date_err = "";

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

if (empty($categories)) {
    $defaultCategories = [
        ["Food & Dining", "#FF5252"],
        ["Transportation", "#448AFF"],
        ["Housing", "#69F0AE"],
        ["Utilities", "#B0BEC5"],
        ["Entertainment", "#FFAB40"],
        ["Shopping", "#E040FB"],
        ["Healthcare", "#FF6E40"],
        ["Education", "#7C4DFF"],
        ["Travel", "#1DE9B6"],
        ["Other", "#FFC400"]
    ];
    
    $insertSql = "INSERT INTO categories (userId, name, color) VALUES (?, ?, ?)";
    $insertStmt = $conn->prepare($insertSql);
    
    if ($insertStmt) {
        $insertStmt->bind_param("iss", $userId, $catName, $catColor);
        
        foreach ($defaultCategories as $cat) {
            $catName = $cat[0];
            $catColor = $cat[1];
            $insertStmt->execute();
        }
        
        $insertStmt->close();
        
        $stmt->execute();
        $result = $stmt->get_result();
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
}

$stmt->close();
$conn->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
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
        $categoryId = intval($_POST["categoryId"]);
    }
    
    if (empty(trim($_POST["date"]))) {
        $date_err = "Please select a date.";
    } else {
        $date = sanitizeInput($_POST["date"]);
    }
    
    $description = sanitizeInput($_POST["description"]);
    
    if (empty($amount_err) && empty($category_err) && empty($date_err)) {
        $conn = getDbConnection();
        
        $conn->begin_transaction();
        
        try {
            $sql = "INSERT INTO expenses (userId, categoryId, amount, description, expenseType) VALUES (?, ?, ?, ?, 'regular')";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iids", $param_user_id, $param_category_id, $param_amount, $param_description);
            
            $param_user_id = $userId;
            $param_category_id = $categoryId;
            $param_amount = $amount;
            $param_description = $description;
            
            $stmt->execute();
            
            $expenseId = $conn->insert_id;
            
            $regSql = "INSERT INTO regularExpenses (expenseId, expenseDate) VALUES (?, ?)";
            $regStmt = $conn->prepare($regSql);
            $regStmt->bind_param("is", $expenseId, $param_date);
            
            $param_date = $date;
            
            $regStmt->execute();
            
            $conn->commit();
            
            $_SESSION['expense_success_msg'] = "Expense added successfully!";
            header("location: dashboard.php");
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            echo "Oops! Something went wrong. Please try again later. Error: " . $e->getMessage();
        }
        
        if (isset($stmt)) {
            $stmt->close();
        }
        if (isset($regStmt)) {
            $regStmt->close();
        }
        $conn->close();
    }
}
?>

<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Add Expense - Expense Tracker</title>
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Add New Expense</h4>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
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
                                    <input type="date" name="date" id="date" class="form-control <?php echo (!empty($date_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $date ?: date('Y-m-d'); ?>">
                                    <span class="invalid-feedback"><?php echo $date_err; ?></span>
                                </div>
                                <small class="text-muted">Select the date of the expense</small>
                            </div>
                            
                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Add Expense</button>
                                <a href="dashboard.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back to Dashboard</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php include 'footer.php'; ?>
