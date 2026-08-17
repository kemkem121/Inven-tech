<?php
session_start();
include "db.php";
include "sidebar.php";
include "config.php"; // Include config for passcode

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if(!$id) {
    header("Location: products.php");
    exit();
}

// Get product details
$stmt = mysqli_prepare($conn, "SELECT p.*, c.category_name, s.supplier_name 
                               FROM products p
                               LEFT JOIN categories c ON p.category_id = c.category_id
                               LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
                               WHERE p.product_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$row) {
    header("Location: products.php");
    exit();
}

$error = '';
$success = '';

if(isset($_POST['update'])){
    // First verify passcode
    $passcode = $_POST['passcode'] ?? '';
    if($passcode !== PRODUCT_PASSCODE) {
        $error = "Invalid passcode! Please enter the correct passcode to update this product.";
    } else {
        // Continue with update process
        $name = trim($_POST['product_name']);
        $brand = trim($_POST['brand']);
        $category = filter_input(INPUT_POST, 'category', FILTER_VALIDATE_INT);
        $supplier = filter_input(INPUT_POST, 'supplier', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
        $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
        $current_image = $row['product_image'];
        
        // Handle image upload
        if(isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_name = $_FILES['product_image']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if(in_array($file_ext, $allowed)) {
                $new_name = uniqid('prod_') . '.' . $file_ext;
                $upload_dir = 'uploads/';
                
                if(move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_dir . $new_name)) {
                    // Delete old image if exists
                    if(!empty($current_image) && file_exists($upload_dir . $current_image)) {
                        unlink($upload_dir . $current_image);
                    }
                    $current_image = $new_name;
                }
            }
        }
        
        // Check for remove image checkbox
        if(isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
            if(!empty($current_image) && file_exists('uploads/' . $current_image)) {
                unlink('uploads/' . $current_image);
            }
            $current_image = null;
        }
        
        // Validate inputs
        $errors = [];
        if(empty($name)) $errors[] = "Product name is required";
        if(empty($brand)) $errors[] = "Brand is required";
        if(!$category || $category <= 0) $errors[] = "Please select a valid category";
        if(!$supplier || $supplier <= 0) $errors[] = "Please select a valid supplier";
        if(!$quantity || $quantity < 0) $errors[] = "Quantity must be a positive number";
        if(!$price || $price < 0) $errors[] = "Price must be a positive number";
        
        if(empty($errors)){
            $update_stmt = mysqli_prepare($conn, "UPDATE products SET 
                product_name = ?, brand = ?, category_id = ?, supplier_id = ?, quantity = ?, price = ?, product_image = ? 
                WHERE product_id = ?");
            mysqli_stmt_bind_param($update_stmt, "ssiiidsi", $name, $brand, $category, $supplier, $quantity, $price, $current_image, $id);
            
            if(mysqli_stmt_execute($update_stmt)){
                $_SESSION['success'] = "Product updated successfully!";
                header("Location: products.php");
                exit();
            } else {
                $error = "Error: " . mysqli_error($conn);
            }
            mysqli_stmt_close($update_stmt);
        } else {
            $error = implode("<br>", $errors);
        }
    }
}

// Get categories and suppliers for dropdowns
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");
$suppliers = mysqli_query($conn, "SELECT * FROM suppliers ORDER BY supplier_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .error { color: #f87171; background: rgba(239,68,68,0.12); padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        label { font-weight: bold; display: block; margin-bottom: 5px; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 8px; border: 1px solid #2a3441; border-radius: 4px; box-sizing: border-box; }
        button { padding: 10px 20px; margin-right: 10px; }
        .btn-primary { background: #2dd4bf; color: white; border: none; cursor: pointer; }
        .btn-secondary { background: #475569; color: white; text-decoration: none; display: inline-block; padding: 10px 20px; border-radius: 3px; }
        .passcode-section {
            background: rgba(245,158,11,0.12);
            border: 1px solid #f59e0b;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .passcode-section label {
            color: #fbbf24;
            font-weight: bold;
        }
        .passcode-input {
            border: 2px solid #f59e0b !important;
        }
    </style>
</head>
<body>
    <div class="content">
        <h2>Edit Product: <?php echo htmlspecialchars($row['product_name']); ?></h2>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <!-- Passcode Section - Required for update -->
            <div class="passcode-section">
                <label>🔒 Enter Passcode to Update</label>
                <input type="password" name="passcode" class="passcode-input" placeholder="Enter product update passcode" required>
                <small style="color: #fbbf24; display: block; margin-top: 5px;">Passcode is required to update product details</small>
            </div>
            
            <div class="form-group">
                <label>Product Name *</label>
                <input type="text" name="product_name" required 
                       value="<?php echo htmlspecialchars($row['product_name']); ?>">
            </div>
            
            <div class="form-group">
                <label>Brand *</label>
                <input type="text" name="brand" required
                       value="<?php echo htmlspecialchars($row['brand']); ?>">
            </div>
            
            <div class="form-group">
                <label>Category *</label>
                <select name="category" required>
                    <option value="">-- Select Category --</option>
                    <?php 
                    mysqli_data_seek($categories, 0);
                    while($cat = mysqli_fetch_assoc($categories)): 
                        $selected = ($cat['category_id'] == $row['category_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Product Image</label>
                <?php if(!empty($row['product_image'])): ?>
                    <div style="margin-bottom: 10px;">
                        <img src="uploads/<?php echo htmlspecialchars($row['product_image']); ?>" 
                             style="max-width: 150px; max-height: 150px; border-radius: 8px;">
                        <br>
                        <small>
                            <input type="checkbox" name="remove_image" id="remove_image">
                            <label for="remove_image">Remove current image</label>
                        </small>
                    </div>
                <?php endif; ?>
                <input type="file" name="product_image" accept="image/*" onchange="previewImage(this)" style="padding: 10px;">
                <div id="imagePreview" style="margin-top: 10px;"></div>
                <small style="color: #94a3b8;">Allowed: JPG, PNG, GIF, WebP (Max: 5MB)</small>
            </div>
            
            <div class="form-group">
                <label>Supplier *</label>
                <select name="supplier" required>
                    <option value="">-- Select Supplier --</option>
                    <?php 
                    mysqli_data_seek($suppliers, 0);
                    while($sup = mysqli_fetch_assoc($suppliers)): 
                        $selected = ($sup['supplier_id'] == $row['supplier_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $sup['supplier_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($sup['supplier_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Quantity *</label>
                <input type="number" name="quantity" min="0" required
                       value="<?php echo $row['quantity']; ?>">
            </div>
            
            <div class="form-group">
                <label>Price *</label>
                <input type="number" step="0.01" min="0" name="price" required
                       value="<?php echo $row['price']; ?>">
            </div>
            
            <button type="submit" name="update" class="btn-primary">Update Product</button>
            <a href="products.php" class="btn-secondary">Cancel</a>
        </form>
    </div>
    
    <script>
    function previewImage(input) {
        const preview = document.getElementById('imagePreview');
        preview.innerHTML = '';
        if(input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" style="max-width: 200px; max-height: 200px; border-radius: 8px; object-fit: cover;">`;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    </script>
</body>
</html>