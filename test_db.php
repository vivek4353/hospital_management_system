<?php
require_once 'db.php';

echo "<h1>Database Connection Test</h1>";

try {
    // Test connection
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
    
    // Check if tables exist
    $tables = ['users', 'patients', 'doctors', 'appointments', 'bills', 'bill_items'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Table '$table' does not exist</p>";
        }
    }
    
    // Check if admin user exists
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
    $adminExists = $stmt->fetch()['count'] > 0;
    
    if ($adminExists) {
        echo "<p style='color: green;'>✓ Admin user exists</p>";
        echo "<p>Default credentials (if authentication is enabled): admin / admin123</p>";
        echo "<p style='color: orange;'><strong>Note:</strong> Login is currently bypassed for demo purposes. Any credentials will work.</p>";
    } else {
        echo "<p style='color: red;'>✗ Admin user not found</p>";
    }
    
    // Show sample data counts
    $tablesToCheck = ['patients', 'doctors', 'appointments', 'bills'];
    foreach ($tablesToCheck as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $count = $stmt->fetch()['count'];
        echo "<p>$table: $count records</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>MySQL server is running</li>";
    echo "<li>Database 'hospital_management' exists</li>";
    echo "<li>MySQL user 'root' has correct permissions</li>";
    echo "</ul>";
}

echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>Open <a href='index.php'>index.php</a> to login</li>";
echo "<li>Use any username and password (e.g., username: demo, password: 123)</li>";
echo "<li>Start adding patients, doctors, and appointments</li>";
echo "</ol>";
?>
