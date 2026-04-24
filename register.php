<?php
// ============================================================
//  register.php — New Customer Registration
// ============================================================
session_start();
require_once 'includes/db.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form inputs
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $pass    = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // Basic validation
    if (empty($name) || empty($email) || empty($pass)) {
        $error = "Name, email and password are required.";

    } elseif ($pass !== $confirm) {
        $error = "Passwords do not match.";

    } elseif (strlen($pass) < 6) {
        $error = "Password must be at least 6 characters.";

    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "This email is already registered. Please login.";
        } else {
            // Hash the password (never store plain text passwords)
            $hashed = password_hash($pass, PASSWORD_DEFAULT);

            // Insert new user into database
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password, phone, address, role)
                VALUES (?, ?, ?, ?, ?, 'customer')
            ");
            $stmt->execute([$name, $email, $hashed, $phone, $address]);

            $success = "Account created! You can now login.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register — Shiv Enterprises</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
    <div class="auth-box">
        <h2>Create Account</h2>
        <p class="subtitle">Join Shiv Enterprises</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?>
                <a href="login.php">Login here</a>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Full Name</label>
            <input type="text" name="name" required placeholder="e.g. Rahul Sharma">

            <label>Email Address</label>
            <input type="email" name="email" required placeholder="you@email.com">

            <label>Phone Number</label>
            <input type="text" name="phone" placeholder="10-digit mobile number">

            <label>Delivery Address</label>
            <textarea name="address" rows="2" placeholder="Your full address"></textarea>

            <label>Password</label>
            <input type="password" name="password" required placeholder="Min 6 characters">

            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required placeholder="Repeat password">

            <button type="submit" class="btn-primary">Register</button>
        </form>
        <p class="link-text">Already have an account? <a href="login.php">Login</a></p>
    </div>
</div>
</body>
</html>
