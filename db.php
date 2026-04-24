<?php
// ============================================================
//  db.php — Database Connection
//  Include this file in every PHP page that needs the database
//  Usage: require_once 'includes/db.php';
// ============================================================

$host     = 'sql300.infinityfree.com';   // ✅ from screen
$dbname   = 'if0_41506107_shiv';          // ← replace XXX with what you named it
$username = 'if0_41506107';              // ✅ from screen
$password = 'Shweta07A';                 // ✅ your password

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );
    // Show errors during development
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Return rows as associative arrays
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
