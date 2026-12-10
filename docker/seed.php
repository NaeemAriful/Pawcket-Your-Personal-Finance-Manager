<?php
// Creates a demo account with sample data so visitors can try Pawcket without signing up.
// Login: demo / demo1234
require_once __DIR__ . '/../db.php';

$conn = getDbConnection();

$hash = password_hash('demo1234', PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, password, email) VALUES ('demo', ?, 'demo@pawcket.app')");
$stmt->bind_param('s', $hash);
$stmt->execute();
$userId = $conn->insert_id;

$categories = [
    ['Food & Dining', '#FF5252'], ['Transportation', '#448AFF'], ['Housing', '#69F0AE'],
    ['Entertainment', '#FFAB40'], ['Shopping', '#E040FB'], ['Utilities', '#B0BEC5'],
    ['Healthcare', '#FF6E40'], ['Personal', '#7C4DFF'],
];
$catIds = [];
$stmt = $conn->prepare("INSERT INTO categories (userId, name, color) VALUES (?, ?, ?)");
foreach ($categories as [$name, $color]) {
    $stmt->bind_param('iss', $userId, $name, $color);
    $stmt->execute();
    $catIds[$name] = $conn->insert_id;
}

// Income for the last three months
$stmt = $conn->prepare("INSERT INTO income (userId, source, amount, incomeDate, description) VALUES (?, ?, ?, ?, ?)");
for ($m = 2; $m >= 0; $m--) {
    $date = date('Y-m-05', strtotime("-$m month"));
    foreach ([['Salary', 2500.00, 'Monthly salary'], ['Freelance', 420.00, 'Video editing gig']] as [$src, $amt, $desc]) {
        $stmt->bind_param('isdss', $userId, $src, $amt, $date, $desc);
        $stmt->execute();
    }
}

// Regular expenses spread over the last three months
$expenses = [
    ['Food & Dining', 'Groceries', 85.40], ['Food & Dining', 'Dinner with friends', 42.00],
    ['Transportation', 'Bus pass', 30.00], ['Housing', 'Rent', 900.00],
    ['Entertainment', 'Cinema', 18.50], ['Shopping', 'New headphones', 120.00],
    ['Utilities', 'Electricity bill', 64.20], ['Healthcare', 'Pharmacy', 22.75],
    ['Personal', 'Haircut', 15.00], ['Food & Dining', 'Coffee beans', 14.90],
];
$exp = $conn->prepare("INSERT INTO expenses (userId, categoryId, amount, description, expenseType) VALUES (?, ?, ?, ?, 'regular')");
$reg = $conn->prepare("INSERT INTO regularExpenses (expenseId, expenseDate) VALUES (?, ?)");
for ($m = 2; $m >= 0; $m--) {
    foreach ($expenses as $i => [$cat, $desc, $amt]) {
        $amt = round($amt * (0.85 + 0.1 * $m + 0.02 * $i), 2);
        $exp->bind_param('iids', $userId, $catIds[$cat], $amt, $desc);
        $exp->execute();
        $id = $conn->insert_id;
        $day = min(28, 2 + $i * 3);
        $date = date('Y-m-' . sprintf('%02d', $day), strtotime("-$m month"));
        $reg->bind_param('is', $id, $date);
        $reg->execute();
    }
}

// A recurring subscription
$cat = $catIds['Entertainment'];
$amt = 11.99;
$desc = 'Music streaming';
$sql = "INSERT INTO expenses (userId, categoryId, amount, description, expenseType) VALUES (?, ?, ?, ?, 'recurring')";
$stmt = $conn->prepare($sql);
$stmt->bind_param('iids', $userId, $cat, $amt, $desc);
$stmt->execute();
$id = $conn->insert_id;
$start = date('Y-m-01', strtotime('-6 month'));
$stmt = $conn->prepare("INSERT INTO recurringExpenses (expenseId, name, frequency, startDate) VALUES (?, 'Spotify', 'monthly', ?)");
$stmt->bind_param('is', $id, $start);
$stmt->execute();

// Budgets for this month
$month = (int) date('n');
$year = (int) date('Y');
$stmt = $conn->prepare("INSERT INTO budgets (amount, userId, categoryId, month, year) VALUES (?, ?, ?, ?, ?)");
foreach (['Food & Dining' => 250, 'Entertainment' => 60, 'Shopping' => 150] as $cat => $amount) {
    $amount = (float) $amount;
    $stmt->bind_param('diiii', $amount, $userId, $catIds[$cat], $month, $year);
    $stmt->execute();
}

// Savings goals
$stmt = $conn->prepare("INSERT INTO financialGoals (userId, name, targetAmount, currentAmount, startDate, targetDate) VALUES (?, ?, ?, ?, ?, ?)");
foreach ([['New laptop', 1500.00, 640.00, '+5 month'], ['Emergency fund', 3000.00, 1850.00, '+10 month']] as [$name, $target, $current, $when]) {
    $startDate = date('Y-m-d', strtotime('-2 month'));
    $targetDate = date('Y-m-d', strtotime($when));
    $stmt->bind_param('isddss', $userId, $name, $target, $current, $startDate, $targetDate);
    $stmt->execute();
}

echo "Seeded demo account (demo / demo1234)\n";
