<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$name = $amount = $categoryId = $frequency = $start_date = $end_date = "";
$name_err = $amount_err = $category_err = $frequency_err = $start_date_err = "";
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
        $conn = getDbConnection();
        
        $sql = "SELECT COUNT(*) as count FROM expenses e 
                JOIN recurringExpenses r ON e.expenseId = r.expenseId 
                WHERE e.userId = ? AND e.expenseType = 'recurring' 
                AND r.name = ? AND r.frequency = ? AND r.startDate = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $userId, $name, $frequency, $start_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            $error_msg = "A similar recurring expense already exists.";
        } else {
            $conn->begin_transaction();
            
            try {
                $sql = "INSERT INTO expenses (userId, categoryId, amount, description, expenseType) 
                        VALUES (?, ?, ?, ?, 'recurring')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iids", $userId, $categoryId, $amount, $name);
                $stmt->execute();
                
                $expenseId = $conn->insert_id;
                
                $sql = "INSERT INTO recurringExpenses (expenseId, name, frequency, startDate, endDate) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("issss", $expenseId, $name, $frequency, $start_date, $end_date);
                $stmt->execute();
                
                $conn->commit();
                
                $_SESSION['success_msg'] = "Recurring expense added successfully!";
                $name = $amount = $categoryId = $frequency = $start_date = $end_date = "";
                
                header("Location: list_recurring_expense.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $error_msg = "Error adding recurring expense: " . $e->getMessage();
            }
        }
        
        $stmt->close();
        $conn->close();
    }
}

if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}
?>

<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Add Recurring Expense - Expense Tracker</title>
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <?php if (!empty($success_msg)): ?>
                    <div class="alert alert-success"><?php echo $success_msg; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($error_msg)): ?>
                    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Add New Recurring Expense</h4>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-4">
                                <label for="name" class="form-label"><i class="bi bi-pencil me-1"></i>Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-tag"></i></span>
                                    <input type="text" name="name" id="name" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $name; ?>" placeholder="Enter expense name">
                                    <span class="invalid-feedback"><?php echo $name_err; ?></span>
                                </div>
                                <small class="text-muted">Enter a name for this recurring expense</small>
                            </div>
                            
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
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['categoryId']; ?>" <?php echo ($categoryId == $category['categoryId']) ? 'selected' : ''; ?> style="background-color: <?php echo isset($category['color']) ? $category['color'] : '#6200EE'; ?>20">
                                                <?php echo $category['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="invalid-feedback"><?php echo $category_err; ?></span>
                                </div>
                                <small class="text-muted">Choose the expense category</small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="frequency" class="form-label"><i class="bi bi-arrow-repeat me-1"></i>Frequency</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
                                    <select name="frequency" id="frequency" class="form-select <?php echo (!empty($frequency_err)) ? 'is-invalid' : ''; ?>">
                                        <option value="">Select frequency</option>
                                        <option value="daily" <?php echo ($frequency == "daily") ? 'selected' : ''; ?>>Daily</option>
                                        <option value="weekly" <?php echo ($frequency == "weekly") ? 'selected' : ''; ?>>Weekly</option>
                                    <option value="monthly" <?php echo ($frequency == "monthly") ? 'selected' : ''; ?>>Monthly</option>
                                    <option value="yearly" <?php echo ($frequency == "yearly") ? 'selected' : ''; ?>>Yearly</option>
                                </select>
                                <span class="invalid-feedback"><?php echo $frequency_err; ?></span>
                                </div>
                                <small class="text-muted">How often does this expense occur</small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="start_date" class="form-label"><i class="bi bi-calendar-date me-1"></i>Start Date</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                                    <input type="date" name="start_date" id="start_date" class="form-control <?php echo (!empty($start_date_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $start_date ?: date('Y-m-d'); ?>">
                                    <span class="invalid-feedback"><?php echo $start_date_err; ?></span>
                                </div>
                                <small class="text-muted">When does this recurring expense start</small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="end_date" class="form-label"><i class="bi bi-calendar-x me-1"></i>End Date (Optional)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar-minus"></i></span>
                                    <input type="date" name="end_date" id="end_date" class="form-control" value="<?php echo $end_date; ?>">
                                </div>
                                <small class="text-muted">When does this recurring expense end (leave empty if ongoing)</small>
                            </div>
                            
                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Add Recurring Expense</button>
                                <a href="list_recurring_expense.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back to Recurring Expenses</a>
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
