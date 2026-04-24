<?php
// ============================================================
//  bill.php — Show Bill / Invoice after order
// ============================================================
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$bill_id = isset($_GET['bill_id']) ? (int)$_GET['bill_id'] : 0;

// Load bill + order + user details
$stmt = $pdo->prepare("
    SELECT b.*, o.order_id, o.ordered_at, o.status,
           u.name AS customer_name, u.email, u.phone, u.address
    FROM bills b
    JOIN orders o ON b.order_id = o.order_id
    JOIN users  u ON o.user_id  = u.user_id
    WHERE b.bill_id = ? AND o.user_id = ?
");
$stmt->execute([$bill_id, $_SESSION['user_id']]);
$bill = $stmt->fetch();

if (!$bill) {
    die("Bill not found.");
}

// Load all items in this order
$stmt = $pdo->prepare("
    SELECT oi.*, p.name AS product_name, p.image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");
$stmt->execute([$bill['order_id']]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bill #<?= htmlspecialchars($bill['bill_number']) ?> — Shiv Enterprises</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .bill-box { box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
</head>
<body>
<nav class="navbar no-print">
    <div class="nav-brand">⚡ Shiv Enterprises</div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="my-orders.php">My Orders</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="bill-box">

        <!-- Bill Header -->
        <div class="bill-header">
            <div>
                <h1>⚡ Shiv Enterprises</h1>
                <p>Electronics Shop, Nagpur, Maharashtra</p>
                <p>GSTIN: 27XXXXX0000X1ZX</p>
            </div>
            <div class="bill-meta">
                <h2>TAX INVOICE</h2>
                <p><strong>Bill No:</strong> <?= htmlspecialchars($bill['bill_number']) ?></p>
                <p><strong>Date:</strong> <?= date('d M Y', strtotime($bill['generated_at'])) ?></p>
                <p><strong>Status:</strong>
                    <span class="badge-paid"><?= strtoupper($bill['payment_status']) ?></span>
                </p>
            </div>
        </div>

        <hr>

        <!-- Customer Details -->
        <div class="bill-customer">
            <h4>Bill To:</h4>
            <p><strong><?= htmlspecialchars($bill['customer_name']) ?></strong></p>
            <p><?= htmlspecialchars($bill['email']) ?></p>
            <p><?= htmlspecialchars($bill['phone']) ?></p>
            <p><?= htmlspecialchars($bill['address']) ?></p>
        </div>

        <hr>

        <!-- Items Table -->
        <table class="bill-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td>₹<?= number_format($item['unit_price'], 2) ?></td>
                <td>₹<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align:right;"><strong>Subtotal</strong></td>
                    <td>₹<?= number_format($bill['subtotal'], 2) ?></td>
                </tr>
                <tr>
                    <td colspan="4" style="text-align:right;">GST (<?= $bill['gst_percent'] ?>%)</td>
                    <td>₹<?= number_format($bill['gst_amount'], 2) ?></td>
                </tr>
                <tr class="total-row">
                    <td colspan="4" style="text-align:right;"><strong>Total Paid</strong></td>
                    <td><strong>₹<?= number_format($bill['total_amount'], 2) ?></strong></td>
                </tr>
            </tfoot>
        </table>

        <!-- Footer -->
        <div class="bill-footer">
            <p>Thank you for shopping at Shiv Enterprises!</p>
            <p style="font-size:12px; color:#888;">This is a computer-generated invoice. No signature required.</p>
        </div>

        <!-- Print / Actions -->
        <div class="bill-actions no-print">
            <button onclick="window.print()" class="btn-primary">🖨 Print / Save as PDF</button>
            <a href="my-orders.php" class="btn-secondary">View All Orders</a>
            <a href="index.php"     class="btn-secondary">Continue Shopping</a>
        </div>

    </div>
</div>
</body>
</html>
