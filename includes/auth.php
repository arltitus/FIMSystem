<?php
include __DIR__ . '/db.php';
require_once 'functions.php';

// Login function
function login($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['last_activity'] = time(); // session timeout tracking
        return true;
    }
    return false;
}

// Check if user is logged in
function is_logged_in() {
    if (isset($_SESSION['user_id'])) {
        // Session timeout: 30 minutes
        if (time() - $_SESSION['last_activity'] > 1800) {
            logout();
            return false;
        }
        $_SESSION['last_activity'] = time();
        return true;
    }
    return false;
}

// Logout function
function logout() {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}
