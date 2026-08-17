<?php
session_start();
include "db.php";
include "sidebar.php";

// Check if user is logged in
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if(isset($_POST['save'])){
    // Validate inputs
    $product_name = trim($_POST['product_name']);
    $brand = trim($_POST['brand']);
    $category = filter_input(INPUT_POST, 'category', FILTER_VALIDATE_INT);
    $supplier = filter_input(INPUT_POST, 'supplier', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    
    $errors = [];
    $product_image = '';
    
    if(empty($product_name)) $errors[] = "Product name is required";
    if(empty($brand)) $errors[] = "Brand is required";
    if(!$category || $category <= 0) $errors[] = "Please select a valid category";
    if(!$supplier || $supplier <= 0) $errors[] = "Please select a valid supplier";
    if(!$quantity || $quantity < 0) $errors[] = "Quantity must be a positive number";
    if(!$price || $price < 0) $errors[] = "Price must be a positive number";
    
    // Handle image upload
    if(isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_name = $_FILES['product_image']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $file_size = $_FILES['product_image']['size'];
        
        if(in_array($file_ext, $allowed)) {
            if($file_size <= 5 * 1024 * 1024) { // 5MB max
                $new_name = uniqid('prod_') . '.' . $file_ext;
                $upload_dir = 'uploads/';
                
                // Create uploads folder if it doesn't exist
                if(!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                if(move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_dir . $new_name)) {
                    $product_image = $new_name;
                } else {
                    $errors[] = "Failed to upload image. Please check folder permissions.";
                }
            } else {
                $errors[] = "Image file size must be less than 5MB";
            }
        } else {
            $errors[] = "Invalid file type. Allowed: " . implode(', ', $allowed);
        }
    }
    
    if(empty($errors)){
        // Update the INSERT query to include product_image
        $stmt = mysqli_prepare($conn, "INSERT INTO products (product_name, brand, category_id, supplier_id, quantity, price, product_image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssiiids", $product_name, $brand, $category, $supplier, $quantity, $price, $product_image);
        
        if(mysqli_stmt_execute($stmt)){
            $_SESSION['success'] = "Product added successfully!";
            header("Location: products.php");
            exit();
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .error { color: #f87171; background: rgba(239,68,68,0.12); padding: 10px; border-radius: 5px; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        label { font-weight: bold; display: block; margin-bottom: 5px; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 8px; border: 1px solid #2a3441; border-radius: 4px; box-sizing: border-box; }
        button { padding: 10px 20px; margin-right: 10px; }
        .btn-primary { background: #2dd4bf; color: white; border: none; cursor: pointer; }
        .btn-secondary { background: #475569; color: white; text-decoration: none; display: inline-block; padding: 10px 20px; border-radius: 3px; }
        .btn-primary:hover { background: #0d9488; }
        .btn-secondary:hover { background: #334155; }
    </style>
</head>
<body>
    <div class="content">
        <h2>Add New Product</h2>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- REMOVE the duplicate form opening and use this single form -->
<form method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
    <div class="form-group">
        <label>Product Name *</label>
        <input type="text" name="product_name" required 
               value="<?php echo isset($_POST['product_name']) ? htmlspecialchars($_POST['product_name']) : ''; ?>">
    </div>
    
    <div class="form-group">
        <label>Brand *</label>
        <input type="text" name="brand" required
               value="<?php echo isset($_POST['brand']) ? htmlspecialchars($_POST['brand']) : ''; ?>">
    </div>
    
    <div class="form-group">
        <label>Category *</label>
        <select name="category" required>
            <option value="">-- Select Category --</option>
            <?php
            $cat = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");
            while($row = mysqli_fetch_assoc($cat)) {
                $selected = (isset($_POST['category']) && $_POST['category'] == $row['category_id']) ? 'selected' : '';
                echo "<option value='".$row['category_id']."' $selected>".htmlspecialchars($row['category_name'])."</option>";
            }
            ?>
        </select>
    </div>
    
    <div class="form-group">
        <label>Product Image</label>
        <input type="file" name="product_image" accept="image/*" 
               onchange="previewImage(this)" style="padding: 10px;">
        <div id="imagePreview" style="margin-top: 10px;"></div>
        <small style="color: #94a3b8;">Allowed: JPG, PNG, GIF, WebP (Max: 5MB)</small>
    </div>
    
    <div class="form-group">
        <label>Supplier *</label>
        <select name="supplier" required>
            <option value="">-- Select Supplier --</option>
            <?php
            $sup = mysqli_query($conn, "SELECT * FROM suppliers ORDER BY supplier_name");
            while($row = mysqli_fetch_assoc($sup)) {
                $selected = (isset($_POST['supplier']) && $_POST['supplier'] == $row['supplier_id']) ? 'selected' : '';
                echo "<option value='".$row['supplier_id']."' $selected>".htmlspecialchars($row['supplier_name'])."</option>";
            }
            ?>
        </select>
    </div>
    
    <div class="form-group">
        <label>Quantity *</label>
        <input type="number" name="quantity" min="0" required
               value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : ''; ?>">
    </div>
    
    <div class="form-group">
        <label>Price *</label>
        <input type="number" step="0.01" min="0" name="price" required
               value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>">
    </div>
    
    <button type="submit" name="save" class="btn-primary">Add Product</button>
    <a href="products.php" class="btn-secondary">Cancel</a>
</form>
    </div>
    
    <script>
function validateForm() {
    var product = document.getElementsByName('product_name')[0].value.trim();
    var brand = document.getElementsByName('brand')[0].value.trim();
    var category = document.getElementsByName('category')[0].value;
    var supplier = document.getElementsByName('supplier')[0].value;
    var quantity = document.getElementsByName('quantity')[0].value;
    var price = document.getElementsByName('price')[0].value;
    
    if(product === '') {
        alert('Please enter product name');
        return false;
    }
    if(brand === '') {
        alert('Please enter brand');
        return false;
    }
    if(category === '') {
        alert('Please select a category');
        return false;
    }
    if(supplier === '') {
        alert('Please select a supplier');
        return false;
    }
    if(quantity === '' || quantity < 0) {
        alert('Please enter a valid quantity');
        return false;
    }
    if(price === '' || price < 0) {
        alert('Please enter a valid price');
        return false;
    }
    return true;
}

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