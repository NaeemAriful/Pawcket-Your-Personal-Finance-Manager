<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$currentMonth = date('n');
$currentYear = date('Y');

$conn = getDbConnection();

$monthlyData = [];
$monthLabels = [];
$monthlyAmounts = [];

for ($i = 5; $i >= 0; $i--) {
    $month = ($currentMonth - $i) > 0 ? ($currentMonth - $i) : (12 + ($currentMonth - $i));
    $year = ($currentMonth - $i) > 0 ? $currentYear : ($currentYear - 1);
    
    $sql = "SELECT SUM(e.amount) as total 
            FROM expenses e
            JOIN regularExpenses r ON e.expenseId = r.expenseId
            WHERE e.userId = ? AND e.expenseType = 'regular'
            AND MONTH(r.expenseDate) = ? AND YEAR(r.expenseDate) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $userId, $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    $monthName = date('M', mktime(0, 0, 0, $month, 1, $year));
    $monthLabels[] = $monthName;
    $monthlyAmounts[] = $row['total'] ? $row['total'] : 0;
}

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

$categoryData = [];
$categoryLabels = [];
$categoryAmounts = [];
$categoryColors = [];

while ($row = $result->fetch_assoc()) {
    $categoryLabels[] = $row['category'];
    $categoryAmounts[] = $row['total'];
    $categoryColors[] = $row['categoryColor'];
}

$incomeData = [];
$incomeLabels = [];
$incomeAmounts = [];

for ($i = 5; $i >= 0; $i--) {
    $month = ($currentMonth - $i) > 0 ? ($currentMonth - $i) : (12 + ($currentMonth - $i));
    $year = ($currentMonth - $i) > 0 ? $currentYear : ($currentYear - 1);
    
    $sql = "SELECT SUM(amount) as total FROM income WHERE userId = ? AND MONTH(incomeDate) = ? AND YEAR(incomeDate) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $userId, $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    $monthName = date('M', mktime(0, 0, 0, $month, 1, $year));
    $incomeLabels[] = $monthName;
    $incomeAmounts[] = $row['total'] ? $row['total'] : 0;
}

$sql = "SELECT c.name as category, b.amount 
        FROM budgets b 
        JOIN categories c ON b.categoryId = c.categoryId 
        WHERE b.userId = ? AND b.month = ? AND b.year = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $userId, $currentMonth, $currentYear);
$stmt->execute();
$result = $stmt->get_result();

$budgetData = [];
while ($row = $result->fetch_assoc()) {
    $budgetData[$row['category']] = $row['amount'];
}

$sql = "SELECT c.name as category, SUM(e.amount) as total 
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

$actualData = [];
while ($row = $result->fetch_assoc()) {
    $actualData[$row['category']] = $row['total'];
}

$sql = "SELECT * FROM financialGoals WHERE userId = ? ORDER BY targetDate ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$goals = [];
while ($row = $result->fetch_assoc()) {
    $goals[] = $row;
}

$sql = "SELECT e.expenseId, e.amount, r.name, r.frequency, r.startDate, r.endDate, c.name as category 
        FROM expenses e
        JOIN recurringExpenses r ON e.expenseId = r.expenseId
        JOIN categories c ON e.categoryId = c.categoryId 
        WHERE e.userId = ? AND e.expenseType = 'recurring'
        ORDER BY e.amount DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$recurringExpenses = [];
while ($row = $result->fetch_assoc()) {
    $recurringExpenses[] = $row;
}

$conn->close();
?>

<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Analytics</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            padding: 2rem 0;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            border-top-left-radius: 1rem !important;
            border-top-right-radius: 1rem !important;
        }
        .card-body {
            padding: 1.5rem;
        }
        .progress {
            height: 12px;
            border-radius: 6px;
            background-color: #f0f0f0;
        }
        .progress-bar {
            background: linear-gradient(to right, #6a11cb, #2575fc);
        }
        .list-group-item {
            border: none;
            padding: 0.75rem 1.25rem;
            margin-bottom: 0.5rem;
            border-radius: 0.5rem !important;
            background-color: #f8f9fa;
        }
        .badge {
            padding: 0.5rem 0.75rem;
            font-weight: 500;
        }
        .icon-shape {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: 50%;
        }
        .icon-shape i {
            font-size: 1.25rem;
        }
        .bg-gradient-primary {
            background: linear-gradient(87deg, #5e72e4 0, #825ee4 100%);
        }
        .bg-gradient-success {
            background: linear-gradient(87deg, #2dce89 0, #2dcecc 100%);
        }
        .bg-gradient-danger {
            background: linear-gradient(87deg, #f5365c 0, #f56036 100%);
        }
        .bg-gradient-warning {
            background: linear-gradient(87deg, #fb6340 0, #fbb140 100%);
        }
        .bg-gradient-info {
            background: linear-gradient(87deg, #11cdef 0, #1171ef 100%);
        }
        .card h3 {
            font-weight: 600;
            font-size: 1.75rem;
        }
        .card h6 {
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .goal-item:not(:last-child) {
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding-bottom: 1rem;
        }
        .goals-container {
            height: 240px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(0,0,0,0.2) rgba(0,0,0,0.05);
            padding-right: 5px;
            margin-bottom: 5px;
        }
        .goals-container::-webkit-scrollbar {
            width: 6px;
        }
        .goals-container::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.05);
            border-radius: 10px;
        }
        .goals-container::-webkit-scrollbar-thumb {
            background-color: rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        .goal-item {
            min-height: 110px;
        }
        .scroll-indicator {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 0.5; }
            50% { opacity: 1; }
            100% { opacity: 0.5; }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <?php 
        $pageTitle = "Financial Analytics";
        $pageSubtitle = "Track your financial progress and insights";
        include 'header.php'; 
        ?>
        
        <div class="row mb-4">
            <?php
                $currentMonthIncome = isset($incomeAmounts[5]) ? $incomeAmounts[5] : 0;
                
                $currentMonthExpenses = isset($monthlyAmounts[5]) ? $monthlyAmounts[5] : 0;
                
                $savings = $currentMonthIncome - $currentMonthExpenses;
                $savingsPercent = $currentMonthIncome > 0 ? round(($savings / $currentMonthIncome) * 100) : 0;
                
                $totalBudget = array_sum(array_values($budgetData));
                $totalActual = array_sum(array_values($actualData));
                $budgetUtilization = $totalBudget > 0 ? round(($totalActual / $totalBudget) * 100) : 0;
            ?>
            
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-muted mb-0">Monthly Income</h6>
                            <div class="icon-shape bg-gradient-primary text-white rounded-circle shadow">
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                        <h3 class="mb-0">$<?php echo number_format($currentMonthIncome, 2); ?></h3>
                        <?php 
                            $prevMonthIncome = isset($incomeAmounts[4]) ? $incomeAmounts[4] : 0;
                            $incomeChange = $prevMonthIncome > 0 ? (($currentMonthIncome - $prevMonthIncome) / $prevMonthIncome) * 100 : 0;
                            $incomeChangeClass = $incomeChange >= 0 ? 'text-success' : 'text-danger';
                            $incomeChangeIcon = $incomeChange >= 0 ? 'bi-arrow-up' : 'bi-arrow-down';
                        ?>
                        <p class="mt-2 mb-0 <?php echo $incomeChangeClass; ?>">
                            <i class="bi <?php echo $incomeChangeIcon; ?> me-1"></i>
                            <?php echo abs(round($incomeChange)); ?>% 
                            <span class="text-muted ms-2">vs last month</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-muted mb-0">Monthly Expenses</h6>
                            <div class="icon-shape bg-gradient-danger text-white rounded-circle shadow">
                                <i class="bi bi-credit-card"></i>
                            </div>
                        </div>
                        <h3 class="mb-0">$<?php echo number_format($currentMonthExpenses, 2); ?></h3>
                        <?php 
                            $prevMonthExpenses = isset($monthlyAmounts[4]) ? $monthlyAmounts[4] : 0;
                            $expenseChange = $prevMonthExpenses > 0 ? (($currentMonthExpenses - $prevMonthExpenses) / $prevMonthExpenses) * 100 : 0;
                            $expenseChangeClass = $expenseChange <= 0 ? 'text-success' : 'text-danger';
                            $expenseChangeIcon = $expenseChange <= 0 ? 'bi-arrow-down' : 'bi-arrow-up';
                        ?>
                        <p class="mt-2 mb-0 <?php echo $expenseChangeClass; ?>">
                            <i class="bi <?php echo $expenseChangeIcon; ?> me-1"></i>
                            <?php echo abs(round($expenseChange)); ?>% 
                            <span class="text-muted ms-2">vs last month</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-muted mb-0">Monthly Savings</h6>
                            <div class="icon-shape bg-gradient-success text-white rounded-circle shadow">
                                <i class="bi bi-piggy-bank"></i>
                            </div>
                        </div>
                        <h3 class="mb-0">$<?php echo number_format($savings, 2); ?></h3>
                        <p class="mt-2 mb-0 <?php echo $savings >= 0 ? 'text-success' : 'text-danger'; ?>">
                            <i class="bi <?php echo $savings >= 0 ? 'bi-check-circle' : 'bi-exclamation-circle'; ?> me-1"></i>
                            <?php echo abs($savingsPercent); ?>% 
                            <span class="text-muted ms-2">of income</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-muted mb-0">Budget Utilization</h6>
                            <div class="icon-shape bg-gradient-warning text-white rounded-circle shadow">
                                <i class="bi bi-bar-chart"></i>
                            </div>
                        </div>
                        <h3 class="mb-0"><?php echo $budgetUtilization; ?>%</h3>
                        <div class="progress mt-3" style="height: 6px;">
                            <?php $budgetClass = $budgetUtilization > 100 ? 'danger' : ($budgetUtilization > 85 ? 'warning' : 'success'); ?>
                            <div class="progress-bar bg-<?php echo $budgetClass; ?>" role="progressbar" style="width: <?php echo min($budgetUtilization, 100); ?>%" aria-valuenow="<?php echo $budgetUtilization; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <p class="mt-2 mb-0 text-muted">
                            <small>$<?php echo number_format($totalActual, 2); ?> of $<?php echo number_format($totalBudget, 2); ?> budget</small>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Monthly Spending Trend</h5>
                        <span class="badge bg-light text-dark"><?php echo date('F Y'); ?></span>
                    </div>
                    <div class="card-body">
                        <canvas id="monthlyChart" height="280"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-graph-up me-2 text-success"></i>Income vs Expense Trend</h5>
                        <span class="badge bg-light text-dark"><?php echo date('F Y'); ?></span>
                    </div>
                    <div class="card-body">
                        <canvas id="categoryChart" height="280"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-graph-up-arrow me-2 text-info"></i>Monthly Income Trend</h5>
                        <span class="badge bg-light text-dark"><?php echo date('F Y'); ?></span>
                    </div>
                    <div class="card-body">
                        <canvas id="incomeChart" height="280"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-clipboard-data me-2 text-warning"></i>Budget vs Actual</h5>
                        <span class="badge bg-light text-dark"><?php echo date('F Y'); ?></span>
                    </div>
                    <div class="card-body">
                        <canvas id="budgetChart" height="280"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-trophy me-2 text-warning"></i>Financial Goals Progress</h5>
                        <a href="manage_goals.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle"></i> Add Goal</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($goals)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-flag text-muted" style="font-size: 3rem;"></i>
                                <p class="mt-3 text-muted">No financial goals found.</p>
                                <a href="manage_goals.php" class="btn btn-sm btn-primary">Add your first goal!</a>
                            </div>
                        <?php else: ?>
                            <div class="goals-container" style="height: 240px; overflow-y: auto; padding-right: 5px;">
                                <?php foreach ($goals as $goal): ?>
                                    <?php 
                                        $progress = ($goal['currentAmount'] / $goal['targetAmount']) * 100;
                                        $daysLeft = max(0, (strtotime($goal['targetDate']) - time()) / (60 * 60 * 24));
                                        $progressColor = $progress < 30 ? 'danger' : ($progress < 70 ? 'warning' : 'success');
                                    ?>
                                    <div class="goal-item mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="mb-0 fw-bold"><?php echo $goal['name']; ?></h6>
                                            <span class="badge bg-<?php echo $progressColor; ?>"><?php echo round($progress); ?>%</span>
                                        </div>
                                        <div class="progress mb-2">
                                            <div class="progress-bar bg-<?php echo $progressColor; ?>" role="progressbar" style="width: <?php echo min($progress, 100); ?>%;" aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <small class="text-muted">$<?php echo number_format($goal['currentAmount'], 2); ?> of $<?php echo number_format($goal['targetAmount'], 2); ?></small>
                                            <small class="text-muted"><i class="bi bi-calendar me-1"></i><?php echo round($daysLeft); ?> days left</small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($goals) > 2): ?>
                                <div class="text-center mt-2 scroll-indicator">
                                    <small class="text-muted"><i class="bi bi-arrow-down-circle"></i> Scroll to see more goals</small>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-arrow-repeat me-2 text-danger"></i>Recurring Expenses</h5>
                        <a href="add_recurring_expense.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle"></i> Add Expense</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recurringExpenses)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x text-muted" style="font-size: 3rem;"></i>
                                <p class="mt-3 text-muted">No recurring expenses found.</p>
                                <a href="add_recurring_expense.php" class="btn btn-sm btn-primary">Add your first recurring expense!</a>
                            </div>
                        <?php else: ?>
                            <ul class="list-group">
                                <?php foreach ($recurringExpenses as $expense): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="fw-medium"><?php echo $expense['name']; ?></span>
                                            <span class="badge bg-light text-dark ms-2"><?php echo $expense['category']; ?></span>
                                        </div>
                                        <div>
                                            <span class="badge bg-primary rounded-pill">$<?php echo number_format($expense['amount'], 2); ?></span>
                                            <span class="badge bg-secondary rounded-pill ms-1"><?php echo ucfirst($expense['frequency']); ?></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        Chart.defaults.font.family = "'Segoe UI', 'Helvetica Neue', Arial, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.cornerRadius = 6;
        Chart.defaults.plugins.tooltip.titleFont.weight = 'bold';
        Chart.defaults.plugins.tooltip.titleFont.size = 13;
        Chart.defaults.plugins.tooltip.bodyFont.size = 12;
        Chart.defaults.plugins.tooltip.displayColors = true;
        Chart.defaults.plugins.tooltip.boxPadding = 6;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.elements.point.radius = 4;
        Chart.defaults.elements.point.hoverRadius = 6;
        
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($monthLabels); ?>,
                datasets: [{
                    label: 'Monthly Spending',
                    data: <?php echo json_encode($monthlyAmounts); ?>,
                    backgroundColor: 'rgba(94, 114, 228, 0.8)',
                    borderColor: 'rgba(94, 114, 228, 1)',
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false,
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            },
                            padding: 10
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            padding: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        callbacks: {
                            label: function(context) {
                                return 'Spending: $' + context.raw.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                }
            }
        });
        
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($monthLabels); ?>,
                datasets: [
                    {
                        label: 'Income',
                        data: <?php echo json_encode($incomeAmounts); ?>,
                        borderColor: 'rgba(45, 206, 137, 1)',
                        backgroundColor: 'rgba(45, 206, 137, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: 'rgba(45, 206, 137, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: 'rgba(45, 206, 137, 1)',
                        pointHoverBorderWidth: 2
                    },
                    {
                        label: 'Expenses',
                        data: <?php echo json_encode($monthlyAmounts); ?>,
                        borderColor: 'rgba(245, 54, 92, 1)',
                        backgroundColor: 'rgba(245, 54, 92, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: 'rgba(245, 54, 92, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: 'rgba(245, 54, 92, 1)',
                        pointHoverBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false,
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            },
                            padding: 10
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            padding: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 12,
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': $' + context.raw.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                }
            }
        });
        
        const incomeCtx = document.getElementById('incomeChart').getContext('2d');
        const incomeChart = new Chart(incomeCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($incomeLabels); ?>,
                datasets: [{
                    label: 'Monthly Income',
                    data: <?php echo json_encode($incomeAmounts); ?>,
                    borderColor: 'rgba(45, 206, 137, 1)',
                    backgroundColor: 'rgba(45, 206, 137, 0.2)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgba(45, 206, 137, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverBackgroundColor: '#fff',
                    pointHoverBorderColor: 'rgba(45, 206, 137, 1)',
                    pointHoverBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false,
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            },
                            padding: 10
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            padding: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        callbacks: {
                            label: function(context) {
                                return 'Income: $' + context.raw.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                }
            }
        });
        
        const budgetCtx = document.getElementById('budgetChart').getContext('2d');
        const budgetChart = new Chart(budgetCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_keys($budgetData)); ?>,
                datasets: [
                    {
                        label: 'Budget',
                        data: <?php echo json_encode(array_values($budgetData)); ?>,
                        backgroundColor: 'rgba(17, 205, 239, 0.7)',
                        borderColor: 'rgba(17, 205, 239, 1)',
                        borderWidth: 1,
                        borderRadius: 4,
                        maxBarThickness: 20
                    },
                    {
                        label: 'Actual',
                        data: <?php echo json_encode(array_map(function($category) use ($actualData) {
                            return isset($actualData[$category]) ? $actualData[$category] : 0;
                        }, array_keys($budgetData))); ?>,
                        backgroundColor: 'rgba(245, 54, 92, 0.7)',
                        borderColor: 'rgba(245, 54, 92, 1)',
                        borderWidth: 1,
                        borderRadius: 4,
                        maxBarThickness: 20
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false,
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            },
                            padding: 10
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            padding: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 12,
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': $' + context.raw.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>

