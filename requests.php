<?php
// requests.php
session_start();
include "db.php";
include "sidebar.php";
include "email_helper.php";

// Check if user is logged in
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Check for missing columns and add them if needed
$missing_columns = [
    'notes' => "ALTER TABLE stock_requests ADD COLUMN notes TEXT NULL AFTER released_date",
    'approved_date' => "ALTER TABLE stock_requests ADD COLUMN approved_date DATETIME NULL AFTER approved_by",
    'released_date' => "ALTER TABLE stock_requests ADD COLUMN released_date DATETIME NULL AFTER approved_date"
];

foreach($missing_columns as $column => $alter_sql) {
    $check = mysqli_query($conn, "SHOW COLUMNS FROM stock_requests LIKE '$column'");
    if($check && mysqli_num_rows($check) == 0) {
        mysqli_query($conn, $alter_sql);
    }
    if($check) {
        mysqli_free_result($check);
    }
}

// Create stock_requests table if not exists
$create_table = "CREATE TABLE IF NOT EXISTS stock_requests (
    request_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    supplier_id INT NULL,
    quantity INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected', 'released') DEFAULT 'pending',
    request_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    approved_by INT NULL,
    approved_date DATETIME NULL,
    released_date DATETIME NULL,
    notes TEXT,
    INDEX idx_user_status (user_id, status),
    INDEX idx_request_date (request_date)
)";

if(!mysqli_query($conn, $create_table)) {
    error_log("Table creation error: " . mysqli_error($conn));
}

// Add supplier_id column if it doesn't exist
$check_supplier_column = mysqli_query($conn, "SHOW COLUMNS FROM stock_requests LIKE 'supplier_id'");
if(mysqli_num_rows($check_supplier_column) == 0) {
    $add_supplier = "ALTER TABLE stock_requests ADD COLUMN supplier_id INT NULL AFTER product_id";
    mysqli_query($conn, $add_supplier);
}

// Handle creating a new request
$request_message = '';
$request_message_type = '';

if(isset($_POST['create_request'])) {
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $supplier_id = filter_input(INPUT_POST, 'supplier_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $reason = trim($_POST['reason'] ?? '');
    
    $errors = [];
    
    if(!$product_id || $product_id <= 0) {
        $errors[] = "Please select a valid product.";
    }
    
    if(!$supplier_id || $supplier_id <= 0) {
        $errors[] = "Please select a valid supplier.";
    }
    
    if(!$quantity || $quantity <= 0) {
        $errors[] = "Please enter a valid quantity (must be greater than 0).";
    }
    
    if(empty($errors)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO stock_requests (user_id, product_id, supplier_id, quantity, reason, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, "iiiis", $_SESSION['id'], $product_id, $supplier_id, $quantity, $reason);
        
        if(mysqli_stmt_execute($stmt)) {
            $request_message = "Stock request created successfully!";
            $request_message_type = "success";
        } else {
            $request_message = "Error creating request: " . mysqli_error($conn);
            $request_message_type = "error";
        }
        mysqli_stmt_close($stmt);
    } else {
        $request_message = implode("<br>", $errors);
        $request_message_type = "error";
    }
}

// Handle status updates (Approval/Rejection/Receiving)
// Handle status updates (Approval/Rejection/Receiving)
// Handle status updates (Approval/Rejection/Receiving)
$message = '';
$message_type = '';

if(isset($_POST['action'])) {
    $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'];
    $notes = trim($_POST['notes'] ?? '');
    
    if($request_id) {
        // Get request details
        $req_stmt = mysqli_prepare($conn, "SELECT sr.*, p.quantity as current_stock, p.product_name, s.supplier_name, u.email 
                                            FROM stock_requests sr
                                            JOIN products p ON sr.product_id = p.product_id
                                            LEFT JOIN suppliers s ON sr.supplier_id = s.supplier_id
                                            LEFT JOIN users u ON sr.user_id = u.id
                                            WHERE sr.request_id = ?");
        mysqli_stmt_bind_param($req_stmt, "i", $request_id);
        mysqli_stmt_execute($req_stmt);
        $req_result = mysqli_stmt_get_result($req_stmt);
        $request = mysqli_fetch_assoc($req_result);
        mysqli_stmt_close($req_stmt);
        
        if($request) {
            mysqli_begin_transaction($conn);
            try {
                if($action == 'approve') {
                    $update_stmt = mysqli_prepare($conn, "UPDATE stock_requests SET 
                        status = 'approved', 
                        approved_by = ?, 
                        approved_date = NOW(),
                        notes = CONCAT(IFNULL(notes, ''), '\nApproved by admin', ?)
                        WHERE request_id = ?");
                    $full_notes = $notes ? " - " . $notes : "";
                    mysqli_stmt_bind_param($update_stmt, "isi", $_SESSION['id'], $full_notes, $request_id);
                    
                    if(mysqli_stmt_execute($update_stmt)) {
                        $message = "Request #" . str_pad($request_id, 5, '0', STR_PAD_LEFT) . " approved!";
                        $message_type = "success";
                    } else {
                        throw new Exception("Error approving request: " . mysqli_error($conn));
                    }
                    mysqli_stmt_close($update_stmt);

                } elseif($action == 'reject') {
                    $update_stmt = mysqli_prepare($conn, "UPDATE stock_requests SET 
                        status = 'rejected', 
                        approved_by = ?, 
                        approved_date = NOW(),
                        notes = CONCAT(IFNULL(notes, ''), '\nRejected by admin', ?)
                        WHERE request_id = ?");
                    $full_notes = $notes ? " - " . $notes : "";
                    mysqli_stmt_bind_param($update_stmt, "isi", $_SESSION['id'], $full_notes, $request_id);
                    
                    if(mysqli_stmt_execute($update_stmt)) {
                        $message = "Request #" . str_pad($request_id, 5, '0', STR_PAD_LEFT) . " rejected.";
                        $message_type = "warning";
                    } else {
                        throw new Exception("Error rejecting request: " . mysqli_error($conn));
                    }
                    mysqli_stmt_close($update_stmt);

                } elseif($action == 'release') {
                    // Check if request is approved first
                    if($request['status'] != 'approved') {
                        throw new Exception("Cannot receive stock: Request must be approved first. Current status: " . $request['status']);
                    }
                    
                    // ✅ Handle stock release - UPDATE PRODUCT STOCK and mark as released
                    $new_stock = $request['current_stock'] + $request['quantity'];
                    
                    // Update product stock
                    $stock_stmt = mysqli_prepare($conn, "UPDATE products SET quantity = ? WHERE product_id = ?");
                    mysqli_stmt_bind_param($stock_stmt, "ii", $new_stock, $request['product_id']);
                    mysqli_stmt_execute($stock_stmt);
                    mysqli_stmt_close($stock_stmt);
                    
                    // Update request status
                    // ✅ CORRECT - Move the concatenation to PHP
$release_note = "Stock IN added. New quantity: " . $new_stock;
$update_stmt = mysqli_prepare($conn, "UPDATE stock_requests SET 
    status = 'released', 
    released_date = NOW(),
    notes = CONCAT(IFNULL(notes, ''), ?)
    WHERE request_id = ?");
mysqli_stmt_bind_param($update_stmt, "si", $release_note, $request_id);

                    $release_note = "Stock IN added. New quantity: " . $new_stock;
                    mysqli_stmt_bind_param($update_stmt, "si", $release_note, $request_id);
                    
                    if(mysqli_stmt_execute($update_stmt)) {
                        $message = "Stock received successfully! New stock: " . $new_stock;
                        $message_type = "success";
                        
                        // Also record in stock table
                        $stock_record = mysqli_prepare($conn, "INSERT INTO stock (product_id, type, quantity) VALUES (?, 'IN', ?)");
                        mysqli_stmt_bind_param($stock_record, "ii", $request['product_id'], $request['quantity']);
                        mysqli_stmt_execute($stock_record);
                        mysqli_stmt_close($stock_record);
                    } else {
                        throw new Exception("Error releasing stock: " . mysqli_error($conn));
                    }
                    mysqli_stmt_close($update_stmt);
                }
                
                mysqli_commit($conn);
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = $e->getMessage();
                $message_type = "error";
            }
        }
    }
}



// Pagination settings
$records_per_page = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_filter = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build WHERE clause
$where_conditions = [];
$params = [];
$types = "";

if(!empty($status_filter) && $status_filter != 'all') {
    $where_conditions[] = "sr.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if(!empty($search_filter)) {
    $where_conditions[] = "(u.username LIKE ? OR p.product_name LIKE ? OR p.brand LIKE ? OR s.supplier_name LIKE ?)";
    $search_param = "%$search_filter%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

$where_clause = "";
if(!empty($where_conditions)) {
    $where_clause = " WHERE " . implode(" AND ", $where_conditions);
}

// Get total records for pagination
$count_query = "SELECT COUNT(*) as total 
                FROM stock_requests sr
                JOIN users u ON sr.user_id = u.id
                JOIN products p ON sr.product_id = p.product_id
                LEFT JOIN suppliers s ON sr.supplier_id = s.supplier_id" . $where_clause;
$count_stmt = mysqli_prepare($conn, $count_query);
if($count_stmt) {
    if(!empty($params)) {
        mysqli_stmt_bind_param($count_stmt, $types, ...$params);
    }
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
    mysqli_stmt_close($count_stmt);
} else {
    $total_records = 0;
}
$total_pages = ceil($total_records / $records_per_page);

// Get requests with user (you), product, and supplier details
$query = "SELECT sr.*, u.username, u.role, p.product_name, p.brand, p.price, p.quantity as current_stock, s.supplier_name
          FROM stock_requests sr
          JOIN users u ON sr.user_id = u.id
          JOIN products p ON sr.product_id = p.product_id
          LEFT JOIN suppliers s ON sr.supplier_id = s.supplier_id" . 
          $where_clause . " ORDER BY 
          CASE WHEN sr.status = 'pending' THEN 1
               WHEN sr.status = 'approved' THEN 2
               WHEN sr.status = 'released' THEN 3
               ELSE 4 END,
          sr.request_date DESC LIMIT ? OFFSET ?";

$params[] = $records_per_page;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $query);
if($stmt) {
    if(!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = false;
}

// Get statistics
$stats = ['pending' => 0, 'approved' => 0, 'released' => 0, 'rejected' => 0];
$stats_query = "SELECT 
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'released' THEN 1 ELSE 0 END) as released,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                FROM stock_requests";
$stats_result = mysqli_query($conn, $stats_query);
if($stats_result && mysqli_num_rows($stats_result) > 0) {
    $stats = mysqli_fetch_assoc($stats_result);
}

// Get products for dropdown
$products_dropdown = mysqli_query($conn, "SELECT product_id, product_name, brand, quantity, price FROM products ORDER BY product_name");

// Get suppliers for dropdown
$suppliers_dropdown = mysqli_query($conn, "SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Requests - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .requests-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }

        .page-header p {
            color: #94a3b8;
            margin-top: -10px;
            width: 100%;
        }

        /* Create Request Button */
        .create-request-btn {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .create-request-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }

        /* Request Modal */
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
            background: #141b26;
            margin: 5% auto;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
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

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .close-modal {
            font-size: 28px;
            cursor: pointer;
            color: #94a3b8;
            transition: color 0.2s;
        }

        .close-modal:hover {
            color: #ef4444;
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

        .form-group select, .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #2a3441;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group select:focus, .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #2dd4bf;
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .submit-btn {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #141b26;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
            transition: transform 0.2s;
            border-left: 4px solid;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
        }

        .stat-card.pending { border-left-color: #f59e0b; }
        .stat-card.approved { border-left-color: #2dd4bf; }
        .stat-card.released { border-left-color: #10b981; }
        .stat-card.rejected { border-left-color: #ef4444; }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #e2e8f0;
        }

        .stat-label {
            color: #94a3b8;
            font-size: 14px;
            margin-top: 5px;
        }

        /* Filter Bar */
        .filter-section {
            background: #141b26;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
        }

        .filter-bar {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-group label {
            font-weight: 500;
            color: #94a3b8;
        }

        .filter-group select, .filter-group input {
            padding: 8px 15px;
            border: 2px solid #2a3441;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.2s;
        }

        .filter-group select:focus, .filter-group input:focus {
            outline: none;
            border-color: #2dd4bf;
        }

        .filter-btn {
            padding: 8px 20px;
            background: linear-gradient(135deg, #2dd4bf 0%, #0f766e 100%);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(45, 212, 191, 0.3);
        }

        .reset-btn {
            background: #94a3b8;
        }

        .reset-btn:hover {
            background: #94a3b8;
        }

        /* Requests Table */
        .requests-table-container {
            background: #141b26;
            border-radius: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
            overflow-x: auto;
        }

        .requests-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .requests-table th {
            background: #141b26;
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            color: #94a3b8;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #2a3441;
        }

        .requests-table td {
            padding: 16px 20px;
            border-bottom: 1px solid #1c2530;
            color: #cbd5e1;
            vertical-align: middle;
        }

        .requests-table tr:hover td {
            background: #141b26;
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: rgba(245,158,11,0.12);
            color: #fbbf24;
        }

        .status-approved {
            background: rgba(45,212,191,0.12);
            color: #0f766e;
        }

        .status-released {
            background: rgba(16,185,129,0.12);
            color: #34d399;
        }

        .status-rejected {
            background: rgba(239,68,68,0.12);
            color: #f87171;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-approve {
            background: rgba(16,185,129,0.12);
            color: #34d399;
        }

        .btn-approve:hover {
            background: #10b981;
            color: white;
        }

        .btn-reject {
            background: rgba(239,68,68,0.12);
            color: #f87171;
        }

        .btn-reject:hover {
            background: #ef4444;
            color: white;
        }

        .btn-release {
            background: rgba(45,212,191,0.12);
            color: #0f766e;
        }

        .btn-release:hover {
            background: #2dd4bf;
            color: white;
        }

        .btn-view {
            background: #1c2530;
            color: #94a3b8;
        }

        .btn-view:hover {
            background: #94a3b8;
            color: white;
        }

        /* Action Modal */
        .action-modal .modal-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .action-modal .request-details {
            background: #141b26;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .action-modal .request-details p {
            margin: 8px 0;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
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

        .alert-warning {
            background: rgba(245,158,11,0.12);
            color: #fbbf24;
            border-left: 4px solid #f59e0b;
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

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .pagination {
            display: flex;
            gap: 5px;
        }

        .page-link {
            padding: 8px 14px;
            border-radius: 8px;
            background: #141b26;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid #2a3441;
        }

        .page-link:hover, .page-link.active {
            background: #2dd4bf;
            color: white;
            border-color: #2dd4bf;
        }

        .entries-info {
            color: #94a3b8;
            font-size: 14px;
        }

        .empty-state {
            text-align: center;
            padding: 60px;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                justify-content: space-between;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="requests-container">
            <!-- Header -->
            <div class="page-header">
                <div>
                    <h1>
                        <i class="fas fa-clipboard-list" style="color: #2dd4bf;"></i>
                        Stock Requests 
                    </h1>
                    
                </div>
                <button class="create-request-btn" onclick="openCreateModal()">
                    <i class="fas fa-plus"></i> Create Request
                </button>
            </div>

            <!-- Alert Messages -->
            <?php if($request_message): ?>
                <div class="alert alert-<?php echo $request_message_type; ?>">
                    <i class="fas <?php echo $request_message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo $request_message; ?>
                </div>
            <?php endif; ?>

            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : ($message_type == 'warning' ? 'fa-exclamation-triangle' : 'fa-exclamation-circle'); ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if(isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card pending">
                    <div class="stat-value"><?php echo $stats['pending'] ?? 0; ?></div>
                    <div class="stat-label">Pending Requests</div>
                </div>
                <div class="stat-card approved">
                    <div class="stat-value"><?php echo $stats['approved'] ?? 0; ?></div>
                    <div class="stat-label">Approved (Suppliers will deliver)</div>
                </div>
                <div class="stat-card released">
                    <div class="stat-value"><?php echo $stats['released'] ?? 0; ?></div>
                    <div class="stat-label">Received (Stock IN)</div>
                </div>
                <div class="stat-card rejected">
                    <div class="stat-value"><?php echo $stats['rejected'] ?? 0; ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" class="filter-bar">
                    <div class="filter-group">
                        <label>Status:</label>
                        <select name="status">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Requests</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="released" <?php echo $status_filter == 'released' ? 'selected' : ''; ?>>Received</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Search:</label>
                        <input type="text" name="search" placeholder="Product, brand, or supplier..." value="<?php echo htmlspecialchars($search_filter); ?>">
                    </div>
                    
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Apply
                    </button>
                    
                    <a href="requests.php" class="filter-btn reset-btn">
                        <i class="fas fa-sync-alt"></i> Reset
                    </a>
                </form>
            </div>

            <!-- Requests Table -->
            <div class="requests-table-container">
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Requested By</th>
                            <th>Supplier</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Reason</th>
                            <th>Current Stock</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($result && mysqli_num_rows($result) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>#<?php echo str_pad($row['request_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['username']); ?></strong>
                                        <div style="font-size: 12px; color: #94a3b8;"><?php echo ucfirst($row['role']); ?></div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['supplier_name'] ?? 'Not assigned'); ?></strong>
                                        <div style="font-size: 12px; color: #94a3b8;">Supplier</div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['product_name']); ?></strong>
                                        <div style="font-size: 12px; color: #94a3b8;"><?php echo htmlspecialchars($row['brand']); ?></div>
                                    </td>
                                    <td><?php echo $row['quantity']; ?></td>
                                    <td style="max-width: 200px;">
                                        <div class="reason-text" title="<?php echo htmlspecialchars($row['reason']); ?>">
                                            <?php echo htmlspecialchars(substr($row['reason'], 0, 50)) . (strlen($row['reason']) > 50 ? '...' : ''); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        $stock = $row['current_stock'];
                                        if($stock <= 0) {
                                            echo '<span style="color: #ef4444;">0 (Out of stock)</span>';
                                        } elseif($stock <= 5) {
                                            echo '<span style="color: #f59e0b;">' . $stock . ' (Low)</span>';
                                        } else {
                                            echo '<span style="color: #10b981;">' . $stock . '</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $row['status']; ?>">
                                            <i class="fas <?php 
                                                echo $row['status'] == 'pending' ? 'fa-clock' : 
                                                    ($row['status'] == 'approved' ? 'fa-check-circle' : 
                                                    ($row['status'] == 'released' ? 'fa-box-open' : 'fa-times-circle')); 
                                            ?>"></i>
                                            <?php 
                                            if($row['status'] == 'pending') echo 'Pending';
                                            elseif($row['status'] == 'approved') echo 'Approved';
                                            elseif($row['status'] == 'released') echo 'Received';
                                            else echo 'Rejected';
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="white-space: nowrap;">
                                            <?php echo date('M d, Y', strtotime($row['request_date'])); ?>
                                            <div style="font-size: 11px; color: #94a3b8;"><?php echo date('h:i A', strtotime($row['request_date'])); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if($row['status'] == 'pending'): ?>
                                                <button class="action-btn btn-approve" onclick="openActionModal(<?php echo $row['request_id']; ?>, 'approve', '<?php echo addslashes($row['product_name']); ?>', <?php echo $row['quantity']; ?>, <?php echo $row['current_stock']; ?>)">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                                <button class="action-btn btn-reject" onclick="openActionModal(<?php echo $row['request_id']; ?>, 'reject', '<?php echo addslashes($row['product_name']); ?>', <?php echo $row['quantity']; ?>, <?php echo $row['current_stock']; ?>)">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            <?php elseif($row['status'] == 'approved'): ?>
                                                <button class="action-btn btn-release" onclick="openActionModal(<?php echo $row['request_id']; ?>, 'release', '<?php echo addslashes($row['product_name']); ?>', <?php echo $row['quantity']; ?>, <?php echo $row['current_stock']; ?>)">
                                                    <i class="fas fa-truck"></i> Receive Stock
                                                </button>
                                            <?php endif; ?>
                                            <button class="action-btn btn-view" onclick="viewDetails(<?php echo htmlspecialchars(json_encode($row)); ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>No stock requests found</p>
                                        <small>Create a request to restock your inventory from suppliers</small>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination-container">
                <div class="entries-info">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> requests
                </div>
                <div class="pagination">
                    <?php 
                    $query_params = [];
                    if($status_filter && $status_filter != 'all') $query_params['status'] = $status_filter;
                    if($search_filter) $query_params['search'] = $search_filter;
                    $query_string = http_build_query($query_params);
                    ?>
                    
                    <?php if($page > 1): ?>
                        <a href="?page=<?php echo $page-1; ?>&<?php echo $query_string; ?>" class="page-link">← Prev</a>
                    <?php endif; ?>
                    
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == $page): ?>
                            <span class="page-link active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&<?php echo $query_string; ?>" class="page-link"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if($page < $total_pages): ?>
                        <a href="?page=<?php echo $page+1; ?>&<?php echo $query_string; ?>" class="page-link">Next →</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Create Request Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle" style="color: #10b981;"></i> Create Stock Request</h3>
                <span class="close-modal" onclick="closeCreateModal()">&times;</span>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Select Product *</label>
                    <select name="product_id" required>
                        <option value="">-- Choose a product --</option>
                        <?php while($p = mysqli_fetch_assoc($products_dropdown)): ?>
                            <option value="<?php echo $p['product_id']; ?>">
                                <?php echo htmlspecialchars($p['product_name'] . ' (' . $p['brand'] . ') - Stock: ' . $p['quantity']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Select Supplier *</label>
                    <select name="supplier_id" required>
                        <option value="">-- Choose a supplier --</option>
                        <?php while($s = mysqli_fetch_assoc($suppliers_dropdown)): ?>
                            <option value="<?php echo $s['supplier_id']; ?>">
                                <?php echo htmlspecialchars($s['supplier_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Quantity *</label>
                    <input type="number" name="quantity" min="1" required placeholder="Enter quantity to request">
                </div>
                
                <div class="form-group">
                    <label>Reason</label>
                    <textarea name="reason" placeholder="Why do you need this stock? (e.g., Low stock, Customer demand, etc.)"></textarea>
                </div>
                
                <button type="submit" name="create_request" class="submit-btn">Submit Request</button>
            </form>
        </div>
    </div>

    <!-- Action Modal -->
    <div id="actionModal" class="modal action-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Confirm Action</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" id="actionForm">
                <input type="hidden" name="request_id" id="request_id">
                <input type="hidden" name="action" id="action_type">
                
                <div class="request-details" id="requestDetails">
                    <p><strong>Product:</strong> <span id="detailProduct"></span></p>
                    <p><strong>Quantity:</strong> <span id="detailQuantity"></span></p>
                    <p><strong>Current Stock:</strong> <span id="detailStock"></span></p>
                </div>
                
                <div class="form-group" id="notesGroup">
                    <label>Notes (Optional):</label>
                    <textarea name="notes" id="notes" rows="3" placeholder="Add any notes or comments..."></textarea>
                </div>
                
                <div class="modal-buttons" style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="submit" class="filter-btn" id="confirmBtn">Confirm</button>
                    <button type="button" class="filter-btn reset-btn" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Request Details</h3>
                <span class="close-modal" onclick="closeViewModal()">&times;</span>
            </div>
            <div id="viewDetailsContent"></div>
            <div class="modal-buttons" style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="filter-btn reset-btn" onclick="closeViewModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        // Create Request Modal functions
        function openCreateModal() {
            document.getElementById('createModal').style.display = 'block';
        }
        
        function closeCreateModal() {
            document.getElementById('createModal').style.display = 'none';
        }

        // Action Modal functions
        function openActionModal(requestId, action, productName, quantity, stock) {
            document.getElementById('request_id').value = requestId;
            document.getElementById('action_type').value = action;
            document.getElementById('detailProduct').innerText = productName;
            document.getElementById('detailQuantity').innerText = quantity;
            document.getElementById('detailStock').innerText = stock;
            
            const modalTitle = document.getElementById('modalTitle');
            const confirmBtn = document.getElementById('confirmBtn');
            
            if(action === 'approve') {
                modalTitle.innerHTML = '<i class="fas fa-check-circle"></i> Approve Request';
                confirmBtn.innerHTML = '<i class="fas fa-check"></i> Approve Request';
                confirmBtn.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
                document.getElementById('notesGroup').style.display = 'block';
            } else if(action === 'reject') {
                modalTitle.innerHTML = '<i class="fas fa-times-circle"></i> Reject Request';
                confirmBtn.innerHTML = '<i class="fas fa-times"></i> Reject Request';
                confirmBtn.style.background = 'linear-gradient(135deg, #ef4444 0%, #ef4444 100%)';
                document.getElementById('notesGroup').style.display = 'block';
            } else if(action === 'release') {
                modalTitle.innerHTML = '<i class="fas fa-truck"></i> Receive Stock';
                confirmBtn.innerHTML = '<i class="fas fa-truck"></i> Receive Stock';
                confirmBtn.style.background = 'linear-gradient(135deg, #2dd4bf 0%, #0d9488 100%)';
                document.getElementById('notesGroup').style.display = 'block';
            }
            
            document.getElementById('actionModal').style.display = 'block';
        }
        
        function viewDetails(request) {
            const content = `
                <div class="request-details">
                    <p><strong>Request ID:</strong> #${String(request.request_id).padStart(5, '0')}</p>
                    <p><strong>Requested By:</strong> ${escapeHtml(request.username)} (${request.role})</p>
                    <p><strong>Supplier:</strong> ${escapeHtml(request.supplier_name || 'Not assigned')}</p>
                    <p><strong>Product:</strong> ${escapeHtml(request.product_name)}</p>
                    <p><strong>Brand:</strong> ${escapeHtml(request.brand)}</p>
                    <p><strong>Quantity Requested:</strong> ${request.quantity}</p>
                    <p><strong>Current Stock:</strong> ${request.current_stock}</p>
                    <p><strong>Reason:</strong> ${escapeHtml(request.reason || 'No reason provided')}</p>
                    <p><strong>Status:</strong> <span class="status-badge status-${request.status}">${request.status.toUpperCase()}</span></p>
                    <p><strong>Request Date:</strong> ${new Date(request.request_date).toLocaleString()}</p>
                    ${request.approved_date ? `<p><strong>Approved Date:</strong> ${new Date(request.approved_date).toLocaleString()}</p>` : ''}
                    ${request.released_date ? `<p><strong>Received Date:</strong> ${new Date(request.released_date).toLocaleString()}</p>` : ''}
                    ${request.notes ? `<p><strong>Notes:</strong> ${escapeHtml(request.notes)}</p>` : ''}
                </div>
            `;
            document.getElementById('viewDetailsContent').innerHTML = content;
            document.getElementById('viewModal').style.display = 'block';
        }
        
        function escapeHtml(str) {
            if(!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if(m === '&') return '&amp;';
                if(m === '<') return '&lt;';
                if(m === '>') return '&gt;';
                return m;
            });
        }
        
        function closeModal() {
            document.getElementById('actionModal').style.display = 'none';
            document.getElementById('notes').value = '';
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const createModal = document.getElementById('createModal');
            const actionModal = document.getElementById('actionModal');
            const viewModal = document.getElementById('viewModal');
            
            if (event.target == createModal) closeCreateModal();
            if (event.target == actionModal) closeModal();
            if (event.target == viewModal) closeViewModal();
        }
        
        // Auto-dismiss alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>