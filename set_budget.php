<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$currentMonth = date('n');
$currentYear = date('Y');

$budgets = getUserBudget($userId, $currentMonth, $currentYear);

$conn = getDbConnection();
$sql = "SELECT categoryId, name, color FROM categories WHERE userId = ? ORDER BY name";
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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['delete']) && !empty($_POST['categoryId'])) {
        $categoryId = intval($_POST['categoryId']);
        
        $sql = "DELETE FROM budgets WHERE userId = ? AND categoryId = ? AND month = ? AND year = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiii", $userId, $categoryId, $currentMonth, $currentYear);
        $stmt->execute();
        $stmt->close();
        
        header("Location: set_budget.php");
        exit;
    } else {
        foreach ($categories as $category) {
            $categoryId = $category['categoryId'];
            $budgetKey = "budget_" . $categoryId;
            $amount = isset($_POST[$budgetKey]) ? floatval($_POST[$budgetKey]) : 0;
            
            if ($amount > 0) {
                $categoryName = $category['name'];
                $budgetExists = isset($budgets[$categoryName]);
                
                if ($budgetExists) {
                    $sql = "UPDATE budgets SET amount = ? WHERE userId = ? AND categoryId = ? AND month = ? AND year = ?";
                } else {
                    $sql = "INSERT INTO budgets (amount, userId, categoryId, month, year) VALUES (?, ?, ?, ?, ?)";
                }
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("diiii", $amount, $userId, $categoryId, $currentMonth, $currentYear);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
    
    $conn->close();
    
    header("Location: set_budget.php");
    exit;
}
?>
<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Set Budget - Expense Tracker</title>
</head>
<body>


    <div class="container mt-4">
        <?php 
        $pageTitle    = "Budget Planning";
        $pageSubtitle = "Set Monthly Budget for " 
                        . date(
                            'F Y',
                            mktime(0, 0, 0, $currentMonth, 1, $currentYear)
                        );

        include 'header.php'; 
        ?>
        <div class="card shadow">
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Budget Amount</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td>
                                        <span class="category-badge" style="background-color: <?php echo $category['color']; ?>20; color: <?php echo $category['color']; ?>">
                                            <?php echo $category['name']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" 
                                                   step="0.01" 
                                                   name="budget_<?php echo $category['categoryId']; ?>" 
                                                   id="budget_<?php echo $category['categoryId']; ?>" 
                                                   class="form-control" 
                                                   value="<?php echo isset($budgets[$category['name']]) ? $budgets[$category['name']]['amount'] : ''; ?>" 
                                                   placeholder="0.00">
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (isset($budgets[$category['name']])): ?>
                                            <button type="submit" class="btn btn-sm btn-danger" name="delete" value="1" onclick="return confirm('Are you sure you want to delete this budget?')">
                                                <input type="hidden" name="categoryId" value="<?php echo $category['categoryId']; ?>">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="d-grid mt-3">
                        <button type="submit" class="btn btn-primary">Save Budget</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php include 'footer.php'; ?>
