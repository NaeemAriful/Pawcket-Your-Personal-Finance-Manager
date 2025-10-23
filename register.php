<?php
require_once 'config.php';
require_once 'functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$username = $password = $confirm_password = $email = "";
$username_err = $password_err = $confirm_password_err = $email_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = getDbConnection();
    
    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter a username.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', trim($_POST["username"]))) {
        $username_err = "Username can only contain letters, numbers, and underscores.";
    } else {
        $sql = "SELECT userId FROM users WHERE username = ?";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_username);
            $param_username = trim($_POST["username"]);
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $username_err = "This username is already taken.";
                } else {
                    $username = sanitizeInput($_POST["username"]);
                }
            } else {
                $username_err = "Oops! Something went wrong. Please try again later.";
            }
            
            $stmt->close();
        }
    }
    
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter an email.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
    } else {
        $sql = "SELECT userId FROM users WHERE email = ?";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("s", $param_email);
            $param_email = trim($_POST["email"]);
            
            if ($stmt->execute()) {
                $stmt->store_result();
                
                if ($stmt->num_rows == 1) {
                    $email_err = "This email is already registered.";
                } else {
                    $email = sanitizeInput($_POST["email"]);
                }
            } else {
                $email_err = "Oops! Something went wrong. Please try again later.";
            }
            
            $stmt->close();
        }
    }
    
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter a password.";     
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "Password must have at least 6 characters.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm password.";     
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Password did not match.";
        }
    }
    
    if (empty($username_err) && empty($password_err) && empty($confirm_password_err) && empty($email_err)) {
        
        $sql = "INSERT INTO users (username, password, email) VALUES (?, ?, ?)";
         
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sss", $param_username, $param_password, $param_email);
            
            $param_username = $username;
            $param_password = password_hash($password, PASSWORD_DEFAULT);
            $param_email = $email;
            
            if ($stmt->execute()) {
                $userId = $conn->insert_id;
                
                $defaultCategories = [
                    ['Food & Dining', '#FF5252'],
                    ['Transportation', '#448AFF'],
                    ['Housing', '#69F0AE'],
                    ['Entertainment', '#FFAB40'],
                    ['Shopping', '#E040FB'],
                    ['Utilities', '#B0BEC5'],
                    ['Healthcare', '#FF6E40'],
                    ['Personal', '#7C4DFF']
                ];
                
                $categoryInsertSql = "INSERT INTO categories (userId, name, color) VALUES (?, ?, ?)";
                $categoryStmt = $conn->prepare($categoryInsertSql);
                
                if ($categoryStmt) {
                    $categoryStmt->bind_param("iss", $userId, $categoryName, $categoryColor);
                    
                    foreach ($defaultCategories as $category) {
                        $categoryName = $category[0];
                        $categoryColor = $category[1];
                        $categoryStmt->execute();
                    }
                    
                    $categoryStmt->close();
                }
                
                if (session_status() == PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['success_msg'] = "Account created successfully! You can now log in.";
                header("location: login.php");
                exit;
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            
            $stmt->close();
        }
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Register - Finman</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <?php include 'auth-navbar.php'; ?>

    <div class="auth-content-wrapper">
        <div class="auth-welcome-section text-center">
            <h1 class="auth-welcome-title">Join Us Today!</h1>
            <p class="auth-welcome-text">Create an account to start tracking your expenses and managing your finances with ease</p>
        </div>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="auth-form-section">
            <h2 class="auth-form-title text-center">Register</h2>
            <p class="auth-form-subtitle text-center">Create your account</p>

            <div class="mb-3">
                <input type="text" name="username" id="username" class="form-control auth-form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $username; ?>" placeholder="Username">
                <?php if(!empty($username_err)): ?>
                    <div class="invalid-feedback"><?php echo $username_err; ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <input type="email" name="email" id="email" class="form-control auth-form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>" placeholder="Email">
                <?php if(!empty($email_err)): ?>
                    <div class="invalid-feedback"><?php echo $email_err; ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <input type="password" name="password" id="password" class="form-control auth-form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" placeholder="Password">
                <?php if(!empty($password_err)): ?>
                    <div class="invalid-feedback"><?php echo $password_err; ?></div>
                <?php else: ?>
                    <div class="form-text small">Password must be at least 6 characters long.</div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control auth-form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" placeholder="Confirm Password">
                <?php if(!empty($confirm_password_err)): ?>
                    <div class="invalid-feedback"><?php echo $confirm_password_err; ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <button type="submit" class="btn auth-btn w-100">SIGN UP</button>
            </div>

            <div class="auth-link text-center">
                <p>Already have an account? <a href="login.php">Sign In</a></p>
            </div>
        </form>
    </div>

    <footer class="auth-footer">
        &copy; <?php echo date('Y'); ?> Pawcket  Less Stress, More Paw-sperity 🐾 | Version CR7
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
