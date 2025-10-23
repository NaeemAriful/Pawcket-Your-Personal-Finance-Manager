<?php
?>
<nav class="auth-navbar">
    <div class="auth-navbar-container">
        <a href="index.php" class="auth-navbar-brand">
            <width="30" height="30" viewBox="0 0 120 40" >
                <defs>
                    <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#6A11CB" />
                        <stop offset="100%" stop-color="#2575FC" />
                    </linearGradient>
                </defs>
                <a class="navbar-brand d-flex align-items-center" href="index.php">
                    <img src="assets/logo.png" alt="Logo" height="40" class="me-2">
                </a>
                <path d="M15 12h10M15 12v16M15 20h8" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M10 32l20 -20" stroke="rgba(255,255,255,0.3)" stroke-width="1" />
                <circle cx="25" cy="15" r="1.5" fill="white" opacity="0.8" />
            </svg>
        </a>
        <div class="auth-navbar-links">
            <?php 
            $current_page = basename($_SERVER['PHP_SELF']);
            ?>
            <a href="login.php" class="auth-navbar-link <?php echo $current_page == 'login.php' ? 'active' : ''; ?>">
                <i class="fas fa-sign-in-alt me-1"></i> <span>Login</span>
            </a>
            <a href="register.php" class="auth-navbar-link <?php echo $current_page == 'register.php' ? 'active' : ''; ?>">
                <i class="fas fa-user-plus me-1"></i> <span>Register</span>
            </a>
            <a href="forgot_password.php" class="auth-navbar-link <?php echo $current_page == 'forgot_password.php' ? 'active' : ''; ?>">
                <i class="fas fa-key me-1"></i> <span>Reset Password</span>
            </a>
            <a href="index.php" class="auth-navbar-link">
                <i class="fas fa-home me-1"></i> <span>Home</span>
            </a>
        </div>
    </div>
</nav>