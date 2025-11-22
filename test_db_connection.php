<?php
require_once 'db.php';

try {
    $stmt = $pdo->query("SELECT * FROM users LIMIT 1");
    $user = $stmt->fetch();
    if ($user) {
        echo "Database connection is working! User found: " . htmlspecialchars($user['full_name']);
    } else {
        echo "No users found in the database.";
    }
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
?>
