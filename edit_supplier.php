<?php
session_start();
include "db.php";
include "sidebar.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Pagination
$records_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get total records
$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM stock");
$total_records = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get all transactions
$query = "SELECT s.*, p.product_name,
                 CASE WHEN s.type = 'IN' THEN '+' ELSE '-' END as symbol
          FROM stock s
          JOIN products p ON s.product_id = p.product_id
          ORDER BY s.date_added DESC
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
    <title>Stock History</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .history-container { max-width: 1200px; margin: 0 auto; }
        .history-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .history-table { background: #141b26; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.35); }
        .history-table th { background: #1c2530; padding: 15px 20px; color: #94a3b8; text-transform: uppercase; font-size: 13px; }
        .history-table td { padding: 15px 20px; border-bottom: 1px solid #2a3441; color: #e2e8f0; }
        .history-table tr:hover td { background: #1c2530; }
        .text-green { color: #10b981; }
        .text-red { color: #ef4444; }
        .pagination { display: flex; gap: 10px; margin-top: 20px; justify-content: center; }
        .page-link { padding: 8px 14px; border-radius: 8px; background: #141b26; color: #cbd5e1; text-decoration: none; border: 1px solid #2a3441; }
        .page-link.active { background: #2dd4bf; color: white; border-color: #2dd4bf; }
    </style>
</head>
<body>
    <div class="content">
        <div class="history-container">
            <div class="history-header">
                <h2>📊 Full Stock History</h2>
                <a href="stock.php" class="btn-secondary" style="padding: 10px 20px; text-decoration: none;">← Back to Stock</a>
            </div>

            <div class="history-table">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo date('M d, Y H:i:s', strtotime($row['date_added'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['product_name']); ?></strong></td>
                            <td>
                                <span style="background: <?php echo $row['type'] == 'IN' ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)'; ?>; padding: 4px 12px; border-radius: 20px; font-weight: 500;">
                                    <?php echo $row['type']; ?>
                                </span>
                            </td>
                            <td class="<?php echo $row['type'] == 'IN' ? 'text-green' : 'text-red'; ?> font-bold">
                                <?php echo $row['symbol'] . $row['quantity']; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>