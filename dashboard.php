<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$success_msg = "";
if (isset($_SESSION['expense_success_msg'])) {
    $success_msg = $_SESSION['expense_success_msg'];
    unset($_SESSION['expense_success_msg']);
}

$currentMonth = date('n');
$currentYear = date('Y');

$recentExpenses = getUserExpenses($userId, 5);

$conn = getDbConnection();
$sql = "SELECT SUM(e.amount) as total 
        FROM expenses e
        JOIN regularExpenses r ON e.expenseId = r.expenseId
        WHERE e.userId = ? AND e.expenseType = 'regular' 
        AND MONTH(r.expenseDate) = ? AND YEAR(r.expenseDate) = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $userId, $currentMonth, $currentYear);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$monthlyTotal = $row['total'] ? $row['total'] : 0;

$sql = "SELECT SUM(amount) as total FROM income WHERE userId = ? AND MONTH(incomeDate) = ? AND YEAR(incomeDate) = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $userId, $currentMonth, $currentYear);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$monthlyIncome = $row['total'] ? $row['total'] : 0;

$sql = "SELECT c.name as category, c.color as categoryColor, SUM(e.amount) as total 
        FROM expenses e 
        JOIN regularExpenses r ON e.expenseId = r.expenseId
        JOIN categories c ON e.categoryId = c.categoryId 
        WHERE e.userId = ? AND e.expenseType = 'regular'
        AND MONTH(r.expenseDate) = ? AND YEAR(r.expenseDate) = ? 
        GROUP BY e.categoryId";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $userId, $currentMonth, $currentYear);
$stmt->execute();
$result = $stmt->get_result();
$categoryTotals = [];
$categoryColors = [];
while ($row = $result->fetch_assoc()) {
    $categoryTotals[$row['category']] = $row['total'];
    $categoryColors[$row['category']] = $row['categoryColor'];
}

$sql = "SELECT c.name as category, c.color as categoryColor, b.amount 
        FROM budgets b 
        JOIN categories c ON b.categoryId = c.categoryId 
        WHERE b.userId = ? AND b.month = ? AND b.year = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $userId, $currentMonth, $currentYear);
$stmt->execute();
$result = $stmt->get_result();
$budgets = [];
while ($row = $result->fetch_assoc()) {
    $budgets[$row['category']] = [
        'amount' => $row['amount'],
        'color' => $row['categoryColor']
    ];
}

$sql = "SELECT e.expenseId, e.amount, r.name, r.frequency, r.startDate, r.endDate, c.name as category 
        FROM expenses e
        JOIN recurringExpenses r ON e.expenseId = r.expenseId
        JOIN categories c ON e.categoryId = c.categoryId 
        WHERE e.userId = ? AND e.expenseType = 'recurring'
        AND (r.endDate IS NULL OR r.endDate >= CURDATE()) 
        ORDER BY r.startDate LIMIT 3";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$recurringExpenses = [];
while ($row = $result->fetch_assoc()) {
    $recurringExpenses[] = $row;
}

$sql = "SELECT goalId, name, targetAmount, currentAmount, startDate, targetDate 
        FROM financialGoals 
        WHERE userId = ? ORDER BY targetDate ASC LIMIT 3";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$goals = [];
while ($row = $result->fetch_assoc()) {
    $goals[] = $row;
}

$conn->close();
?>


<?php include 'navbar.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Dashboard - Pawcket</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>
<body>
    <div class="container dashboard-container">
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="welcome-section">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1>Welcome back, <?php echo $username; ?>!</h1>
                    <p class="lead mb-0">Here's your financial overview for <?php echo date('F Y'); ?></p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="add_expense.php" class="btn btn-light btn-action me-2">
                        <i class="bi bi-plus-circle"></i> Add Expense
                    </a>
                    <a href="analytics.php" class="btn btn-outline-light btn-action">
                        <i class="bi bi-graph-up"></i> Analytics
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card stat-card income-card h-100">
                    <div class="card-body position-relative">
                        <i class="bi bi-wallet2 stat-icon"></i>
                        <h5 class="card-title">Income</h5>
                        <h2 class="card-text amount text-success">$<?php echo number_format($monthlyIncome, 2); ?></h2>
                        <p class="card-text text-muted">Total for <?php echo date('F Y'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card expense-card h-100">
                    <div class="card-body position-relative">
                        <i class="bi bi-credit-card stat-icon"></i>
                        <h5 class="card-title">Expenses</h5>
                        <h2 class="card-text amount text-danger">$<?php echo number_format($monthlyTotal, 2); ?></h2>
                        <p class="card-text text-muted">Total for <?php echo date('F Y'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card balance-card h-100">
                    <div class="card-body position-relative">
                        <i class="bi bi-piggy-bank stat-icon"></i>
                        <h5 class="card-title">Balance</h5>
                        <h2 class="card-text amount <?php echo ($monthlyIncome - $monthlyTotal >= 0) ? 'text-success' : 'text-danger'; ?>">
                            $<?php echo number_format($monthlyIncome - $monthlyTotal, 2); ?>
                        </h2>
                        <p class="card-text text-muted">Net for <?php echo date('F Y'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card action-card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <a href="add_expense.php" class="btn btn-primary btn-action quick-action-btn">
                                <i class="bi bi-plus-circle"></i> Add Expense
                            </a>
                            <a href="manage_income.php" class="btn btn-success btn-action quick-action-btn">
                                <i class="bi bi-cash-stack"></i> Add Income
                            </a>
                            <a href="set_budget.php" class="btn btn-primary btn-action quick-action-btn">
                                <i class="bi bi-sliders"></i> Set Budget
                            </a>

                                
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card content-card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-pie-chart-fill"></i> Spending by Category</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($categoryTotals)): ?>
                            <div class="empty-state">
                                <i class="bi bi-bar-chart-line"></i>
                                <p>No expense data available for this month.</p>
                                <a href="add_expense.php" class="btn btn-primary btn-action">
                                    <i class="bi bi-plus-circle"></i> Add Your First Expense
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="chart-container">
                                <canvas id="categoryChart"></canvas>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card content-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-receipt"></i> Recent Expenses</h5>
                        <a href="list_expenses.php" class="btn btn-sm btn-outline-primary btn-action">
                            <i class="bi bi-list"></i> View All
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentExpenses)): ?>
                            <div class="empty-state">
                                <i class="bi bi-receipt"></i>
                                <p>No recent expenses found.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Category</th>
                                            <th>Description</th>
                                            <th class="text-end">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentExpenses as $expense): ?>
                                            <tr>
                                                <td><?php echo date('M d', strtotime($expense['expenseDate'])); ?></td>
                                                <td><span class="category-badge" style="background-color: <?php echo isset($expense['categoryColor']) ? $expense['categoryColor'] . '20' : 'rgba(98, 0, 238, 0.08)'; ?>; color: <?php echo isset($expense['categoryColor']) ? $expense['categoryColor'] : 'var(--primary)'; ?>"><?php echo $expense['category']; ?></span></td>
                                                <td><?php echo isset($expense['description']) ? $expense['description'] : '-'; ?></td>
                                                <td class="text-end fw-bold text-danger">$<?php echo number_format($expense['amount'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card content-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-wallet"></i> Budget Overview</h5>
                        <a href="set_budget.php" class="btn btn-sm btn-outline-primary btn-action">
                            <i class="bi bi-gear"></i> Manage
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($budgets)): ?>
                            <div class="empty-state">
                                <i class="bi bi-cash-coin"></i>
                                <p>No budgets set for this month.</p>
                                <a href="set_budget.php" class="btn btn-primary btn-action">
                                    <i class="bi bi-plus-circle"></i> Set Budget
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($budgets as $category => $budgetInfo): ?>
                                <?php 
                                    $budgetAmount = $budgetInfo['amount'];
                                    $categoryColor = $budgetInfo['color'];
                                    $spent = isset($categoryTotals[$category]) ? $categoryTotals[$category] : 0;
                                    $percentage = $budgetAmount > 0 ? ($spent / $budgetAmount) * 100 : 0;
                                    $progressClass = $percentage > 100 ? 'bg-danger' : ($percentage > 80 ? 'bg-warning' : 'bg-success');
                                ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-medium" style="color: <?php echo $categoryColor; ?>"><?php echo $category; ?></span>
                                        <span class="badge" style="background-color: <?php echo $categoryColor; ?>">
                                            <?php echo round($percentage); ?>%
                                        </span>
                                    </div>
                                    <div class="progress budget-progress">
                                        <div class="progress-bar" role="progressbar" 
                                             style="width: <?php echo min($percentage, 100); ?>%; background-color: <?php echo $categoryColor; ?>" 
                                             aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <small class="text-muted">$<?php echo number_format($spent, 2); ?> spent</small>
                                        <small class="text-muted">Budget: $<?php echo number_format($budgetAmount, 2); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card content-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-arrow-repeat"></i> Recurring Expenses</h5>
                        <a href="list_recurring_expense.php" class="btn btn-sm btn-outline-primary btn-action">
                            <i class="bi bi-gear"></i> Manage
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recurringExpenses)): ?>
                            <div class="empty-state">
                                <i class="bi bi-arrow-repeat"></i>
                                <p>No recurring expenses found.</p>
                                <a href="add_recurring_expense.php" class="btn btn-primary btn-action">
                                    <i class="bi bi-plus-circle"></i> Add Recurring
                                </a>
                            </div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($recurringExpenses as $expense): ?>
                                    <li class="list-group-item px-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="fw-medium"><?php echo $expense['name']; ?></div>
                                                <div class="d-flex align-items-center mt-1">
                                                    <span class="badge bg-light text-dark me-2"><?php echo ucfirst($expense['frequency']); ?></span>
                                                    <small class="text-muted"><?php echo $expense['category']; ?></small>
                                                </div>
                                            </div>
                                            <span class="badge bg-primary">$<?php echo number_format($expense['amount'], 2); ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card content-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-flag"></i> Financial Goals</h5>
                        <a href="manage_goals.php" class="btn btn-sm btn-outline-primary btn-action">
                            <i class="bi bi-gear"></i> Manage
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($goals)): ?>
                            <div class="empty-state">
                                <i class="bi bi-flag"></i>
                                <p>No financial goals found.</p>
                                <a href="manage_goals.php" class="btn btn-primary btn-action">
                                    <i class="bi bi-plus-circle"></i> Set Goals
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($goals as $goal): ?>
                                <?php 
                                    $progress = ($goal['currentAmount'] / $goal['targetAmount']) * 100;
                                    $daysLeft = (strtotime($goal['targetDate']) - time()) / (60 * 60 * 24);
                                ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-medium"><?php echo $goal['name']; ?></span>
                                        <span class="badge bg-info"><?php echo round($progress); ?>%</span>
                                    </div>
                                    <div class="progress budget-progress">
                                        <div class="progress-bar bg-info" role="progressbar" 
                                             style="width: <?php echo min($progress, 100); ?>%" 
                                             aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <div class="goal-progress-info">
                                        <span class="text-muted">$<?php echo number_format($goal['currentAmount'], 2); ?> of $<?php echo number_format($goal['targetAmount'], 2); ?></span>
                                        <span class="text-muted"><?php echo max(0, round($daysLeft)); ?> days left</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        <?php if (!empty($categoryTotals)): ?>
        const categoryData = <?php echo json_encode(array_keys($categoryTotals)); ?>;
        const categoryAmounts = <?php echo json_encode(array_values($categoryTotals)); ?>;
        const categoryColors = <?php echo json_encode(array_values($categoryColors)); ?>;
        
        const ctx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: categoryData,
                datasets: [{
                    data: categoryAmounts,
                    backgroundColor: categoryColors,
                    borderWidth: 0,
                    borderRadius: 6,
                    hoverOffset: 15,
                    spacing: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '75%',
                animation: {
                    animateScale: true,
                    animateRotate: true,
                    duration: 1000,
                    easing: 'easeOutQuart'
                },
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: {
                                size: 12,
                                family: "'Segoe UI', Roboto, 'Helvetica Neue', sans-serif"
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.7)',
                        padding: 12,
                        bodyFont: {
                            size: 13,
                            family: "'Segoe UI', Roboto, 'Helvetica Neue', sans-serif"
                        },
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((acc, data) => acc + data, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: $${value.toFixed(2)} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>

...
</script>









<!-- 🔹 Kitty Chatbot Widget -->
<div id="chatbot-widget" style="position: fixed; bottom: 20px; right: 20px; width: 350px; max-height: 500px; border-radius: 20px; background: #fff0f6; box-shadow: 0 6px 20px rgba(0,0,0,0.2); display: none; flex-direction: column; overflow: hidden; font-family: 'Segoe UI', sans-serif; z-index:9999;">

    <!-- Kitty Header -->
    <div style="background: #ffb6c1; color: #fff; padding: 10px; display: flex; align-items: center; justify-content: space-between; font-weight: bold;">
        <span>🐱 Pawcket Kitty</span>
        <button onclick="toggleChatbot()" style="background: transparent; border: none; color: #fff; font-size: 18px; cursor: pointer;">✖</button>
    </div>

    <!-- Chat Area -->
    <div id="chatbot-messages" style="flex: 1; padding: 10px; overflow-y: auto; font-size: 14px;">
        <div style="margin-bottom: 10px; background: #ffe6ef; padding: 8px 12px; border-radius: 12px; max-width: 80%;">🐾 Meow! I’m your finance kitty. Ask me about budget, expenses, or goals!</div>
    </div>

    <!-- Input Area -->
    <div style="display: flex; border-top: 1px solid #ffd6e7;">
        <input id="chatbot-input" type="text" placeholder="Type a message..." 
            style="flex: 1; border: none; padding: 10px; outline: none; font-size: 14px; border-radius: 0;">
        <button onclick="sendMessage()" style="background: #ff69b4; border: none; color: #fff; padding: 10px 15px; cursor: pointer; font-size: 14px;">Send</button>
    </div>
</div>

<!-- Floating Kitty Button -->
<button onclick="toggleChatbot()" 
    style="position: fixed; bottom: 20px; right: 20px; background: #ff69b4; border: none; border-radius: 50%; width: 60px; height: 60px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); cursor: pointer; font-size: 28px; color: #fff; z-index:9999;">
    🐱
</button>

<script>
function toggleChatbot() {
    const bot = document.getElementById('chatbot-widget');
    bot.style.display = (bot.style.display === "none" || bot.style.display === "") ? "flex" : "none";
}

function sendMessage() {
    const input = document.getElementById("chatbot-input");
    const msg = input.value.trim();
    if (!msg) return;

    const messages = document.getElementById("chatbot-messages");
    messages.innerHTML += `<div style="text-align:right; margin-bottom:10px;"><span style="background:#ffccf2; padding:8px 12px; border-radius:12px; display:inline-block; max-width:80%;">${msg}</span></div>`;
    messages.scrollTop = messages.scrollHeight;

    input.value = "";

    // Send to backend
    fetch("chatbot.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "message=" + encodeURIComponent(msg)
    })
    .then(res => res.text())
    .then(reply => {
        messages.innerHTML += `<div style="margin-bottom:10px; background:#ffe6ef; padding:8px 12px; border-radius:12px; max-width:80%;">🐾 ${reply}</div>`;
        messages.scrollTop = messages.scrollHeight;
    });
}
</script>

</body>
</html>
<?php include 'footer.php'; ?>


