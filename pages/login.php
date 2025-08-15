<?php
include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/csrf.php';
include_once __DIR__ . '/../includes/functions.php';

// Process login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token']);
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if(login($username, $password)) {
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password";
    }
}

$token = generate_csrf_token();
?>

<!DOCTYPE html>
<html>
<head>
    <title>FIMS Login</title>
</head>
<body>
    <h2>Login</h2>
    <?php if($error) echo '<p style="color:red;">'.e($error).'</p>'; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
        <label>Username:</label><br>
        <input type="text" name="username" required><br><br>
        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>
        <button type="submit">Login</button>
    </form>
</body>
</html>
