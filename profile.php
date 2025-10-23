<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$username_err = $email = $current_password = $new_password = $confirm_password = "";
$email_err = $current_password_err = $new_password_err = $confirm_password_err = "";
$success_msg = $error_msg = "";
$profile_picture = "";

$conn = getDbConnection();
$sql = "SELECT email, profilePicture FROM users WHERE userId = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        $email = $row['email'];
        $profile_picture = $row['profilePicture'] ?? '';
    }
    $stmt->close();
} else {
    $error_msg = "Database error: " . $conn->error;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_account'])) {
        if (empty(trim($_POST["username"]))) {
            $username_err = "Please enter a username.";
        } else {
            $new_username = sanitizeInput(trim($_POST["username"]));
            $sql = "SELECT userId FROM users WHERE username = ? AND userId != ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("si", $new_username, $userId);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $username_err = "This username is already taken.";
                } else {
                    $username = $new_username;
                }
                $stmt->close();
            } else {
                $error_msg = "Database error: " . $conn->error;
            }
        }
        
        if (empty(trim($_POST["email"]))) {
            $email_err = "Please enter an email.";
        } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
            $email_err = "Please enter a valid email address.";
        } else {
            $new_email = sanitizeInput(trim($_POST["email"]));
            $sql = "SELECT userId FROM users WHERE email = ? AND userId != ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("si", $new_email, $userId);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $email_err = "This email is already registered.";
                } else {
                    $email = $new_email;
                }
                $stmt->close();
            } else {
                $error_msg = "Database error: " . $conn->error;
            }
        }
        
        $profile_picture_update = "";
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024;
            
            if (!in_array($_FILES['profile_picture']['type'], $allowed_types)) {
                $error_msg = "Only JPG, PNG, and GIF images are allowed.";
            } elseif ($_FILES['profile_picture']['size'] > $max_size) {
                $error_msg = "Image size should be less than 2MB.";
            } else {
                $upload_dir = 'uploads/profile_pictures/';
                
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $filename = $userId . '_' . time() . '.' . $file_extension;
                $target_file = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                    $profile_picture_update = $filename;
                    $profile_picture = $filename;
                } else {
                    $error_msg = "Error uploading profile picture.";
                }
            }
        }
        
        if (empty($username_err) && empty($email_err) && empty($error_msg)) {
            if (!empty($profile_picture_update)) {
                $sql = "UPDATE users SET username = ?, email = ?, profilePicture = ? WHERE userId = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("sssi", $username, $email, $profile_picture_update, $userId);
                    if ($stmt->execute()) {
                        $success_msg = "Account updated successfully!";
                        $_SESSION['username'] = $username;
                    } else {
                        $error_msg = "Error updating account.";
                    }
                    $stmt->close();
                } else {
                    $error_msg = "Database error: " . $conn->error;
                }
            } else {
                $sql = "UPDATE users SET username = ?, email = ? WHERE userId = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("ssi", $username, $email, $userId);
                    if ($stmt->execute()) {
                        $success_msg = "Account updated successfully!";
                        $_SESSION['username'] = $username;
                    } else {
                        $error_msg = "Error updating account.";
                    }
                    $stmt->close();
                } else {
                    $error_msg = "Database error: " . $conn->error;
                }
            }
        }
    } 
    elseif (isset($_POST['change_password'])) {
        if (empty(trim($_POST["current_password"]))) {
            $current_password_err = "Please enter your current password.";
        } else {
            $current_password = trim($_POST["current_password"]);
            
            $sql = "SELECT password FROM users WHERE userId = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows == 1) {
                    $row = $result->fetch_assoc();
                    if (!password_verify($current_password, $row['password'])) {
                        $current_password_err = "Current password is incorrect.";
                    }
                }
                $stmt->close();
            } else {
                $error_msg = "Database error: " . $conn->error;
            }
        }
        
        if (empty(trim($_POST["new_password"]))) {
            $new_password_err = "Please enter a new password.";     
        } elseif (strlen(trim($_POST["new_password"])) < 6) {
            $new_password_err = "Password must have at least 6 characters.";
        } else {
            $new_password = trim($_POST["new_password"]);
        }
        
        if (empty(trim($_POST["confirm_password"]))) {
            $confirm_password_err = "Please confirm password.";     
        } else {
            $confirm_password = trim($_POST["confirm_password"]);
            if (empty($new_password_err) && ($new_password != $confirm_password)) {
                $confirm_password_err = "Password did not match.";
            }
        }
        
        if (empty($current_password_err) && empty($new_password_err) && empty($confirm_password_err)) {
            $sql = "UPDATE users SET password = ? WHERE userId = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $param_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt->bind_param("si", $param_password, $userId);
                
                if ($stmt->execute()) {
                    $success_msg = "Password changed successfully!";
                } else {
                    $error_msg = "Error changing password.";
                }
                
                $stmt->close();
            } else {
                $error_msg = "Database error: " . $conn->error;
            }
        }
    }
}

$conn->close();
?>
<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Profile</title>
    <style>
        .profile-picture-container {
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
            position: relative;
        }
        .profile-picture {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #6200ee;
        }
        .profile-picture-edit {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #6200ee;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
        }
        #profile_picture_input {
            display: none;
        }
    </style>
</head>
<body>

    <div class="container mt-4">
        <?php 
        $pageTitle = "User Profile";
        $pageSubtitle = "Manage your account settings and preferences";
        include 'header.php'; 
        ?>
        
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Account Information</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                            <div class="profile-picture-container">
                                <img src="<?php echo !empty($profile_picture) && file_exists('uploads/profile_pictures/' . $profile_picture) ? 'uploads/profile_pictures/' . $profile_picture : 'assets/image.png'; ?>" alt="Profile Picture" class="profile-picture" id="profile_picture_preview">
                                <label for="profile_picture_input" class="profile-picture-edit">
                                    <i class="bi bi-pencil-fill"></i>
                                </label>
                                <input type="file" name="profile_picture" id="profile_picture_input" accept="image/*">
                            </div>
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" name="username" id="username"
                                       class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo $username; ?>">
                                <span class="invalid-feedback"><?php echo $username_err; ?></span>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" name="email" id="email"
                                       class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo $email; ?>">
                                <span class="invalid-feedback"><?php echo $email_err; ?></span>
                            </div>
                            <div class="d-grid">
                                <button type="submit" name="update_account" class="btn btn-primary">Update Account</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" name="current_password" id="current_password"
                                       class="form-control <?php echo (!empty($current_password_err)) ? 'is-invalid' : ''; ?>">
                                <span class="invalid-feedback"><?php echo $current_password_err; ?></span>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" name="new_password" id="new_password"
                                       class="form-control <?php echo (!empty($new_password_err)) ? 'is-invalid' : ''; ?>">
                                <span class="invalid-feedback"><?php echo $new_password_err; ?></span>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" id="confirm_password"
                                       class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>">
                                <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
                            </div>
                            <div class="d-grid">
                                <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('profile_picture_input').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('profile_picture_preview').src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>
<?php include 'footer.php'; ?>
