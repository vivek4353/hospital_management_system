<?php
// Database connection
$host = 'localhost';
$dbname = 'hospital_management_v2'; // Changed database name
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If database doesn't exist, attempt to create it
    if ($e->getCode() == 1049) { // Unknown database error code
        try {
            $pdo_temp = new PDO("mysql:host=$host;charset=utf8", $username, $password);
            $pdo_temp->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo_temp->exec("CREATE DATABASE IF NOT EXISTS $dbname");
            $pdo_temp->exec("USE $dbname");
            
            // Reconnect to the newly created database
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch (PDOException $e2) {
            die("Failed to create database: " . $e2->getMessage());
        }
    } else {
        die("Database connection failed: " . $e->getMessage());
    }
}

// Session management
session_start();

// Include functions
require_once 'functions.php';

// Create tables and default admin user if they don't exist
createTables($pdo);
?>
