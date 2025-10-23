<?php
require_once 'config.php';
require_once 'functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$username = $password = "";
$username_err = $password_err = $login_err = "";
$is_email = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter username or email.";
    } else {
        $username = sanitizeInput($_POST["username"]);
        $is_email = filter_var($username, FILTER_VALIDATE_EMAIL);
    }
    
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    if (empty($username_err) && empty($password_err)) {
        $conn = getDbConnection();
        
        if ($is_email) {
            $sql = "SELECT userId, username, password FROM users WHERE email = ?";
        } else {
            $sql = "SELECT userId, username, password FROM users WHERE username = ?";
        }
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_username);
            $param_username = $username;
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($userId, $username, $hashed_password);
                    if ($stmt->fetch()) {
                        if (password_verify($password, $hashed_password)) {
                            if (session_status() == PHP_SESSION_NONE) {
                                session_start();
                            }
                            
                            $_SESSION["user_id"] = $userId;
                            $_SESSION["userId"] = $userId;
                            $_SESSION["username"] = $username;
                            
                            header("location: dashboard.php");
                            exit;
                        } else {
                            $login_err = "Invalid username or password.";
                        }
                    }
                } else {
                    $login_err = "Invalid username or password.";
                }
            } else {
                $login_err = "Oops! Something went wrong. Please try again later.";
            }
            
            $stmt->close();
        }
        
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>

    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <?php include 'auth-navbar.php'; ?>

    <div class="auth-content-wrapper">
        <div class="auth-welcome-section text-center">
            <h1 class="auth-welcome-title">Welcome Back!</h1>
            <p class="auth-welcome-text">Sign in with your username or email to access your account</p>
        </div>

        <?php 
        if(!empty($login_err)){
            echo '<div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>' . $login_err . '
                  </div>';
        }
        
        if(isset($_SESSION['success_msg']) && !empty($_SESSION['success_msg'])){
            echo '<div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>' . $_SESSION['success_msg'] . '
                  </div>';
            unset($_SESSION['success_msg']);
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="mb-3">
                <input type="text" class="form-control auth-form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" id="username" name="username" placeholder="Username or Email" value="<?php echo $username; ?>">
                <?php if (!empty($username_err)): ?>
                    <div class="invalid-feedback"><?php echo $username_err; ?></div>
                <?php endif; ?>
            </div>    

            <div class="mb-3">
                <input type="password" name="password" id="password" class="form-control auth-form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" placeholder="Password">
                <?php if(!empty($password_err)): ?>
                    <div class="invalid-feedback"><?php echo $password_err; ?></div>
                <?php endif; ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember-me" name="remember-me">
                    <label class="form-check-label" for="remember-me">Remember me</label>
                </div>
                <a href="forgot_password.php" class="text-decoration-none">Forgot Password?</a>
            </div>

            <div class="mb-3">
                <button type="submit" class="btn auth-btn w-100">SIGN IN</button>
            </div>

            <div class="auth-link">
                <p>Don't have an account? <a href="register.php">Sign Up</a></p>
            </div>
        </form>
    </div>

    <footer class="auth-footer">
        &copy; <?php echo date('Y'); ?>  Pawcket  Less Stress, More Paw-sperity 🐾 | Version CR7
    </footer>

  
</body>

</html>
