<?php
echo "<h1>Hospital Management System - Setup Test</h1>";
echo "<p>Testing PHP environment...</p>";

// Check PHP version
echo "<p>PHP Version: " . phpversion() . "</p>";

// Check if MySQL extension is available
if (extension_loaded('pdo_mysql')) {
    echo "<p style='color: green;'>✓ PDO MySQL extension is loaded</p>";
} else {
    echo "<p style='color: red;'>✗ PDO MySQL extension not loaded</p>";
}

// Test database connection
echo "<h2>Database Connection Test</h2>";
try {
    $host = 'localhost';
    $dbname = 'hospital_management_v2';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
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
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Common solutions:</p>";
    echo "<ul>";
    echo "<li>Make sure MySQL server is running</li>";
    echo "<li>Check if MySQL root user has no password (or update db.php)</li>";
    echo "<li>Create database manually: CREATE DATABASE hospital_management_v2;</li>";
    echo "</ul>";
}

// Check file structure
echo "<h2>File Structure Check</h2>";
$required_files = [
    'index.php',
    'dashboard.php',
    'patients.php',
    'doctors.php',
    'appointments.php',
    'billing.php',
    'reports.php',
    'users.php',
    'logout.php',
    'db.php',
    'functions.php',
    'css/style.css',
    'js/script.js'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $file exists</p>";
    } else {
        echo "<p style='color: red;'>✗ $file missing</p>";
    }
}

echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>Open <a href='index.php'>index.php</a> in your browser</li>";
echo "<li>Use username: <strong>admin</strong> and password: <strong>admin123</strong></li>";
echo "<li>If database connection fails, check MySQL is running</li>";
echo "</ol>";
?>

