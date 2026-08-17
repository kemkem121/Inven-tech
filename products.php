<?php
session_start();
include "db.php";
include "sidebar.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = '';
$params = [];
$types = '';

if(!empty($search)) {
    $where_clause = " WHERE p.product_name LIKE ? OR p.brand LIKE ?";
    $search_param = "%$search%";
    $params = [$search_param, $search_param];
    $types = "ss";
}

// Get total records for pagination
$count_query = "SELECT COUNT(*) as total FROM products p" . $where_clause;
$count_stmt = mysqli_prepare($conn, $count_query);
if(!empty($search)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get products with category and supplier info
$query = "SELECT p.*, c.category_name, s.supplier_name 
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.category_id
          LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id" . 
          $where_clause . " ORDER BY p.product_id DESC LIMIT ? OFFSET ?";

$params[] = $records_per_page;
$params[] = $offset;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $query);
if(!empty($types)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Products page specific styles matching the image */
        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .products-header h1 {
            font-size: 28px;
            font-weight: 600;
            color: #e2e8f0;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .search-box {
            display: flex;
            align-items: center;
            background: #141b26;
            border: 1px solid #2a3441;
            border-radius: 8px;
            padding: 5px 10px;
        }

        .search-box input {
            border: none;
            padding: 8px 12px;
            width: 250px;
            font-size: 14px;
            outline: none;
        }

        .search-box button {
            background: none;
            border: none;
            cursor: pointer;
            color: #94a3b8;
            padding: 8px;
        }

        .add-product-btn {
            background: #14b8a6;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
        }

        .add-product-btn:hover {
            background: #0d9488;
        }

        .export-btn {
            background: #141b26;
            color: #e2e8f0;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #2a3441;
            transition: all 0.3s;
        }

        .export-btn:hover {
            background: #1c2530;
        }

        /* Product Grid */
        .products-grid {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .product-card {
            background: #141b26;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
            border: 1px solid #1c2530;
        }

        .product-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
            transform: translateY(-2px);
        }

        .product-info {
            display: flex;
            gap: 20px;
            flex: 1;
            align-items: center;
        }

        .product-avatar {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #2dd4bf 0%, #0f766e 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }

        .product-details {
            flex: 1;
        }

        .product-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }

        .product-title h3 {
            font-size: 16px;
            font-weight: 600;
            color: #e2e8f0;
        }

        .product-id {
            color: #94a3b8;
            font-size: 12px;
            background: #141b26;
            padding: 3px 8px;
            border-radius: 4px;
        }

        .product-meta {
            display: flex;
            gap: 30px;
            color: #94a3b8;
            font-size: 13px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .meta-item i {
            color: #14b8a6;
        }

        /* Stock badges */
        .stock-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            min-width: 60px;
            text-align: center;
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

        /* Stock column - only Available now */
        .stock-column {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-right: 30px;
            background: #141b26;
            padding: 8px 20px;
            border-radius: 30px;
        }

        .stock-label {
            font-size: 12px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stock-value {
            font-size: 18px;
            font-weight: 700;
            color: #10b981;
        }

        /* Action buttons */
        .product-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.3s;
            color: #94a3b8;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .action-btn:hover {
            background: #141b26;
            color: #14b8a6;
        }

        .action-btn.delete:hover {
            background: rgba(239,68,68,0.12);
            color: #ef4444;
        }

        .filter-icon {
            color: #94a3b8;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.3s;
        }

        .filter-icon:hover {
            background: #141b26;
            color: #14b8a6;
        }

        /* Table view (alternative to cards) */
        .view-toggle {
            display: flex;
            gap: 5px;
            background: #141b26;
            padding: 4px;
            border-radius: 8px;
        }

        .view-toggle button {
            background: none;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            color: #94a3b8;
        }

        .view-toggle button.active {
            background: #141b26;
            color: #14b8a6;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.35);
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            color: #94a3b8;
            flex-wrap: wrap;
            gap: 15px;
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

        .show-entries {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .show-entries select {
            padding: 6px 12px;
            border: 1px solid #2a3441;
            border-radius: 6px;
            outline: none;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .product-meta {
                gap: 15px;
            }
        }

        @media (max-width: 992px) {
            .product-card {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .product-actions {
                align-self: flex-end;
            }
            
            .stock-column {
                margin-right: 0;
            }
        }

        @media (max-width: 768px) {
            .products-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .header-actions {
                width: 100%;
                flex-wrap: wrap;
            }
            
            .search-box {
                flex: 1;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .product-info {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <!-- Header with title and actions -->
        <div class="products-header">
            <h1>Inventory / Products</h1>
            <div class="header-actions">
                <div class="search-box">
                    <form method="GET" style="display: flex; align-items: center;">
                        <input type="text" name="search" placeholder="Search products..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                        </button>
                        <?php if(!empty($search)): ?>
                            <a href="products.php" style="margin-left: 5px; color: #94a3b8;">✕</a>
                        <?php endif; ?>
                    </form>
                </div>
                <a href="export_products.php" class="export-btn">
                    <span>📥</span> Export
                </a>
                <a href="add_product.php" class="add-product-btn">
                    <span>+</span> Add Product
                </a>
            </div>
        </div>


        
        <!-- Success/Error Messages -->
        <?php if(isset($_SESSION['success'])): ?>
            <div style="background: rgba(16,185,129,0.12); color: #34d399; padding: 15px; margin-bottom: 20px; border-radius: 8px;">
                <?php 
                echo $_SESSION['success']; 
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div style="background: rgba(239,68,68,0.12); color: #f87171; padding: 15px; margin-bottom: 20px; border-radius: 8px;">
                <?php 
                echo $_SESSION['error']; 
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Products Grid -->
        <div class="products-grid">
            <?php if(mysqli_num_rows($result) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($result)): 
                    // Determine stock status
                    $stock_status = '';
                    $badge_class = '';
                    if($row['quantity'] == 0) {
                        $stock_status = 'Out of stock';
                        $badge_class = 'badge-outstock';
                    } elseif($row['quantity'] <= 5) {
                        $stock_status = 'Low stock';
                        $badge_class = 'badge-lowstock';
                    } else {
                        $stock_status = 'In stock';
                        $badge_class = 'badge-instock';
                    }
                ?>
                <div class="product-card">
                    <div class="product-info">
                        <div class="product-avatar">
    <?php if(!empty($row['product_image'])): ?>
        <img src="uploads/<?php echo htmlspecialchars($row['product_image']); ?>" 
             style="width: 48px; height: 48px; object-fit: cover; border-radius: 12px;">
    <?php else: ?>
        <?php 
        // Different icons based on category
        $icons = [
            'CPU' => '💻',
            'GPU' => '🎮',
            'RAM' => '🧠',
            'Motherboard' => '🔌',
            'Power Supply' => '⚡',
            'SSD' => '💾'
        ];
        $icon = $icons[$row['category_name']] ?? '📦';
        echo $icon;
        ?>
    <?php endif; ?>
</div>
                        <div class="product-details">
                            <div class="product-title">
                                <h3><?php echo htmlspecialchars($row['product_name']); ?></h3>
                                <span class="product-id">Product ID: #LWIL0<?php echo str_pad($row['product_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                <span class="stock-badge <?php echo $badge_class; ?>"><?php echo $stock_status; ?></span>
                            </div>
                            <div class="product-meta">
                                <div class="meta-item">
                                    <span>Category:</span> 
                                    <strong><?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?></strong>
                                </div>
                                <div class="meta-item">
                                    <span>Brand:</span> 
                                    <strong><?php echo htmlspecialchars($row['brand']); ?></strong>
                                </div>
                                <div class="meta-item">
                                    <span>Supplier:</span> 
                                    <strong><?php echo htmlspecialchars($row['supplier_name'] ?? 'N/A'); ?></strong>
                                </div>
                                <div class="meta-item">
                                    <span>Price:</span> 
                                    <strong>$<?php echo number_format($row['price'], 2); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stock column - Only Available now -->
                    <div class="stock-column">
                        <span class="stock-label">Available</span>
                        <span class="stock-value"><?php echo $row['quantity']; ?></span>
                    </div>
                    
                    <!-- Action buttons -->
                    <div class="product-actions">
                        <a href="edit_product.php?id=<?php echo $row['product_id']; ?>" class="action-btn" title="Edit">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                            </svg>
                        </a>
<a href="delete_product.php?id=<?php echo $row['product_id']; ?>" 
   class="action-btn delete" 
   title="Delete"
   onclick="return confirm('You will be asked to enter a passcode to confirm deletion. Proceed?')">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                <line x1="10" y1="11" x2="10" y2="17"/>
                                <line x1="14" y1="11" x2="14" y2="17"/>
                            </svg>
                        </a>
                        <span class="filter-icon" title="More options">⋮</span>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 60px; background: #141b26; border-radius: 12px;">
                    <div style="font-size: 48px; margin-bottom: 20px;">📦</div>
                    <h3 style="color: #e2e8f0; margin-bottom: 10px;">No Products Found</h3>
                    <p style="color: #94a3b8; margin-bottom: 20px;">Get started by adding your first product</p>
                    <a href="add_product.php" style="background: #14b8a6; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-block;">
                        Add Product
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <div class="pagination-container">
            <div class="show-entries">
                <span>Show</span>
                <select onchange="location.href='?per_page='+this.value">
                    <option value="10" <?php echo $records_per_page == 10 ? 'selected' : ''; ?>>10</option>
                    <option value="25" <?php echo $records_per_page == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $records_per_page == 50 ? 'selected' : ''; ?>>50</option>
                </select>
                <span>entries</span>
            </div>
            
            <div>
                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> entries
            </div>
            
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="page-link">← Prev</a>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if($i == $page): ?>
                        <span style="padding: 8px 12px; background: #14b8a6; color: white; border-radius: 6px;"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                           style="padding: 8px 12px; color: #14b8a6; text-decoration: none;"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" class="page-link">Next →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Simple search with enter key
        document.querySelector('.search-box input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    </script>
</body>
</html>