<?php
// Add this to your existing config.php
define('APP_NAME', 'Inventory System');
define('DEBUG_MODE', false);

// Database config
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pc_inventory');

// Pagination
define('RECORDS_PER_PAGE', 10);

// Low stock threshold
define('LOW_STOCK_THRESHOLD', 5);

// SECURITY: Passcode for product operations
define('PRODUCT_PASSCODE', 'kimbahotiti'); // Change this to your desired passcode
?>