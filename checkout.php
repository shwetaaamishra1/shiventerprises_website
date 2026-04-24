<?php
// ============================================================
//  checkout.php — Place Order + Generate Bill
// ============================================================
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Empty cart = go back
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error   = '';

// Load cart items from DB
$ids         = implode(',', array_keys($_SESSION['cart']));
$db_products = $pdo->query("SELECT * FROM products WHERE product_id IN ($ids)")->fetchAll();

$cart_items = [];
$subtotal   = 0;
foreach ($db_products as $p) {
    $qty   = $_SESSION['cart'][$p['product_id']];
    $total = $p['price'] * $qty;
    $cart_items[] = array_merge($p, ['qty' => $qty, 'line_total' => $total]);
    $subtotal += $total;
}

$gst_amount  = $subtotal * 0.18;
$grand_total = $subtotal + $gst_amount;

// ---- Place Order on POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Use a transaction so everything saves together or nothing does
    try {
        $pdo->beginTransaction();

        // 1. Insert into orders table
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, total_amount, gst_amount, final_amount, status)
            VALUES (?, ?, ?, ?, 'confirmed')
        ");
        $stmt->execute([$user_id, $subtotal, $gst_amount, $grand_total]);
        $order_id = $pdo->lastInsertId();

        // 2. Insert each item into order_items and reduce stock
        foreach ($cart_items as $item) {
            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$order_id, $item['product_id'], $item['qty'], $item['price']]);

            // Reduce stock
            $pdo->prepare("UPDATE products SET stock = stock - ? WHERE product_id = ?")
                ->execute([$item['qty'], $item['product_id']]);
        }

        // 3. Generate a unique bill number: SHIV-YYYY-XXXX
        $bill_number = 'SHIV-' . date('Y') . '-' . str_pad($order_id, 4, '0', STR_PAD_LEFT);

        // 4. Insert into bills table
        $stmt = $pdo->prepare("
            INSERT INTO bills (order_id, bill_number, subtotal, gst_percent, gst_amount, total_amount, payment_status)
            VALUES (?, ?, ?, 18.00, ?, ?, 'paid')
        ");
        $stmt->execute([$order_id, $bill_number, $subtotal, $gst_amount, $grand_total]);
        $bill_id = $pdo->lastInsertId();

        // All good — commit
        $pdo->commit();

        // Clear the cart
        $_SESSION['cart'] = [];

        // Go to bill page
        header("Location: bill.php?bill_id=$bill_id");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Order failed. Please try again. (" . $e->getMessage() . ")";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout — Shiv Enterprises</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">⚡ Shiv Enterprises</div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="cart.php">Back to Cart</a>
    </div>
</nav>

<div class="container">
    <h2 style="margin: 2rem 0 1rem;">Review & Place Order</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="checkout-layout">
        <!-- Order Items Review -->
        <div class="checkout-items">
            <h3>Items in your order</h3>
            <table class="cart-table">
                <thead>
                    <tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr>
                </thead>
                <tbody>
                <?php foreach ($cart_items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= $item['qty'] ?></td>
                    <td>₹<?= number_format($item['price'], 2) ?></td>
                    <td>₹<?= number_format($item['line_total'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Payment Summary -->
        <div class="cart-summary">
            <h3>Payment Summary</h3>
            <div class="summary-row">
                <span>Subtotal</span>
                <span>₹<?= number_format($subtotal, 2) ?></span>
            </div>
            <div class="summary-row">
                <span>GST @ 18%</span>
                <span>₹<?= number_format($gst_amount, 2) ?></span>
            </div>
            <div class="summary-row total-row">
                <span>Total Payable</span>
                <span>₹<?= number_format($grand_total, 2) ?></span>
            </div>

            <form method="POST">
                <button type="submit" class="btn-primary" style="width:100%; margin-top:1rem;">
                    ✓ Confirm & Place Order
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
