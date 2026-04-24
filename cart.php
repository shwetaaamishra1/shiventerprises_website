<?php
// ============================================================
//  cart.php — Shopping Cart
//  Cart is stored in SESSION (no database needed for cart)
// ============================================================
session_start();
require_once 'includes/db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Initialize cart in session if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ---- Handle Actions ----
$action = $_POST['action'] ?? '';

// ADD item to cart
if ($action === 'add' && isset($_POST['product_id'])) {
    $pid = (int)$_POST['product_id'];
    if (isset($_SESSION['cart'][$pid])) {
        $_SESSION['cart'][$pid]++;   // increase quantity if already in cart
    } else {
        $_SESSION['cart'][$pid] = 1; // add new item
    }
    header("Location: cart.php");
    exit;
}

// REMOVE item from cart
if ($action === 'remove' && isset($_POST['product_id'])) {
    $pid = (int)$_POST['product_id'];
    unset($_SESSION['cart'][$pid]);
    header("Location: cart.php");
    exit;
}

// UPDATE quantity
if ($action === 'update' && isset($_POST['product_id'], $_POST['qty'])) {
    $pid = (int)$_POST['product_id'];
    $qty = (int)$_POST['qty'];
    if ($qty <= 0) {
        unset($_SESSION['cart'][$pid]);
    } else {
        $_SESSION['cart'][$pid] = $qty;
    }
    header("Location: cart.php");
    exit;
}

// ---- Load cart items from database ----
$cart_items = [];
$subtotal   = 0;

if (!empty($_SESSION['cart'])) {
    $ids         = implode(',', array_keys($_SESSION['cart']));
    $db_products = $pdo->query("SELECT * FROM products WHERE product_id IN ($ids)")->fetchAll();

    foreach ($db_products as $p) {
        $qty   = $_SESSION['cart'][$p['product_id']];
        $total = $p['price'] * $qty;
        $cart_items[] = array_merge($p, ['qty' => $qty, 'line_total' => $total]);
        $subtotal += $total;
    }
}

// Calculate GST (18%)
$gst_amount   = $subtotal * 0.18;
$grand_total  = $subtotal + $gst_amount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cart — Shiv Enterprises</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">⚡ Shiv Enterprises</div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="cart.php">🛒 Cart (<?= count($_SESSION['cart']) ?>)</a>
        <a href="my-orders.php">My Orders</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <h2 style="margin: 2rem 0 1rem;">Your Shopping Cart</h2>

    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <p>Your cart is empty.</p>
            <a href="index.php" class="btn-primary">Continue Shopping</a>
        </div>
    <?php else: ?>

    <div class="cart-layout">
        <!-- Cart Items Table -->
        <div class="cart-items">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cart_items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td>₹<?= number_format($item['price'], 2) ?></td>
                    <td>
                        <!-- Update quantity form -->
                        <form method="POST" style="display:flex; gap:4px;">
                            <input type="hidden" name="action"     value="update">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <input type="number"  name="qty" value="<?= $item['qty'] ?>" min="1" max="<?= $item['stock'] ?>" style="width:60px;">
                            <button type="submit" class="btn-small">Update</button>
                        </form>
                    </td>
                    <td>₹<?= number_format($item['line_total'], 2) ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="action"     value="remove">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <button type="submit" class="btn-danger-small">✕</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Order Summary -->
        <div class="cart-summary">
            <h3>Order Summary</h3>
            <div class="summary-row">
                <span>Subtotal</span>
                <span>₹<?= number_format($subtotal, 2) ?></span>
            </div>
            <div class="summary-row">
                <span>GST (18%)</span>
                <span>₹<?= number_format($gst_amount, 2) ?></span>
            </div>
            <div class="summary-row total-row">
                <span>Grand Total</span>
                <span>₹<?= number_format($grand_total, 2) ?></span>
            </div>
            <a href="checkout.php" class="btn-primary" style="display:block; text-align:center; margin-top:1rem;">
                Proceed to Checkout
            </a>
            <a href="index.php" style="display:block; text-align:center; margin-top:0.5rem; color: #666;">
                Continue Shopping
            </a>
        </div>
    </div>

    <?php endif; ?>
</div>
</body>
</html>



