<?php
include "db.php";
include "sidebar.php";

// Handle Add Category
if(isset($_POST['save'])){
    $category = trim($_POST['category']);
    
    if(!empty($category)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO categories(category_name) VALUES(?)");
        mysqli_stmt_bind_param($stmt, "s", $category);
        
        if(mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Category added successfully!";
        } else {
            $_SESSION['error'] = "Error adding category: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
    
    header("Location: categories.php");
    exit();
}

// Handle Delete Category
if(isset($_GET['delete'])){
    $id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);
    
    if($id) {
        // Check if category is used in products
        $check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM products WHERE category_id = ?");
        mysqli_stmt_bind_param($check_stmt, "i", $id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $product_count = mysqli_fetch_assoc($check_result)['count'];
        mysqli_stmt_close($check_stmt);
        
        if($product_count > 0) {
            $_SESSION['error'] = "Cannot delete category: It is used by $product_count product(s)";
        } else {
            $delete_stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE category_id = ?");
            mysqli_stmt_bind_param($delete_stmt, "i", $id);
            
            if(mysqli_stmt_execute($delete_stmt)) {
                $_SESSION['success'] = "Category deleted successfully!";
            } else {
                $_SESSION['error'] = "Error deleting category: " . mysqli_error($conn);
            }
            mysqli_stmt_close($delete_stmt);
        }
    }
    
    header("Location: categories.php");
    exit();
}

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get total records
$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM categories");
$total_records = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get categories with product count
$query = "SELECT c.*, COUNT(p.product_id) as product_count 
          FROM categories c 
          LEFT JOIN products p ON c.category_id = p.category_id 
          GROUP BY c.category_id 
          ORDER BY c.category_name 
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
    <title>Categories - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .categories-container {
            max-width: 1000px;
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
            color: #e2e8f0;
            margin: 0;
        }

        .add-category-card {
            background: linear-gradient(135deg, #2dd4bf 0%, #0f766e 100%);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(45, 212, 191, 0.3);
            color: white;
        }

        .add-category-card h3 {
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .add-category-card .input-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .add-category-card input {
            flex: 1;
            min-width: 250px;
            padding: 15px 20px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            background: rgba(255, 255, 255, 0.9);
            transition: all 0.3s;
        }

        .add-category-card input:focus {
            outline: none;
            background: #141b26;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
        }

        .add-category-card button {
            background: #141b26;
            color: #2dd4bf;
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
        }

        .add-category-card button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
        }

        /* Categories Grid */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .category-card {
            background: #141b26;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35);
            transition: all 0.3s;
            border: 1px solid #1c2530;
            position: relative;
            overflow: hidden;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #2dd4bf, #0f766e);
        }

        .category-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #2dd4bf20 0%, #0f766e20 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .category-name {
            font-size: 18px;
            font-weight: 600;
            color: #e2e8f0;
            margin-bottom: 10px;
        }

        .category-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .product-count {
            background: #141b26;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            color: #94a3b8;
        }

        .product-count strong {
            color: #2dd4bf;
            font-size: 16px;
            margin-right: 4px;
        }

        .category-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            border-top: 1px solid #1c2530;
            padding-top: 15px;
        }

        .action-btn {
            padding: 8px 16px;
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
            background: rgba(45,212,191,0.12);
            color: #0f766e;
        }

        .edit-btn:hover {
            background: #2dd4bf;
            color: white;
        }

        .delete-btn {
            background: rgba(239,68,68,0.12);
            color: #f87171;
        }

        .delete-btn:hover {
            background: #ef4444;
            color: white;
        }

        /* Table View (Alternative) */
        .table-container {
            background: #141b26;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            margin-top: 20px;
        }

        .categories-table {
            width: 100%;
            border-collapse: collapse;
        }

        .categories-table th {
            background: #141b26;
            color: #e2e8f0;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 20px;
            text-align: left;
            border-bottom: 2px solid #2a3441;
        }

        .categories-table td {
            padding: 15px 20px;
            border-bottom: 1px solid #1c2530;
            color: #cbd5e1;
        }

        .categories-table tr:hover td {
            background: #141b26;
        }

        .category-id {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: #2dd4bf;
        }

        .badge {
            background: rgba(16,185,129,0.12);
            color: #34d399;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        /* View Toggle */
        .view-toggle {
            display: flex;
            gap: 10px;
            background: #141b26;
            padding: 5px;
            border-radius: 10px;
        }

        .view-btn {
            padding: 8px 16px;
            border: none;
            background: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            color: #94a3b8;
            transition: all 0.3s;
        }

        .view-btn.active {
            background: #141b26;
            color: #2dd4bf;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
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
            background: #141b26;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid #2a3441;
        }

        .page-item:hover {
            background: #2dd4bf;
            color: white;
            border-color: #2dd4bf;
        }

        .page-item.active {
            background: #2dd4bf;
            color: white;
            border-color: #2dd4bf;
        }

        @media (max-width: 768px) {
            .add-category-card .input-group {
                flex-direction: column;
            }
            
            .categories-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="categories-container">
            <!-- Header -->
            <div class="header-section">
                <h2>Categories</h2>
                <div class="view-toggle">
                    <button class="view-btn active" onclick="toggleView('grid')">📱 Grid View</button>
                    <button class="view-btn" onclick="toggleView('table')">📋 Table View</button>
                </div>
            </div>

            <!-- Messages -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success" style="background: rgba(16,185,129,0.12); color: #34d399; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-error" style="background: rgba(239,68,68,0.12); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- Add Category Card -->
            <div class="add-category-card">
                <h3>Add New Category</h3>
                <form method="POST" class="input-group">
                    <input type="text" name="category" placeholder="Enter category name..." required>
                    <button type="submit" name="save">
                        <span>+</span> Add Category
                    </button>
                </form>
            </div>

            <!-- Grid View -->
            <div id="grid-view">
                <div class="categories-grid">
                    <?php if(mysqli_num_rows($result) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <div class="category-card">
                                <div class="category-name"><?php echo htmlspecialchars($row['category_name']); ?></div>
                                <div class="category-stats">
                                    <div class="product-count">
                                        <strong><?php echo $row['product_count']; ?></strong> Products
                                    </div>
                                    <span class="badge">ID: #<?php echo str_pad($row['category_id'], 3, '0', STR_PAD_LEFT); ?></span>
                                </div>
                                <div class="category-actions">
                                    <a href="edit_category.php?id=<?php echo $row['category_id']; ?>" class="action-btn edit-btn">
                                        ✏️ Edit
                                    </a>
                                    <a href="?delete=<?php echo $row['category_id']; ?>" 
                                       class="action-btn delete-btn"
                                       onclick="return confirm('Are you sure you want to delete this category? It cannot be deleted if it has products.')">
                                        🗑️ Delete
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 60px; background: #141b26; border-radius: 16px;">
                            <div style="font-size: 48px; margin-bottom: 20px;">🏷️</div>
                            <h3 style="color: #e2e8f0; margin-bottom: 10px;">No Categories Found</h3>
                            <p style="color: #94a3b8;">Add your first category to get started</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Table View (Initially hidden) -->
            <div id="table-view" style="display: none;">
                <div class="table-container">
                    <table class="categories-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Category Name</th>
                                <th>Products Count</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Reset result pointer for table view
                            mysqli_data_seek($result, 0);
                            while($row = mysqli_fetch_assoc($result)): 
                            ?>
                                <tr>
                                    <td><span class="category-id">#<?php echo str_pad($row['category_id'], 3, '0', STR_PAD_LEFT); ?></span></td>
                                    <td><strong><?php echo htmlspecialchars($row['category_name']); ?></strong></td>
                                    <td><span class="badge"><?php echo $row['product_count']; ?> products</span></td>
                                    <td>
                                        <a href="edit_category.php?id=<?php echo $row['category_id']; ?>" style="color: #2dd4bf; text-decoration: none; margin-right: 15px;">✏️ Edit</a>
                                        <a href="?delete=<?php echo $row['category_id']; ?>" style="color: #ef4444; text-decoration: none;" onclick="return confirm('Are you sure?')">🗑️ Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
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

    <script>
    function toggleView(view) {
        const gridView = document.getElementById('grid-view');
        const tableView = document.getElementById('table-view');
        const btns = document.querySelectorAll('.view-btn');
        
        if(view === 'grid') {
            gridView.style.display = 'block';
            tableView.style.display = 'none';
            btns[0].classList.add('active');
            btns[1].classList.remove('active');
        } else {
            gridView.style.display = 'none';
            tableView.style.display = 'block';
            btns[0].classList.remove('active');
            btns[1].classList.add('active');
        }
    }
    </script>
</body>
</html>