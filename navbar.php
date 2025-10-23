<?php include 'head.php'; ?>
<style>
.navbar {
    background: linear-gradient(135deg, #ffb6b9 0%, #ffe066 100%);
    backdrop-filter: blur(12px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    border-bottom: 2px dashed rgba(255, 182, 185, 0.5);
    transition: all 0.3s ease;
    position: relative;
}

.navbar-brand {
    color: #5c4d4d;
    font-weight: 700;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
    font-family: 'Comic Neue', cursive;
}
.navbar-brand:hover {
    transform: translateY(-2px);
    color: #ff99ac;
    text-shadow: 0 0 8px rgba(255,182,185,0.7);
}

.nav-link {
    position: relative;
    color: #5c4d4d !important;
    font-weight: 600;
    padding: 0.5rem 1rem;
    transition: all 0.3s ease;
}

.nav-link:hover {
    color: #ff99ac !important;
    transform: translateY(-2px);
}

.nav-link.active {
    color: #ff66a3 !important;
    font-weight: 700;
}

.nav-link::after {
    content: '🐾';
    position: absolute;
    font-size: 0.8rem;
    bottom: -5px;
    left: 50%;
    transform: translateX(-50%);
    opacity: 0;
    transition: all 0.3s ease;
}

.nav-link:hover::after,
.nav-link.active::after {
    opacity: 1;
}

/* Dropdown Menu */
.dropdown-menu {
    background: rgba(255, 245, 247, 0.95);
    backdrop-filter: blur(10px);
    border: 2px dashed #ffb6b9;
    border-radius: 12px;
    padding: 0.75rem 0;
    margin-top: 0.5rem;
    transform: translateY(10px);
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s cubic-bezier(0.68, -0.55, 0.27, 1.55);
}

.dropdown-menu.show {
    transform: translateY(0);
    opacity: 1;
    visibility: visible;
}

.dropdown-item {
    color: #5c4d4d;
    font-weight: 500;
    padding: 0.6rem 1.5rem;
    position: relative;
    overflow: hidden;
    transition: all 0.25s ease;
}

.dropdown-item::before {
    content: '🐾';
    position: absolute;
    left: -25px;
    top: 50%;
    transform: translateY(-50%);
    opacity: 0.2;
    font-size: 1rem;
    transition: transform 0.3s ease;
}

.dropdown-item:hover::before {
    transform: translateY(-50%) translateX(5px) rotate(15deg);
}

.dropdown-item:hover {
    color: #ff66a3;
    transform: translateX(5px);
    background: rgba(255,182,185,0.1);
}

.dropdown-item.active {
    background: rgba(255,182,185,0.2);
    color: #ff66a3;
    font-weight: 600;
}

.profile-img {
    border: 2px solid #ffb6b9;
    transition: all 0.3s ease;
}
.profile-img:hover {
    border-color: #ff99ac;
    transform: scale(1.05);
}

/* Navbar toggler */
.navbar-toggler {
    border: none;
    background: rgba(255, 182, 185, 0.3);
    padding: 0.5rem;
    border-radius: 8px;
    transition: all 0.3s ease;
}
.navbar-toggler:hover {
    background: rgba(255, 182, 185, 0.5);
}

/*  paw-themed animation */
.navbar::before {
    content: '🐾';
    position: absolute;
    font-size: 2rem;
    opacity: 0.05;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-15deg);
    pointer-events: none;
    animation: pawMove 10s linear infinite;
}

@keyframes pawMove {
    0% { transform: translate(-50%, -50%) rotate(-15deg); }
    50% { transform: translate(-52%, -48%) rotate(15deg); }
    100% { transform: translate(-50%, -50%) rotate(-15deg); }
}

</style>
<script src="assets/js/dropdown-animations.js" defer></script>

<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
            <img src="assets/logo.png" alt="Logo" height="40" class="me-2">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['list_expenses.php', 'list_recurring_expense.php']) ? 'active fw-bold' : ''; ?>" href="#" id="expensesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-receipt me-1"></i> Expenses
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="expensesDropdown">
                        <li><a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'list_expenses.php' ? 'active' : ''; ?>" href="list_expenses.php"><i class="fas fa-money-bill-wave me-2"></i> Regular Expenses</a></li>
                        <li><a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) == 'list_recurring_expense.php' ? 'active' : ''; ?>" href="list_recurring_expense.php"><i class="fas fa-sync-alt me-2"></i> Recurring Expenses</a></li>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'set_budget.php' ? 'active fw-bold' : ''; ?>" href="set_budget.php"><i class="fas fa-wallet me-1"></i> Budget</a></li>
                <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'analytics.php' ? 'active fw-bold' : ''; ?>" href="analytics.php"><i class="fas fa-chart-pie me-1"></i> Analytics</a></li>
                <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_categories.php' ? 'active fw-bold' : ''; ?>" href="manage_categories.php"><i class="fas fa-tags me-1"></i> Categories</a></li>
                <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_income.php' ? 'active fw-bold' : ''; ?>" href="manage_income.php"><i class="fas fa-hand-holding-usd me-1"></i> Income</a></li>
                <li class="nav-item"><a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_goals.php' ? 'active fw-bold' : ''; ?>" href="manage_goals.php"><i class="fas fa-bullseye me-1"></i> Financial Goals</a></li>
            </ul>
            <div class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php
                        $profilePic = 'assets/image.png';
                        if (isset($_SESSION['user_id'])) {
                            $userId = $_SESSION['user_id'];
                            $conn = getDbConnection();
                            $sql = "SELECT profilePicture FROM users WHERE userId = ?";
                            $stmt = $conn->prepare($sql);
                            if ($stmt) {
                                $stmt->bind_param("i", $userId);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                if ($result->num_rows == 1) {
                                    $row = $result->fetch_assoc();
                                    if (!empty($row['profilePicture']) && file_exists('uploads/profile_pictures/' . $row['profilePicture'])) {
                                        $profilePic = 'uploads/profile_pictures/' . $row['profilePicture'];
                                    }
                                }
                                $stmt->close();
                            }
                            $conn->close();
                        }
                        ?>
                        <img src="<?php echo $profilePic; ?>" alt="Profile" class="rounded-circle me-2 profile-img" width="32" height="32" style="object-fit: cover;">
                        <span><?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'User'; ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </li>
            </div>
        </div>
    </div>
</nav>
