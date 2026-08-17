<?php
session_start();
include "db.php";
include "sidebar.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Initialize variables
$error = "";
$success = "";

// Process transaction
if(isset($_POST['save'])){
    
    // Validate inputs
    $product = filter_input(INPUT_POST, 'product', FILTER_VALIDATE_INT);
    $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);
    $type = $_POST['type'] ?? '';
    
    $errors = [];
    
    if(!$product || $product <= 0) $errors[] = "Invalid product selected";
    if(!$qty || $qty <= 0) $errors[] = "Quantity must be a positive number";
    if(!in_array($type, ['IN', 'OUT'])) $errors[] = "Invalid transaction type";
    
    // Check stock availability for OUT transactions
    if($type == 'OUT' && empty($errors)) {
        $check_stmt = mysqli_prepare($conn, "SELECT quantity FROM products WHERE product_id = ?");
        mysqli_stmt_bind_param($check_stmt, "i", $product);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $current_stock = mysqli_fetch_assoc($check_result)['quantity'];
        mysqli_stmt_close($check_stmt);
        
        if($current_stock < $qty) {
            $errors[] = "Insufficient stock! Available: $current_stock";
        }
    }
    
    // Process transaction if no errors
    if(empty($errors)) {
        mysqli_begin_transaction($conn);
        
        try {
            // Insert into stock table - REMOVED reference and notes
            $insert_stmt = mysqli_prepare($conn, "INSERT INTO stock (product_id, type, quantity) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($insert_stmt, "isi", $product, $type, $qty);
            mysqli_stmt_execute($insert_stmt);
            mysqli_stmt_close($insert_stmt);
            
            // Update product quantity
            if($type == "IN") {
                $update_stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ? WHERE product_id = ?");
            } else {
                $update_stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ? WHERE product_id = ?");
            }
            mysqli_stmt_bind_param($update_stmt, "ii", $qty, $product);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
            
            mysqli_commit($conn);
            $_SESSION['success'] = "Stock " . ($type == "IN" ? "added" : "removed") . " successfully!";
            header("Location: stock.php");
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Transaction failed: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Get products for dropdown
$products_query = "SELECT product_id, product_name, quantity, price FROM products ORDER BY product_name";
$products_result = mysqli_query($conn, $products_query);

// Get recent transactions
$recent_query = "SELECT s.*, p.product_name, 
                 CASE WHEN s.type = 'IN' THEN '+' ELSE '-' END as symbol
                 FROM stock s
                 JOIN products p ON s.product_id = p.product_id
                 ORDER BY s.date_added DESC
                 LIMIT 10";
$recent_result = mysqli_query($conn, $recent_query);

// Quick stats: total stock-in vs stock-out transactions
$stats_query = "SELECT
    SUM(CASE WHEN type = 'IN' THEN 1 ELSE 0 END) as in_count,
    SUM(CASE WHEN type = 'OUT' THEN 1 ELSE 0 END) as out_count
    FROM stock";
$stats_result = mysqli_query($conn, $stats_query);
$stock_stats = mysqli_fetch_assoc($stats_result);
$in_count = $stock_stats['in_count'] ?? 0;
$out_count = $stock_stats['out_count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Movement - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .stock-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .stock-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .stock-header h2 {
            font-size: 28px;
            font-weight: 600;
            color: #e2e8f0;
            margin: 0;
        }

        .quick-stats {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .stat-badge {
            background: #141b26;
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stat-badge.in { color: #10b981; }
        .stat-badge.out { color: #ef4444; }

        /* Transaction Form */
        .transaction-card {
            background: #141b26;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            margin-bottom: 30px;
            border: 1px solid #1c2530;
        }

        .transaction-card h3 {
            font-size: 20px;
            color: #e2e8f0;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #cbd5e1;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #2a3441;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2dd4bf;
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.1);
        }

        .type-selector {
            display: flex;
            gap: 15px;
            padding: 10px 0;
        }

        .type-option {
            flex: 1;
            position: relative;
        }

        .type-option input[type="radio"] {
            display: none;
        }

        .type-option label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px;
            border: 2px solid #2a3441;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }

        .type-option input[type="radio"]:checked + label {
            border-color: #10b981;
            background: rgba(16,185,129,0.12);
            color: #10b981;
        }

        .type-option.out input[type="radio"]:checked + label {
            border-color: #ef4444;
            background: rgba(239,68,68,0.12);
            color: #ef4444;
        }

        .current-stock-info {
            background: #1c2530;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .stock-label {
            font-size: 14px;
            color: #94a3b8;
        }

        .stock-value {
            font-size: 24px;
            font-weight: 700;
            color: #e2e8f0;
        }

        .submit-btn {
            background: linear-gradient(135deg, #2dd4bf 0%, #0f766e 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 212, 191, 0.4);
        }

        /* Recent Transactions */
        .recent-section {
            background: #141b26;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .section-title h3 {
            font-size: 20px;
            color: #e2e8f0;
        }

        .view-all-link {
            color: #2dd4bf;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .view-all-link:hover {
            background: #141b26;
        }

        .transactions-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .transaction-item {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            background: #1c2530;
            border-radius: 12px;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .transaction-item:hover {
            transform: translateX(5px);
            background: #232d3b;
        }

        .transaction-item.in {
            border-left-color: #10b981;
        }

        .transaction-item.out {
            border-left-color: #ef4444;
        }

        .transaction-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 15px;
        }

        .transaction-item.in .transaction-icon {
            background: rgba(16,185,129,0.12);
            color: #10b981;
        }

        .transaction-item.out .transaction-icon {
            background: rgba(239,68,68,0.12);
            color: #ef4444;
        }

        .transaction-info {
            flex: 1;
        }

        .transaction-title {
            font-weight: 600;
            color: #e2e8f0;
            margin-bottom: 4px;
        }

        .transaction-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #94a3b8;
        }

        .transaction-qty {
            font-size: 18px;
            font-weight: 700;
        }

        .transaction-item.in .transaction-qty {
            color: #10b981;
        }

        .transaction-item.out .transaction-qty {
            color: #ef4444;
        }

        .transaction-ref {
            background: #1c2530;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            color: #94a3b8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .type-selector {
                flex-direction: column;
            }
            
            .transaction-item {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="stock-container">
            <!-- Header -->
            <div class="stock-header">
                <h2>Stock Movement</h2>
                <div class="quick-stats">
                    <span class="stat-badge in">📥 <?php echo $in_count; ?> Stock In</span>
                    <span class="stat-badge out">📤 <?php echo $out_count; ?> Stock Out</span>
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

            <?php if(!empty($error)): ?>
                <div class="alert alert-error" style="background: rgba(239,68,68,0.12); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Transaction Form -->
            <div class="transaction-card">
                <h3>Record New Transaction</h3>
                
                <form method="POST" id="transactionForm">
                    <div class="form-row">
                        <div class="form-group" style="flex: 2;">
                            <label>Select Product *</label>
                            <select name="product" id="productSelect" required onchange="updateStockInfo()">
                                <option value="">-- Choose a product --</option>
                                <?php while($row = mysqli_fetch_assoc($products_result)): ?>
                                    <option value="<?php echo $row['product_id']; ?>" 
                                            data-stock="<?php echo $row['quantity']; ?>"
                                            data-price="<?php echo $row['price']; ?>">
                                        <?php echo htmlspecialchars($row['product_name']); ?> 
                                        (Stock: <?php echo $row['quantity']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="flex: 1;">
                            <label>Quantity *</label>
                            <input type="number" name="qty" id="quantity" min="1" required 
                                   placeholder="Enter quantity">
                        </div>
                    </div>

                    <!-- Transaction Type -->
                    <div class="form-group">
                        <label>Transaction Type *</label>
                        <div class="type-selector">

    <div class="type-option out" style="flex: 1;">
        <input type="radio" name="type" id="typeOut" value="OUT" checked>
        <label for="typeOut" style="background: rgba(239,68,68,0.12); border-color: #141b26;; color: #f87171;">
            <span>📤</span> Stock Out 
        </label>
    </div>
</div>
                    
                    
                    <!-- Current Stock Info (Dynamic) -->
                    <div class="current-stock-info" id="stockInfo" style="display: none;">
                        <div>
                            <span class="stock-label">Current Stock:</span>
                            <span class="stock-value" id="currentStock">0</span>
                        </div>
                        <div>
                            <span class="stock-label">Product Price:</span>
                            <span class="stock-value" id="productPrice">$0.00</span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" name="save" class="submit-btn" onclick="return validateTransaction()">
                            <span>✓</span> Process Transaction
                        </button>
                        <button type="button" class="submit-btn" style="background: #94a3b8;" onclick="resetForm()">
                            Clear
                        </button>
                    </div>
                </form>
            </div>
        
            <!-- Recent Transactions -->
            <!-- Recent Transactions -->
<div class="recent-section">
    <div class="section-title">
        <h3> <img src="time.png" alt="Company Logo" width="20" height="20"> Recent Transactions</h3>
        <a href="stock_history.php" class="view-all-link">View All →</a>
    </div>

    <div class="transactions-list">
        <?php if(mysqli_num_rows($recent_result) > 0): ?>
            <?php while($trans = mysqli_fetch_assoc($recent_result)): ?>
                <div class="transaction-item <?php echo strtolower($trans['type']); ?>">
                    <div class="transaction-icon">
                        <?php echo $trans['type'] == 'IN' ? '📥' : '📤'; ?>
                    </div>
                    <div class="transaction-info">
                        <div class="transaction-title">
                            <?php echo htmlspecialchars($trans['product_name']); ?>
                        </div>
                        <div class="transaction-meta">
                            <span><?php echo date('M d, Y H:i', strtotime($trans['date_added'])); ?></span>
                        </div>
                    </div>
                    <div class="transaction-qty">
                        <?php echo $trans['symbol'] . $trans['quantity']; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #94a3b8;">
                No recent transactions found
            </div>
        <?php endif; ?>
    </div>
</div>
        </div>
    </div>

    <script>
    // Update stock info when product changes
    function updateStockInfo() {
        var select = document.getElementById('productSelect');
        var stockInfo = document.getElementById('stockInfo');
        var currentStock = document.getElementById('currentStock');
        var productPrice = document.getElementById('productPrice');
        var quantityInput = document.getElementById('quantity');
        
        if(select.value) {
            var selectedOption = select.options[select.selectedIndex];
            var stock = selectedOption.getAttribute('data-stock');
            var price = selectedOption.getAttribute('data-price');
            
            currentStock.textContent = stock;
            productPrice.textContent = '$' + parseFloat(price).toFixed(2);
            stockInfo.style.display = 'flex';
            
            // Update max attribute for OUT transactions
            var type = document.querySelector('input[name="type"]:checked').value;
            if(type === 'OUT') {
                quantityInput.max = stock;
                if(quantityInput.value > stock) {
                    quantityInput.value = stock;
                }
            } else {
                quantityInput.removeAttribute('max');
            }
        } else {
            stockInfo.style.display = 'none';
        }
    }
    
    // Update max quantity when type changes
    document.querySelectorAll('input[name="type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            var select = document.getElementById('productSelect');
            var quantityInput = document.getElementById('quantity');
            
            if(select.value) {
                var selectedOption = select.options[select.selectedIndex];
                var stock = selectedOption.getAttribute('data-stock');
                
                if(this.value === 'OUT') {
                    quantityInput.max = stock;
                    if(quantityInput.value > stock) {
                        quantityInput.value = stock;
                    }
                } else {
                    quantityInput.removeAttribute('max');
                }
            }
        });
    });
    
    // Validate transaction before submit
    function validateTransaction() {
        var product = document.getElementById('productSelect').value;
        var type = document.querySelector('input[name="type"]:checked').value;
        var qty = parseInt(document.getElementById('quantity').value);
        
        if(!product) {
            alert('Please select a product');
            return false;
        }
        
        if(!qty || qty <= 0) {
            alert('Please enter a valid quantity');
            return false;
        }
        
        if(type === 'OUT') {
            var selectedOption = document.getElementById('productSelect').options[document.getElementById('productSelect').selectedIndex];
            var currentStock = parseInt(selectedOption.getAttribute('data-stock'));
            
            if(qty > currentStock) {
                alert('Insufficient stock! Available: ' + currentStock);
                return false;
            }
        }
        
        return confirm('Are you sure you want to process this transaction?');
    }
    
    // Reset form
    function resetForm() {
        document.getElementById('transactionForm').reset();
        document.getElementById('stockInfo').style.display = 'none';
        document.getElementById('productSelect').selectedIndex = 0;
        document.getElementById('quantity').value = '';
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Make sure the stock info is hidden initially
        document.getElementById('stockInfo').style.display = 'none';
    });
    </script>
</body>
</html>