<?php
session_start();
include "db.php";
include "sidebar.php";

// Check if user is logged in
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Get statistics with error handling
$total_products = 0;
$in_stock = 0;
$low_stock = 0;
$out_of_stock = 0;
$asset_value = 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
if($result) $total_products = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE quantity > 5");
if($result) $in_stock = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE quantity <= 5 AND quantity > 0");
if($result) $low_stock = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE quantity = 0");
if($result) $out_of_stock = mysqli_fetch_assoc($result)['total'];

$result = mysqli_query($conn, "SELECT SUM(quantity * price) as total FROM products");
if($result) $asset_value = mysqli_fetch_assoc($result)['total'];

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get recent products with search filter
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Build search condition
$search_condition = "";
$search_params = [];
if(!empty($search)) {
    $search_condition = " WHERE p.product_name LIKE ? OR p.brand LIKE ?";
    $search_param = "%$search%";
}

// Update products query to include search
if(!empty($search)) {
    $stmt = mysqli_prepare($conn, "
        SELECT p.*, c.category_name,
               CASE 
                   WHEN p.quantity = 0 THEN 'Out of stock'
                   WHEN p.quantity <= 5 THEN 'Low stock'
                   ELSE 'In stock'
               END as stock_status
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_name LIKE ? OR p.brand LIKE ?
        ORDER BY p.product_id DESC 
        LIMIT ? OFFSET ?
    ");
    $search_param = "%$search%";
    mysqli_stmt_bind_param($stmt, "ssii", $search_param, $search_param, $records_per_page, $offset);
    mysqli_stmt_execute($stmt);
    $recent_products = mysqli_stmt_get_result($stmt);
    
    // Get total for pagination with search
    $count_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM products WHERE product_name LIKE ? OR brand LIKE ?");
    mysqli_stmt_bind_param($count_stmt, "ss", $search_param, $search_param);
    mysqli_stmt_execute($count_stmt);
    $total_result = mysqli_stmt_get_result($count_stmt);
    $total_products = mysqli_fetch_assoc($total_result)['total'];
} else {
    $recent_products = mysqli_query($conn, "
        SELECT p.*, c.category_name,
               CASE 
                   WHEN p.quantity = 0 THEN 'Out of stock'
                   WHEN p.quantity <= 5 THEN 'Low stock'
                   ELSE 'In stock'
               END as stock_status
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        ORDER BY p.product_id DESC 
        LIMIT $offset, $records_per_page
    ");
    
    $total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
    $total_products = mysqli_fetch_assoc($total_result)['total'];
}

$total_pages = ceil($total_products / $records_per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="shortcut icon" href="InvenTech.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Dashboard specific styles matching the image */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .dashboard-header h1 {
            font-size: 28px;
            font-weight: 600;
            color: #e2e8f0;
        }

        .date-filter {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #141b26;
            padding: 10px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
        }

        .date-range {
            color: #94a3b8;
            font-size: 14px;
        }

        .status-badge {
            background: rgba(16,185,129,0.12);
            color: #34d399;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }

        .filter-btn {
            background: none;
            border: 1px solid #2a3441;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #94a3b8;
            transition: all 0.3s;
        }

        .filter-btn:hover {
            background: #141b26;
            border-color: #14b8a6;
        }

        /* Stats cards matching the image */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #141b26;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-direction: column;
        }

        .stat-label {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #e2e8f0;
            margin-bottom: 15px;
        }

        .stat-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
        }

        .stat-products {
            color: #94a3b8;
        }

        .stat-change {
            color: #10b981;
            background: rgba(16,185,129,0.12);
            padding: 4px 8px;
            border-radius: 20px;
            font-weight: 500;
        }

        .stat-change.negative {
            color: #ef4444;
            background: rgba(239,68,68,0.12);
        }

        /* Status indicators matching the image */
        .status-indicators {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }

        .status-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .dot-instock { background: #10b981; }
        .dot-lowstock { background: #f59e0b; }
        .dot-outstock { background: #ef4444; }

        /* Table styles matching the image */
        .products-section {
            background: #141b26;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-header h2 {
            font-size: 20px;
            font-weight: 600;
            color: #e2e8f0;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-box input {
            padding: 10px 16px;
            border: 1px solid #2a3441;
            border-radius: 8px;
            width: 250px;
            font-size: 14px;
        }

        .search-box input:focus {
            outline: none;
            border-color: #14b8a6;
        }

        .search-box button {
            padding: 10px 20px;
            background: #14b8a6;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.3s;
        }

        .search-box button:hover {
            background: #0d9488;
        }

        .search-box .clear-btn {
            background: #475569;
        }

        .search-box .clear-btn:hover {
            background: #334155;
        }

        /* Table styles */
        .inventory-table {
            width: 100%;
            border-collapse: collapse;
        }

        .inventory-table th {
            text-align: left;
            padding: 15px 10px;
            color: #94a3b8;
            font-weight: 500;
            font-size: 13px;
            border-bottom: 1px solid #2a3441;
        }

        .inventory-table td {
            padding: 15px 10px;
            border-bottom: 1px solid #1c2530;
            color: #e2e8f0;
        }

        .product-name {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .product-avatar {
            width: 32px;
            height: 32px;
            background: #141b26;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #14b8a6;
        }

        .stock-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-instock {
            background: rgba(16,185,129,0.12);
            color: #34d399;
        }

        .badge-lowstock {
            background: rgba(245,158,11,0.12);
            color: #fbbf24;
        }

        .badge-outstock {
            background: rgba(239,68,68,0.12);
            color: #f87171;
        }

        .price {
            font-weight: 600;
        }

        /* Pagination */
        .pagination-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            color: #94a3b8;
        }

        .pagination {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .page-link {
            color: #14b8a6;
            text-decoration: none;
            font-weight: 500;
        }

        .page-link:hover {
            text-decoration: underline;
        }

        .search-info {
            background: rgba(45,212,191,0.12);
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .search-box input {
                width: 150px;
            }
            
            .section-header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <!-- Header with date filter -->
        <div class="dashboard-header">
            <h1>Inventory</h1>
           
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Asset Value</div>
                <div class="stat-value">$<?php echo number_format($asset_value, 2); ?></div>
                <div class="stat-footer">
                    <span class="stat-products"><?php echo $total_products; ?> Product</span>
                    <span class="stat-change">+12.5%</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">In Stock</div>
                <div class="stat-value"><?php echo $in_stock; ?></div>
                <div class="stat-footer">
                    <span class="stat-products">Products available</span>
                    <span class="stat-change">+5.2%</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Low Stock</div>
                <div class="stat-value"><?php echo $low_stock; ?></div>
                <div class="stat-footer">
                    <span class="stat-products">Needs reorder</span>
                    <span class="stat-change negative">-2.1%</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Out of Stock</div>
                <div class="stat-value"><?php echo $out_of_stock; ?></div>
                <div class="stat-footer">
                    <span class="stat-products">Unavailable</span>
                    <span class="stat-change negative">-1.3%</span>
                </div>
            </div>
        </div>
<?php include "dashboard_charts.php"; ?>
        <!-- Status Indicators -->
        <div class="status-indicators">
            <div class="status-item">
                <span class="status-dot dot-instock"></span>
                <span>In stock: <?php echo $in_stock; ?></span>
            </div>
            <div class="status-item">
                <span class="status-dot dot-lowstock"></span>
                <span>Low stock: <?php echo $low_stock; ?></span>
            </div>
            <div class="status-item">
                <span class="status-dot dot-outstock"></span>
                <span>Out of stock: <?php echo $out_of_stock; ?></span>
            </div>
        </div>

        <!-- Products Section -->
        <div class="products-section">
            <div class="section-header">
                <h2>Recent Products</h2>
                <form method="GET" class="search-box" onsubmit="return false;">
                    <input type="text" name="search" placeholder="Search products by name or brand..." id="searchInput" value="<?php echo htmlspecialchars($search); ?>">
                    <button type="button" onclick="performSearch()">🔍 Search</button>
                    <?php if(!empty($search)): ?>
                        <button type="button" class="clear-btn" onclick="clearSearch()">✕ Clear</button>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Search Info -->
            <?php if(!empty($search)): ?>
                <div class="search-info">
                    <span>🔍 Showing results for: <strong>"<?php echo htmlspecialchars($search); ?>"</strong> (<?php echo $total_products; ?> products found)</span>
                </div>
            <?php endif; ?>

            <!-- Products Table -->
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>SKU</th>
                        <th>Incoming</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($recent_products) > 0): ?>
                        <?php while($product = mysqli_fetch_assoc($recent_products)): ?>
                            <tr>
                                <td>
                                    <div class="product-name">
                                        <div class="product-avatar">📦</div>
                                        <span><?php echo htmlspecialchars($product['product_name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                <td>SKU-<?php echo str_pad($product['product_id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo rand(50, 500); ?></td> <!-- Random incoming for demo -->
                                <td><?php echo $product['quantity']; ?></td>
                                <td>
                                    <?php
                                    $status = '';
                                    $badge_class = '';
                                    if($product['quantity'] == 0) {
                                        $status = 'Out of stock';
                                        $badge_class = 'badge-outstock';
                                    } elseif($product['quantity'] <= 5) {
                                        $status = 'Low stock';
                                        $badge_class = 'badge-lowstock';
                                    } else {
                                        $status = 'In stock';
                                        $badge_class = 'badge-instock';
                                    }
                                    ?>
                                    <span class="stock-badge <?php echo $badge_class; ?>"><?php echo $status; ?></span>
                                </td>
                                <td class="price">$<?php echo number_format($product['price'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px;">
                                <?php if(!empty($search)): ?>
                                    No products found matching "<?php echo htmlspecialchars($search); ?>"
                                <?php else: ?>
                                    No products found
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination-info">
                <span>Result <?php echo $offset + 1; ?>-<?php echo min($offset + $records_per_page, $total_products); ?> of <?php echo $total_products; ?></span>
                <div class="pagination">
                    <?php
                    // Build query string for pagination
                    $query_string = !empty($search) ? '&search=' . urlencode($search) : '';
                    
                    // Previous button
                    if($page > 1) {
                        echo '<a href="?page=' . ($page - 1) . $query_string . '" class="page-link">← Prev</a>';
                    } else {
                        echo '<span class="page-link disabled" style="opacity:0.5; cursor:not-allowed;">← Prev</span>';
                    }
                    
                    // Page numbers
                    for($i = 1; $i <= $total_pages; $i++) {
                        if($i == $page) {
                            echo '<span class="page-link active" style="background:#14b8a6; color:white; padding:8px 12px; border-radius:6px;">' . $i . '</span>';
                        } else {
                            echo '<a href="?page=' . $i . $query_string . '" class="page-link">' . $i . '</a>';
                        }
                    }
                    
                    // Next button
                    if($page < $total_pages) {
                        echo '<a href="?page=' . ($page + 1) . $query_string . '" class="page-link">Next →</a>';
                    } else {
                        echo '<span class="page-link disabled" style="opacity:0.5; cursor:not-allowed;">Next →</span>';
                    }
                    ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Perform search
    function performSearch() {
        var searchTerm = document.getElementById('searchInput').value.trim();
        if(searchTerm) {
            window.location.href = '?search=' + encodeURIComponent(searchTerm) + '&page=1';
        } else {
            window.location.href = 'index.php';
        }
    }
    
    // Clear search
    function clearSearch() {
        window.location.href = 'index.php';
    }
    
    // Trigger search on Enter key
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            performSearch();
        }
    });
    </script>
</body>
</html>