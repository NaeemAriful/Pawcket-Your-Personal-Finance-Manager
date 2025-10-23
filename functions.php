<?php
require_once 'db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function getUserExpenses($userId, $limit = null, $offset = 0) {
    $conn = getDbConnection();
    
    $sql = "SELECT e.*, r.expenseDate, c.name as category, c.color as categoryColor 
            FROM expenses e 
            JOIN regularExpenses r ON e.expenseId = r.expenseId
            JOIN categories c ON e.categoryId = c.categoryId 
            WHERE e.userId = ? AND e.expenseType = 'regular' 
            ORDER BY r.expenseDate DESC";
            
    if ($limit) {
        $sql .= " LIMIT ?, ?";
    }
    
    $stmt = $conn->prepare($sql);
    
    if ($limit) {
        $stmt->bind_param("iii", $userId, $offset, $limit);
    } else {
        $stmt->bind_param("i", $userId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $expenses = [];
    while ($row = $result->fetch_assoc()) {
        $expenses[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    return $expenses;
}

function getUserBudget($userId, $month, $year) {
    $conn = getDbConnection();
    
    $sql = "SELECT b.*, c.name as category, c.color 
            FROM budgets b 
            JOIN categories c ON b.categoryId = c.categoryId 
            WHERE b.userId = ? AND b.month = ? AND b.year = ?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $userId, $month, $year);
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    $budgets = [];
    while ($row = $result->fetch_assoc()) {
        $budgets[$row['category']] = [
            'amount' => $row['amount'],
            'color' => $row['color'],
            'categoryId' => $row['categoryId']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    return $budgets;
}

function getUserCategories($userId) {
    $conn = getDbConnection();
    
    $sql = "SELECT * FROM categories WHERE userId = ? ORDER BY name ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    return $categories;
}

function getCategoryById($categoryId, $userId) {
    $conn = getDbConnection();
    
    $sql = "SELECT * FROM categories WHERE categoryId = ? AND userId = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $categoryId, $userId);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $category = $result->fetch_assoc();
    
    $stmt->close();
    $conn->close();
    
    return $category;
}

function getUserIncome($userId, $month, $year) {
    $conn = getDbConnection();
    
    $sql = "SELECT * FROM income 
            WHERE userId = ? AND MONTH(incomeDate) = ? AND YEAR(incomeDate) = ? 
            ORDER BY incomeDate DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $userId, $month, $year);
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    $income = [];
    while ($row = $result->fetch_assoc()) {
        $income[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    return $income;
}

function getUserGoals($userId) {
    $conn = getDbConnection();
    
    $sql = "SELECT * FROM financialGoals WHERE userId = ? ORDER BY targetDate ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    $goals = [];
    while ($row = $result->fetch_assoc()) {
        $goals[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    return $goals;
}

function getUserRecurringExpenses($userId) {
    $conn = getDbConnection();
    
    $sql = "SELECT e.expenseId, e.userId, e.categoryId, e.amount, e.createdAt, 
                   r.name, r.frequency, r.startDate, r.endDate,
                   c.name as category, c.color as categoryColor 
            FROM expenses e
            JOIN recurringExpenses r ON e.expenseId = r.expenseId
            JOIN categories c ON e.categoryId = c.categoryId 
            WHERE e.userId = ? AND e.expenseType = 'recurring'
            ORDER BY r.name ASC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    $recurringExpenses = [];
    while ($row = $result->fetch_assoc()) {
        $recurringExpenses[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    return $recurringExpenses;
}
?>
