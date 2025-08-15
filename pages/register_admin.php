<?php
include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/csrf.php';
include_once __DIR__ . '/../includes/functions.php';

// Process registration
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token']);

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (!$username || !$password || !$confirm_password) {
        $message = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        if ($stmt->fetch()) {
            $message = "Username already exists.";
        } else {
            // Hash password
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, 'admin')");
            $stmt->execute(['username' => $username, 'password' => $hashed]);
            $message = "Admin registered successfully! You can now <a href='login.php'>login</a>.";
        }
    }
}

$token = generate_csrf_token();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register Admin</title>
</head>
<body>
    <h2>Temporary Admin Registration</h2>
    <?php if($message) echo '<p style="color:green;">'.e($message).'</p>'; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
        <label>Username:</label><br>
        <input type="text" name="username" required><br><br>
        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>
        <label>Confirm Password:</label><br>
        <input type="password" name="confirm_password" required><br><br>
        <button type="submit">Register Admin</button>
    </form>
</body>
</html>
