<?php
session_start();
include "db.php";

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // First, get the user by username only
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if(mysqli_num_rows($result) > 0){
        $row = mysqli_fetch_assoc($result);
        
        // Check password (handle both plain text and hashed)
        $password_valid = false;
        
        // Check if it's a hashed password
        if(password_verify($password, $row['password'])) {
            $password_valid = true;
        } 
        // Check plain text (for backward compatibility)
        elseif($password == $row['password']) {
            $password_valid = true;
            // Upgrade to hashed password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $update_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_stmt, "si", $hashed, $row['id']);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        }
        
        if($password_valid) {
            $_SESSION['user'] = $row['username'];
    $_SESSION['id'] = $row['id'];
    $_SESSION['role'] = $row['role'] ?? 'staff';
    $_SESSION['user_data'] = $row;
    
    // ALL users go to admin dashboard now
    header("Location: index.php");
    exit();
        } else {
            $error = "Invalid password";
        }
    } else {
        $error = "Username not found";
    }
    
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            background: radial-gradient(900px 480px at 50% 8%, rgba(45,212,191,0.16), transparent 65%), #070a10;
            font-family: 'Inter', sans-serif;
        }
        .login-container {
            background: #131a24;
            border: 1px solid #1e2733;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
            width: 100%;
            max-width: 380px;
        }
        .login-logo {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, #2dd4bf 0%, #0d9488 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #06201c;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 20px;
        }
        .login-container h2 {
            color: #f1f5f9;
            margin: 0 0 6px 0;
            font-size: 1.5rem;
        }
        .login-container .subtitle {
            color: #94a3b8;
            font-size: 13.5px;
            margin: 0 0 28px 0;
        }
        .login-container input {
            width: 100%;
            padding: 12px 16px;
            margin: 8px 0 18px 0;
            border: 1px solid #2a3441;
            background: #1c2530;
            color: #e2e8f0;
            border-radius: 10px;
            box-sizing: border-box;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s;
        }
        .login-container input::placeholder { color: #64748b; }
        .login-container input:focus {
            outline: none;
            border-color: #2dd4bf;
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.12);
        }
        .login-container button {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #2dd4bf 0%, #0d9488 100%);
            color: #06201c;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 6px;
        }
        .login-container button:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 22px rgba(45, 212, 191, 0.3);
        }
        .error {
            background: rgba(239,68,68,0.12);
            color: #f87171;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 13.5px;
            border-left: 3px solid #ef4444;
        }
        .form-group {
            margin-bottom: 4px;
        }
        .form-group label {
            display: block;
            margin-bottom: 4px;
            color: #cbd5e1;
            font-weight: 500;
            font-size: 13px;
        }
        .login-footnote {
            margin-top: 22px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">IT</div>
        <h2>Welcome back</h2>
        <p class="subtitle">Sign in to Inventech to manage your stock</p>

        <?php if(isset($error)): ?>
            <div class="error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required placeholder="Enter your username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password">
            </div>

            <button type="submit" name="login">Sign in</button>
        </form>

        <div class="login-footnote">Protected workspace · SSO available on request</div>
    </div>
</body>
</html>