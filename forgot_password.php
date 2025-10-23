<?php
require_once 'config.php';
require_once 'functions.php';

$email = "";
$email_err = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty(trim($_POST['email']))) {
        $email_err = 'Please enter your email address';
    } elseif (!filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL)) {
        $email_err = 'Please enter a valid email address';
    } else {
        $email = sanitizeInput($_POST['email']);
        $success = 'If your email exists in our system, you will receive password reset instructions shortly';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Forgot Password - Pawcket</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">
    <?php include 'auth-navbar.php'; ?>
    
    <div class="auth-content-wrapper">
        <div class="auth-main-container">
            <div class="auth-container">
                    <h1 class="auth-welcome-title">Reset Password</h1>
                    <p class="auth-welcome-text">Enter your email address and we'll send you instructions to reset your password</p>
                </div>
                
                    <p class="auth-form-subtitle">We'll help you get back into your account</p>
                    
                    <?php if (!empty($email_err)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $email_err; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                        <div class="mb-3">
                            <input type="email" class="auth-form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" id="email" name="email" placeholder="Email Address" value="<?php echo $email; ?>">
                            <?php if (!empty($email_err)): ?>
                                <div class="text-danger mt-1 small"><i class="fas fa-exclamation-circle me-1"></i><?php echo $email_err; ?></div>
                            <?php endif; ?>
                            <div class="form-text">We'll send you instructions to reset your password.</div>
                        </div>
                        
                        <div class="mb-3">
                            <button type="submit" class="btn auth-btn w-100">
                                RESET PASSWORD
                            </button>
                        </div>
                        
                        <div class="auth-link">
                            <p>Remember your password? <a href="login.php">Sign In</a></p>
                            <p>Don't have an account? <a href="register.php">Sign Up</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="auth-footer">
        <div class="container">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> Pawcket Less Stress, More Paw-sperity 🐾 | Version CR7.</p>
        </div>
    </footer>
    
</body>
</html>