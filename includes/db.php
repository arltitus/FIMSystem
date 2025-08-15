<?php
// Start session for auth & CSRF
if(session_status() == PHP_SESSION_NONE){
    session_start();
}

// Database credentials
$DB_HOST = 'localhost';
$DB_NAME = 'fims_db';
$DB_USER = 'root';
$DB_PASS = '';

// PDO connection with error handling
try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
