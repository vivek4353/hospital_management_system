<?php
// Simple test to verify database connection and table creation
echo "<h1>Hospital Management System - Database Test</h1>";

try {
    require_once 'db.php';
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Check if tables were created
    $tables = ['users', 'patients', 'doctors', 'appointments', 'bills', 'bill_items'];
    $allTablesExist = true;
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Table '$table' does not exist</p>";
            $allTablesExist = false;
        }
    }
    
    // Check if admin user exists
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
    $adminExists = $stmt->fetch()['count'] > 0;
    
    if ($adminExists) {
        echo "<p style='color: green;'>✓ Admin user exists</p>";
        echo "<p><strong>Default login credentials (if authentication is enabled):</strong><br>";
        echo "Username: admin<br>";
        echo "Password: admin123</p>";
        echo "<p style='color: orange;'><strong>Note:</strong> Login is currently bypassed for demo purposes. Any credentials will work.</p>";
    } else {
        echo "<p style='color: red;'>✗ Admin user not found</p>";
    }
    
    if ($allTablesExist && $adminExists) {
        echo "<h2 style='color: green;'>✅ System is ready to use!</h2>";
        echo "<p><a href='index.php'>Go to Login Page</a></p>";
    } else {
        echo "<h2 style='color: orange;'>⚠ System needs setup</h2>";
        echo "<p>Please check database permissions or run the setup manually.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database error: " . $e->getMessage() . "</p>";
    echo "<p>Please ensure:</p>";
    echo "<ul>";
    echo "<li>MySQL server is running</li>";
    echo "<li>MySQL user 'root' has permission to create databases</li>";
    echo "<li>No password is set for root user (or update db.php)</li>";
    echo "</ul>";
}
?>
