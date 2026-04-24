<?php
// ============================================================
//  admin/dashboard.php — Admin Panel
// ============================================================
session_start();
require_once '../includes/db.php';

// Only allow admins
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Dashboard stats
$total_orders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue  = $pdo->query("SELECT SUM(final_amount) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_users    = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

// Recent orders
$recent_orders = $pdo->query("
    SELECT o.order_id, o.final_amount, o.status, o.ordered_at,
           u.name AS customer_name, b.bill_number
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    LEFT JOIN bills b ON o.order_id = b.order_id
    ORDER BY o.ordered_at DESC
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard — Shiv Enterprises</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">⚡ Shiv Enterprises — Admin</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="orders.php">All Orders</a>
        <a href="../logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <h2 style="margin: 2rem 0 1rem;">Admin Dashboard</h2>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $total_orders ?></div>
            <div class="stat-label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">₹<?= number_format($total_revenue ?? 0, 0) ?></div>
            <div class="stat-label">Total Revenue</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_products ?></div>
            <div class="stat-label">Products</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_users ?></div>
            <div class="stat-label">Customers</div>
        </div>
    </div>

    <!-- Recent Orders -->
    <h3 style="margin: 2rem 0 1rem;">Recent Orders</h3>
    <table class="orders-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Bill No</th>
                <th>Amount</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($recent_orders as $order): ?>
        <tr>
            <td>#<?= $order['order_id'] ?></td>
            <td><?= htmlspecialchars($order['customer_name']) ?></td>
            <td><?= htmlspecialchars($order['bill_number'] ?? '—') ?></td>
            <td>₹<?= number_format($order['final_amount'], 2) ?></td>
            <td><?= date('d M Y', strtotime($order['ordered_at'])) ?></td>
            <td>
                <span class="status-badge status-<?= $order['status'] ?>">
                    <?= ucfirst($order['status']) ?>
                </span>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
