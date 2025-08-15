<?php
session_start();

include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = $_POST['id'] ?? null;
if (!$farmer_id) {
    die("Farmer ID is required.");
}

// CSRF check
CSRFProtection::verify();

// Soft delete: set is_deleted = 1
$stmt = $pdo->prepare("UPDATE farmers SET is_deleted = 1 WHERE id = ?");
$stmt->execute([$farmer_id]);

// Log the action
$stmtLog = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
$stmtLog->execute([
    $_SESSION['user_id'],
    'Soft Delete Farmer',
    'Soft deleted farmer ID: ' . $farmer_id,
    $_SERVER['REMOTE_ADDR'],
    $_SERVER['HTTP_USER_AGENT']
]);

header("Location: dashboard.php");
exit;
