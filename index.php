<?php
// ============================================================
//  index.php — Homepage / Product Listing
// ============================================================
session_start();
require_once 'includes/db.php';

// Get all categories for filter buttons
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

// Get products — filter by category if selected
$cat_filter = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;

if ($cat_filter > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.category_id = ? AND p.stock > 0
    ");
    $stmt->execute([$cat_filter]);
} else {
    $stmt = $pdo->query("
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.stock > 0
    ");
}
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shiv Enterprises — Electronics Shop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar">
    <div class="nav-brand">⚡ Shiv Enterprises</div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="cart.php">🛒 Cart</a>
            <a href="my-orders.php">My Orders</a>
            <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>

<!-- ===== HERO ===== -->
<div class="hero">
    <h1>Best Electronics in Nagpur</h1>
    <p>Mobiles · Laptops · TVs · Accessories — at unbeatable prices</p>
</div>

<!-- ===== CATEGORY FILTER ===== -->
<div class="container">
    <div class="filter-bar">
        <a href="index.php" class="filter-btn <?= $cat_filter === 0 ? 'active' : '' ?>">All</a>
        <?php foreach ($categories as $cat): ?>
            <a href="?cat=<?= $cat['category_id'] ?>"
               class="filter-btn <?= $cat_filter === (int)$cat['category_id'] ? 'active' : '' ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- ===== PRODUCT GRID ===== -->
    <div class="product-grid">
        <?php if (empty($products)): ?>
            <p>No products found.</p>
        <?php endif; ?>

        <?php foreach ($products as $p): ?>
        <div class="product-card">
            <div class="product-img">
                <!-- If no image, show placeholder -->
                <img src="assets/images/<?= htmlspecialchars($p['image'] ?? 'placeholder.jpg') ?>"
                     alt="<?= htmlspecialchars($p['name']) ?>"
                     onerror="this.src='assets/images/placeholder.jpg'">
            </div>
            <div class="product-info">
                <span class="product-category"><?= htmlspecialchars($p['category_name']) ?></span>
                <h3><?= htmlspecialchars($p['name']) ?></h3>
                <p class="product-desc"><?= htmlspecialchars($p['description']) ?></p>
                <div class="product-footer">
                    <span class="price">₹<?= number_format($p['price'], 2) ?></span>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form method="POST" action="cart.php">
                            <input type="hidden" name="action"     value="add">
                            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                            <button type="submit" class="btn-add-cart">Add to Cart</button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn-add-cart">Login to Buy</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<footer class="footer">
    <p>© 2024 Shiv Enterprises, Nagpur. All rights reserved.</p>
</footer>
</body>
</html>
