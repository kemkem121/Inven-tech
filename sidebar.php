<?php
$__current = basename($_SERVER['PHP_SELF']);
function nav_active($file, $current){ return $file === $current ? 'active' : ''; }
?>
<div class="sidebar">
    <div class="brand">
        <img src="InvenTech.png" alt="Company Logo" width="50" height="50">
        <div class="name">Inven<span>tech</span></div>
    </div>
    <nav>
        <a class="nav-link <?php echo nav_active('index.php', $__current); ?>" href="index.php">
            <span class="ic"><img src="house.png" alt="Company Logo" width="20" height="20"></span> Dashboard
        </a>
        <a class="nav-link <?php echo nav_active('products.php', $__current); ?>" href="products.php">
            <span class="ic"><img src="package-box2.png" alt="Company Logo" width="20" height="20"></span> Products
        </a>
        <a class="nav-link <?php echo nav_active('categories.php', $__current); ?>" href="categories.php">
            <img src="document.png" alt="Company Logo" width="20" height="20">Categories
        </a>
        <a class="nav-link <?php echo nav_active('suppliers.php', $__current); ?>" href="suppliers.php">
            <span class="ic"><img src="partnership.png" alt="Company Logo" width="25" height="25"></span> Suppliers
        </a>
        <a class="nav-link <?php echo nav_active('stock.php', $__current); ?>" href="stock.php">
            <span class="ic"><img src="document.png" alt="Company Logo" width="20" height="20"></span> Stock Movement
        </a>
        <a class="nav-link <?php echo nav_active('requests.php', $__current); ?>" href="requests.php">
            <span class="ic"><img src="compare.png" alt="Company Logo" width="20" height="20"></span> Requests
        </a>
        
    </nav>
    <div class="sidebar-footer">
        <?php if(isset($_SESSION['user'])): ?>
        <div class="user-chip">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['user'], 0, 1)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user']); ?></span>
        </div>
        <?php endif; ?>
        <a class="nav-link" href="logout.php"><span class="ic">🚪</span> Logout</a>
    </div>
</div>
