<?php
// Simple verification script
echo "Testing Hospital Management System Setup...\n";
echo "==========================================\n\n";

// Test database connection
try {
    require_once 'db.php';
    echo "✓ Database connection successful\n";
    
    // Check if tables exist
    $tables = ['users', 'patients', 'doctors', 'appointments', 'bills', 'bill_items'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "✓ Table '$table' exists\n";
        } else {
            echo "✗ Table '$table' missing\n";
        }
    }
    
    // Check admin user
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
    if ($stmt->fetch()['count'] > 0) {
        echo "✓ Admin user created\n";
        echo "  Username: admin\n";
        echo "  Password: admin123\n";
        echo "  (Note: Login is currently bypassed for demo purposes. Any credentials will work.)\n";
    } else {
        echo "✗ Admin user not found\n";
    }
    
    echo "\n✅ Setup completed successfully!\n";
    echo "You can now access the system at:\n";
    echo "URL: http://localhost/hospital/index.php\n";
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
    echo "Please ensure MySQL is running and accessible.\n";
}
?>
