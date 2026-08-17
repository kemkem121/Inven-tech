<?php
session_start();
include "db.php";
include "sidebar.php";

// Check if user is logged in and is admin
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Only admins can reset passwords (optional - uncomment if you have role in session)
// if($_SESSION['role'] != 'admin') {
//     header("Location: dashboard.php");
//     exit();
// }

$error = '';
$success = '';

// Handle password reset
if(isset($_POST['reset'])){
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if(!$user_id || $user_id <= 0) {
        $errors[] = "Invalid user ID";
    }
    
    if(empty($new_password)) {
        $errors[] = "Password is required";
    } elseif(strlen($new_password) < 4) {
        $errors[] = "Password must be at least 4 characters";
    }
    
    if($new_password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if(empty($errors)) {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password - using 'id' as the column name (not 'user_id')
        $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
        
        if(mysqli_stmt_execute($stmt)){
            $success = "Password reset successfully!";
            
            // Optional: Log the password reset action
            error_log("Password reset for user ID: $user_id by " . $_SESSION['user']);
        } else {
            $error = "Error resetting password: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = implode("<br>", $errors);
    }
}

// Get user info - using 'id' as the column name
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if(!$id) {
    $_SESSION['error'] = "Invalid user ID";
    header("Location: add_user.php");
    exit();
}

// Fetch user details
$stmt = mysqli_prepare($conn, "SELECT id, username, role FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$user) {
    $_SESSION['error'] = "User not found";
    header("Location: add_user.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .reset-container {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .reset-card {
            background: #141b26;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
        }
        
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .reset-header .icon {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        .reset-header h2 {
            font-size: 24px;
            color: #e2e8f0;
            margin-bottom: 8px;
        }
        
        .reset-header p {
            color: #94a3b8;
            font-size: 14px;
        }
        
        .user-info {
            background: #141b26;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .user-info .username {
            font-size: 18px;
            font-weight: 600;
            color: #e2e8f0;
        }
        
        .user-info .role {
            font-size: 13px;
            color: #2dd4bf;
            margin-top: 5px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #cbd5e1;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #2a3441;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #2dd4bf;
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.1);
        }
        
        .password-strength {
            font-size: 12px;
            margin-top: 5px;
            color: #94a3b8;
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .btn-reset {
            flex: 1;
            background: linear-gradient(135deg, #2dd4bf 0%, #0f766e 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 212, 191, 0.4);
        }
        
        .btn-cancel {
            flex: 1;
            background: #2a3441;
            color: #94a3b8;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #334155;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            animation: slideIn 0.3s ease;
        }
        
        .alert-success {
            background: rgba(16,185,129,0.12);
            color: #34d399;
            border-left: 4px solid #10b981;
        }
        
        .alert-error {
            background: rgba(239,68,68,0.12);
            color: #f87171;
            border-left: 4px solid #ef4444;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="reset-container">
            <div class="reset-card">
                <div class="reset-header">
                    <div class="icon">🔑</div>
                    <h2>Reset Password</h2>
                    <p>Set a new password for the user</p>
                </div>
                
                <div class="user-info">
                    <div class="username"><?php echo htmlspecialchars($user['username']); ?></div>
                    <div class="role">Role: <?php echo ucfirst($user['role']); ?></div>
                </div>
                
                <?php if(!empty($success)): ?>
                    <div class="alert alert-success">
                        ✓ <?php echo $success; ?>
                    </div>
                    <script>
                        setTimeout(function() {
                            window.location.href = 'add_user.php';
                        }, 2000);
                    </script>
                <?php endif; ?>
                
                <?php if(!empty($error)): ?>
                    <div class="alert alert-error">
                        ⚠ <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                    
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" id="new_password" required minlength="4">
                        <div class="password-strength" id="passwordStrength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                    </div>
                    
                    <div class="button-group">
                        <button type="submit" name="reset" class="btn-reset">Reset Password</button>
                        <a href="add_user.php" class="btn-cancel">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Password strength indicator
        const passwordInput = document.getElementById('new_password');
        const strengthIndicator = document.getElementById('passwordStrength');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = '';
            
            if(password.length === 0) {
                strength = '';
            } else if(password.length < 4) {
                strength = '⚠️ Too short (min. 4 characters)';
                strengthIndicator.style.color = '#ef4444';
            } else if(password.length < 6) {
                strength = '✓ Weak';
                strengthIndicator.style.color = '#f59e0b';
            } else if(password.length < 8) {
                strength = '✓✓ Moderate';
                strengthIndicator.style.color = '#10b981';
            } else {
                strength = '✓✓✓ Strong';
                strengthIndicator.style.color = '#10b981';
            }
            
            strengthIndicator.textContent = strength;
        });
        
        // Password confirmation validation
        const confirmInput = document.getElementById('confirm_password');
        const form = document.querySelector('form');
        
        form.addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            
            if(password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if(password.length < 4) {
                e.preventDefault();
                alert('Password must be at least 4 characters long!');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>