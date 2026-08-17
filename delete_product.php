<?php
session_start();
include "db.php";
include "config.php"; // Include config for passcode

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Check if passcode verification is needed
if(isset($_POST['verify_delete'])) {
    // Verify passcode
    $passcode = $_POST['passcode'] ?? '';
    
    if($passcode !== PRODUCT_PASSCODE) {
        $_SESSION['error'] = "Invalid passcode! Product deletion requires correct passcode.";
        header("Location: products.php");
        exit();
    }
    
    // Passcode verified, now proceed with deletion
    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    
    if($id) {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // First check if product exists
            $check_stmt = mysqli_prepare($conn, "SELECT product_id FROM products WHERE product_id = ?");
            mysqli_stmt_bind_param($check_stmt, "i", $id);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);
            
            if(mysqli_stmt_num_rows($check_stmt) > 0) {
                mysqli_stmt_close($check_stmt);
                
                // Delete related stock records first (if table exists)
                if(mysqli_query($conn, "SHOW TABLES LIKE 'stock'")->num_rows > 0) {
                    $delete_stock = mysqli_prepare($conn, "DELETE FROM stock WHERE product_id = ?");
                    mysqli_stmt_bind_param($delete_stock, "i", $id);
                    mysqli_stmt_execute($delete_stock);
                    mysqli_stmt_close($delete_stock);
                }
                
                // Delete the product
                $delete_stmt = mysqli_prepare($conn, "DELETE FROM products WHERE product_id = ?");
                mysqli_stmt_bind_param($delete_stmt, "i", $id);
                mysqli_stmt_execute($delete_stmt);
                mysqli_stmt_close($delete_stmt);
                
                mysqli_commit($conn);
                $_SESSION['success'] = "Product deleted successfully!";
            } else {
                $_SESSION['error'] = "Product not found!";
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['error'] = "Error deleting product: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Invalid product ID!";
    }
    
    header("Location: products.php");
    exit();
}

// Get the product ID from URL
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if(!$id) {
    $_SESSION['error'] = "Invalid product ID!";
    header("Location: products.php");
    exit();
}

// Get product details for confirmation
$stmt = mysqli_prepare($conn, "SELECT product_name, brand FROM products WHERE product_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$product) {
    $_SESSION['error'] = "Product not found!";
    header("Location: products.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Product - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .delete-container {
            max-width: 500px;
            margin: 50px auto;
            background: #141b26;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
        }
        
        .delete-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .delete-header .icon {
            font-size: 64px;
            color: #ef4444;
            margin-bottom: 15px;
        }
        
        .delete-header h2 {
            color: #ef4444;
        }
        
        .delete-header p {
            color: #475569;
        }
        
        .product-info {
            background: #141b26;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .product-info h4 {
            margin: 5px 0;
            color: #e2e8f0;
        }
        
        .product-info .product-name {
            font-size: 18px;
            font-weight: 600;
            color: #e2e8f0;
        }
        
        .product-info .brand {
            color: #475569;
        }
        
        .passcode-section {
            background: rgba(245,158,11,0.12);
            border: 1px solid #f59e0b;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .passcode-section label {
            color: #fbbf24;
            font-weight: bold;
            display: block;
            margin-bottom: 8px;
        }
        
        .passcode-section input {
            width: 100%;
            padding: 10px;
            border: 2px solid #f59e0b;
            border-radius: 6px;
            font-size: 16px;
        }
        
        .passcode-section input:focus {
            outline: none;
            border-color: #d97706;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .btn-delete {
            flex: 1;
            background: #ef4444;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-delete:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            flex: 1;
            background: #475569;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #334155;
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="delete-container">
            <div class="delete-header">
                <div class="icon">⚠️</div>
                <h2>Delete Product</h2>
                <p>This action cannot be undone. Please verify the product and enter passcode to confirm.</p>
            </div>
            
            <div class="product-info">
                <div class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></div>
                <div class="brand">Brand: <?php echo htmlspecialchars($product['brand']); ?></div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="product_id" value="<?php echo $id; ?>">
                
                <div class="passcode-section">
                    <label>🔒 Enter Passcode to Delete</label>
                    <input type="password" name="passcode" placeholder="Enter deletion passcode" required>
                    <small style="color: #fbbf24; display: block; margin-top: 5px;">Passcode is required to delete this product</small>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="verify_delete" class="btn-delete">🗑️ Delete Product</button>
                    <a href="products.php" class="btn-cancel">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>