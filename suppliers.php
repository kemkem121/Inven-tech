<?php
include "db.php";
include "sidebar.php";

// Handle Add Supplier
if(isset($_POST['save'])){
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if(!empty($name)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO suppliers(supplier_name, contact, email, address) VALUES(?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $name, $contact, $email, $address);
        
        if(mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Supplier added successfully!";
        } else {
            $_SESSION['error'] = "Error adding supplier: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
    
    header("Location: suppliers.php");
    exit();
}

// Handle Delete Supplier
if(isset($_GET['delete'])){
    $id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);
    
    if($id) {
        // Check if supplier is used in products
        $check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM products WHERE supplier_id = ?");
        mysqli_stmt_bind_param($check_stmt, "i", $id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $product_count = mysqli_fetch_assoc($check_result)['count'];
        mysqli_stmt_close($check_stmt);
        
        if($product_count > 0) {
            $_SESSION['error'] = "Cannot delete supplier: They supply $product_count product(s)";
        } else {
            $delete_stmt = mysqli_prepare($conn, "DELETE FROM suppliers WHERE supplier_id = ?");
            mysqli_stmt_bind_param($delete_stmt, "i", $id);
            
            if(mysqli_stmt_execute($delete_stmt)) {
                $_SESSION['success'] = "Supplier deleted successfully!";
            } else {
                $_SESSION['error'] = "Error deleting supplier: " . mysqli_error($conn);
            }
            mysqli_stmt_close($delete_stmt);
        }
    }
    
    header("Location: suppliers.php");
    exit();
}

// Pagination settings
$records_per_page = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get total records
$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM suppliers");
$total_records = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get suppliers with product count
$query = "SELECT s.*, COUNT(p.product_id) as product_count 
          FROM suppliers s 
          LEFT JOIN products p ON s.supplier_id = p.supplier_id 
          GROUP BY s.supplier_id 
          ORDER BY s.supplier_name 
          LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $records_per_page, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppliers - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .suppliers-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-section h2 {
            font-size: 28px;
            font-weight: 600;
            color: Supplier;
            margin: 0;
        }

        /* Add Supplier Modal Button */
        .add-supplier-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .add-supplier-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            position: relative;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .close-modal {
            position: absolute;
            right: 25px;
            top: 20px;
            font-size: 28px;
            cursor: pointer;
            color: #7f8c8d;
            transition: color 0.3s;
        }

        .close-modal:hover {
            color: #dc2626;
        }

        .modal h3 {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
        }

        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Suppliers Grid */
        .suppliers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .supplier-card {

            background: #141b26;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            
            color: white;

        }

        .supplier-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(45, 212, 191, 0.3);
        }

        .supplier-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .supplier-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: rgba(49, 233, 208, 0.3);
        }

        .supplier-title {
            flex: 1;
        }

        .supplier-name {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .supplier-id {
            font-size: 12px;
            color: #7f8c8d;
            background: #141b26;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .supplier-details {
            margin: 15px 0;
            padding: 15px 0;
            border-top: 1px solid #141b26;
            border-bottom: 1px solid #141b26;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #4a5568;
            font-size: 14px;
        }

        .detail-item:last-child {
            margin-bottom: 0;
        }

        .detail-icon {
            width: 30px;
            height: 30px;
            background: #2c3e50;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .product-badge {
            display: inline-block;
            background: #2c3e50;;
            color: #2e7d32;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }

        .supplier-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
        }

        .supplier-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .edit-btn {
            background: #2c3e50;;
            color: #0369a1;
        }

        .edit-btn:hover {
            background: #0284c7;
            color: white;
        }

        .delete-btn {
            background: #2c3e50;;
            color: #991b1b;
        }

        .delete-btn:hover {
            background: #dc2626;
            color: white;
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .pagination {
            display: flex;
            gap: 5px;
        }

        .page-item {
            padding: 8px 14px;
            border-radius: 8px;
            background: white;
            color: #4a5568;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }

        .page-item:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .page-item.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        /* Search Bar */
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .search-bar input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-bar button {
            padding: 12px 25px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .search-bar button:hover {
            background: #1e2b37;
        }

        @media (max-width: 768px) {
            .suppliers-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="suppliers-container">
            <!-- Header -->
            <div class="header-section">
                <h2> Suppliers</h2>
                <button class="add-supplier-btn" onclick="openModal()">
                    <span>+</span> Add New Supplier
                </button>
            </div>

            <!-- Messages -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-error" style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Search Bar -->
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Search suppliers by name, contact, or email...">
                <button onclick="searchSuppliers()">🔍 Search</button>
            </div>

            <!-- Suppliers Grid -->
            <div class="suppliers-grid" id="suppliersGrid">
                <?php if(mysqli_num_rows($result) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                        <div class="supplier-card">
                            <div class="supplier-header">
                                <div class="supplier-avatar">
                                    <?php
                                    $first_letter = strtoupper(substr($row['supplier_name'], 0, 1));
                                    echo $first_letter;
                                    ?>
                                </div>
                                <div class="supplier-title">
                                    <div class="supplier-name"><?php echo htmlspecialchars($row['supplier_name']); ?></div>
                                    <span class="supplier-id">ID: #<?php echo str_pad($row['supplier_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                </div>
                            </div>
                            
                            <div class="supplier-details">
                                <?php if(!empty($row['contact'])): ?>
                                <div class="detail-item">
                                    <div class="detail-icon">📞</div>
                                    <span><?php echo htmlspecialchars($row['contact']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($row['email'])): ?>
                                <div class="detail-item">
                                    <div class="detail-icon">✉️</div>
                                    <span><?php echo htmlspecialchars($row['email']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($row['address'])): ?>
                                <div class="detail-item">
                                    <div class="detail-icon">📍</div>
                                    <span><?php echo htmlspecialchars($row['address']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="supplier-footer">
                                <span class="product-badge">
                                    📦 <?php echo $row['product_count']; ?> Products
                                </span>
                                
                                <div class="supplier-actions">
                                    <a href="edit_supplier.php?id=<?php echo $row['supplier_id']; ?>" class="action-btn edit-btn">
                                        ✏️
                                    </a>
                                    <a href="?delete=<?php echo $row['supplier_id']; ?>" 
                                       class="action-btn delete-btn"
                                       onclick="return confirm('Are you sure you want to delete this supplier?')">
                                        🗑️
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 60px; background: white; border-radius: 16px;">
                        <div style="font-size: 48px; margin-bottom: 20px;">🤝</div>
                        <h3 style="color: #2c3e50; margin-bottom: 10px;">No Suppliers Found</h3>
                        <p style="color: #7f8c8d;">Add your first supplier to get started</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination-container">
                <div>
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> entries
                </div>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>" class="page-item">← Prev</a>
                    <?php endif; ?>
                    
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == $page): ?>
                            <span class="page-item active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>" class="page-item"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="?page=<?php echo $page+1; ?>" class="page-item">Next →</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Supplier Modal -->
    <div id="supplierModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3>➕ Add New Supplier</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label>Supplier Name *</label>
                    <input type="text" name="name" required placeholder="Enter supplier name">
                </div>
                
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="contact" placeholder="e.g., +1 234 567 890">
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="supplier@example.com">
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" placeholder="Enter supplier address"></textarea>
                </div>
                
                <button type="submit" name="save" class="submit-btn">Add Supplier</button>
            </form>
        </div>
    </div>

    <script>
    // Modal functions
    function openModal() {
        document.getElementById('supplierModal').style.display = 'block';
    }
    
    function closeModal() {
        document.getElementById('supplierModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        var modal = document.getElementById('supplierModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    
    // Search functionality
    function searchSuppliers() {
        var input = document.getElementById('searchInput');
        var filter = input.value.toLowerCase();
        var cards = document.getElementsByClassName('supplier-card');
        
        for (var i = 0; i < cards.length; i++) {
            var card = cards[i];
            var name = card.querySelector('.supplier-name').textContent.toLowerCase();
            var details = card.querySelector('.supplier-details').textContent.toLowerCase();
            
            if (name.includes(filter) || details.includes(filter)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        }
    }
    
    // Trigger search on enter key
    document.getElementById('searchInput').addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            searchSuppliers();
        }
    });
    </script>
</body>
</html><?php
include "db.php";
include "sidebar.php";

// Handle Add Supplier
if(isset($_POST['save'])){
    $name = trim($_POST['name']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if(!empty($name)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO suppliers(supplier_name, contact, email, address) VALUES(?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $name, $contact, $email, $address);
        
        if(mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Supplier added successfully!";
        } else {
            $_SESSION['error'] = "Error adding supplier: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
    
    header("Location: suppliers.php");
    exit();
}

// Handle Delete Supplier
if(isset($_GET['delete'])){
    $id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);
    
    if($id) {
        // Check if supplier is used in products
        $check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM products WHERE supplier_id = ?");
        mysqli_stmt_bind_param($check_stmt, "i", $id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $product_count = mysqli_fetch_assoc($check_result)['count'];
        mysqli_stmt_close($check_stmt);
        
        if($product_count > 0) {
            $_SESSION['error'] = "Cannot delete supplier: They supply $product_count product(s)";
        } else {
            $delete_stmt = mysqli_prepare($conn, "DELETE FROM suppliers WHERE supplier_id = ?");
            mysqli_stmt_bind_param($delete_stmt, "i", $id);
            
            if(mysqli_stmt_execute($delete_stmt)) {
                $_SESSION['success'] = "Supplier deleted successfully!";
            } else {
                $_SESSION['error'] = "Error deleting supplier: " . mysqli_error($conn);
            }
            mysqli_stmt_close($delete_stmt);
        }
    }
    
    header("Location: suppliers.php");
    exit();
}

// Pagination settings
$records_per_page = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get total records
$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM suppliers");
$total_records = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get suppliers with product count
$query = "SELECT s.*, COUNT(p.product_id) as product_count 
          FROM suppliers s 
          LEFT JOIN products p ON s.supplier_id = p.supplier_id 
          GROUP BY s.supplier_id 
          ORDER BY s.supplier_name 
          LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $records_per_page, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppliers - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .suppliers-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-section h2 {
            font-size: 28px;
            font-weight: 600;
            color: #e0f2fe;
            margin: 0;
        }

        /* Add Supplier Modal Button */
        .add-supplier-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .add-supplier-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            position: relative;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .close-modal {
            position: absolute;
            right: 25px;
            top: 20px;
            font-size: 28px;
            cursor: pointer;
            color: #7f8c8d;
            transition: color 0.3s;
        }

        .close-modal:hover {
            color: #dc2626;
        }

        .modal h3 {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
        }

        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Suppliers Grid */
        .suppliers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .supplier-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            border: 1px solid #f0f0f0;
            position: relative;
            overflow: hidden;
        }

        .supplier-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .supplier-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .supplier-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #667eea;
        }

        .supplier-title {
            flex: 1;
        }

        .supplier-name {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .supplier-id {
            font-size: 12px;
            color: #7f8c8d;
            background: #f8f9fa;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .supplier-details {
            margin: 15px 0;
            padding: 15px 0;
            border-top: 1px solid #f0f0f0;
            border-bottom: 1px solid #f0f0f0;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #4a5568;
            font-size: 14px;
        }

        .detail-item:last-child {
            margin-bottom: 0;
        }

        .detail-icon {
            width: 30px;
            height: 30px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .product-badge {
            display: inline-block;
            background: #e8f5e9;
            color: #2e7d32;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }

        .supplier-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
        }

        .supplier-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .edit-btn {
            background: #e0f2fe;
            color: #0369a1;
        }

        .edit-btn:hover {
            background: #0284c7;
            color: white;
        }

        .delete-btn {
            background: #fee2e2;
            color: #991b1b;
        }

        .delete-btn:hover {
            background: #dc2626;
            color: white;
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .pagination {
            display: flex;
            gap: 5px;
        }

        .page-item {
            padding: 8px 14px;
            border-radius: 8px;
            background: white;
            color: #4a5568;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }

        .page-item:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .page-item.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        /* Search Bar */
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .search-bar input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-bar button {
            padding: 12px 25px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .search-bar button:hover {
            background: #1e2b37;
        }

        @media (max-width: 768px) {
            .suppliers-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="suppliers-container">
            <!-- Header -->
            <div class="header-section">
                <h2> Suppliers</h2>
                <button class="add-supplier-btn" onclick="openModal()">
                    <span>+</span> Add New Supplier
                </button>
            </div>

            <!-- Messages -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-error" style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Search Bar -->
            <div class="search-bar">
                <input type="text" id="searchInput" placeholder="Search suppliers by name, contact, or email...">
                <button onclick="searchSuppliers()">🔍 Search</button>
            </div>

            <!-- Suppliers Grid -->
            <div class="suppliers-grid" id="suppliersGrid">
                <?php if(mysqli_num_rows($result) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                        <div class="supplier-card">
                            <div class="supplier-header">
                                <div class="supplier-avatar">
                                    <?php
                                    $first_letter = strtoupper(substr($row['supplier_name'], 0, 1));
                                    echo $first_letter;
                                    ?>
                                </div>
                                <div class="supplier-title">
                                    <div class="supplier-name"><?php echo htmlspecialchars($row['supplier_name']); ?></div>
                                    <span class="supplier-id">ID: #<?php echo str_pad($row['supplier_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                </div>
                            </div>
                            
                            <div class="supplier-details">
                                <?php if(!empty($row['contact'])): ?>
                                <div class="detail-item">
                                    <div class="detail-icon">📞</div>
                                    <span><?php echo htmlspecialchars($row['contact']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($row['email'])): ?>
                                <div class="detail-item">
                                    <div class="detail-icon">✉️</div>
                                    <span><?php echo htmlspecialchars($row['email']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($row['address'])): ?>
                                <div class="detail-item">
                                    <div class="detail-icon">📍</div>
                                    <span><?php echo htmlspecialchars($row['address']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="supplier-footer">
                                <span class="product-badge">
                                    📦 <?php echo $row['product_count']; ?> Products
                                </span>
                                
                                <div class="supplier-actions">
                                    <a href="edit_supplier.php?id=<?php echo $row['supplier_id']; ?>" class="action-btn edit-btn">
                                        ✏️
                                    </a>
                                    <a href="?delete=<?php echo $row['supplier_id']; ?>" 
                                       class="action-btn delete-btn"
                                       onclick="return confirm('Are you sure you want to delete this supplier?')">
                                        🗑️
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 60px; background: white; border-radius: 16px;">
                        <div style="font-size: 48px; margin-bottom: 20px;">🤝</div>
                        <h3 style="color: #2c3e50; margin-bottom: 10px;">No Suppliers Found</h3>
                        <p style="color: #7f8c8d;">Add your first supplier to get started</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination-container">
                <div>
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> entries
                </div>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>" class="page-item">← Prev</a>
                    <?php endif; ?>
                    
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == $page): ?>
                            <span class="page-item active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>" class="page-item"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="?page=<?php echo $page+1; ?>" class="page-item">Next →</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Supplier Modal -->
    <div id="supplierModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3>➕ Add New Supplier</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label>Supplier Name *</label>
                    <input type="text" name="name" required placeholder="Enter supplier name">
                </div>
                
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="contact" placeholder="e.g., +1 234 567 890">
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="supplier@example.com">
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" placeholder="Enter supplier address"></textarea>
                </div>
                
                <button type="submit" name="save" class="submit-btn">Add Supplier</button>
            </form>
        </div>
    </div>

    <script>
    // Modal functions
    function openModal() {
        document.getElementById('supplierModal').style.display = 'block';
    }
    
    function closeModal() {
        document.getElementById('supplierModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        var modal = document.getElementById('supplierModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    
    // Search functionality
    function searchSuppliers() {
        var input = document.getElementById('searchInput');
        var filter = input.value.toLowerCase();
        var cards = document.getElementsByClassName('supplier-card');
        
        for (var i = 0; i < cards.length; i++) {
            var card = cards[i];
            var name = card.querySelector('.supplier-name').textContent.toLowerCase();
            var details = card.querySelector('.supplier-details').textContent.toLowerCase();
            
            if (name.includes(filter) || details.includes(filter)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        }
    }
    
    // Trigger search on enter key
    document.getElementById('searchInput').addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            searchSuppliers();
        }
    });
    </script>
</body>
</html>