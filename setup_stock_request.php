<?php
include "db.php";

// Create stock_requests table
$create_table = "CREATE TABLE IF NOT EXISTS stock_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected', 'released') DEFAULT 'pending',
    request_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    approved_by INT NULL,
    approved_date DATETIME NULL,
    released_date DATETIME NULL,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    INDEX idx_user_status (user_id, status),
    INDEX idx_request_date (request_date)
)";

if(mysqli_query($conn, $create_table)) {
    echo "✅ Stock requests table created successfully!<br>";
} else {
    echo "❌ Error creating table: " . mysqli_error($conn) . "<br>";
}

// Check if table was created
$check = mysqli_query($conn, "SHOW TABLES LIKE 'stock_requests'");
if(mysqli_num_rows($check) > 0) {
    echo "📋 Stock requests table is ready.<br>";
    echo "👥 Staff users can now submit stock requests.<br>";
    echo "🔑 Admin users can approve/reject requests.";
} else {
    echo "⚠️ Please check database permissions.";
}
?>