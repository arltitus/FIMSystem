<?php
session_start();
include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/csrf.php';
include_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$csrf_token = CSRFProtection::generateToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verify();

    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    $stmt = $pdo->prepare("INSERT INTO associations (name, description) VALUES (?, ?)");
    $stmt->execute([$name, $description]);

    // Log
    $stmtLog = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmtLog->execute([$_SESSION['user_id'], 'Add Association', 'Added association: ' . $name, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);

    $_SESSION['flash_message'] = "Association added successfully!";
    header("Location: associations_list.php");
    exit;
}

$flash_message = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Add Association</title></head>
<body>
<h1>Add Association</h1>
<?php if($flash_message): ?><p style="color:green;"><?php echo e($flash_message); ?></p><?php endif; ?>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <label>Name:</label><br>
    <input type="text" name="name" required><br><br>
    <label>Description:</label><br>
    <textarea name="description"></textarea><br><br>
    <button type="submit">Add Association</button>
</form>
<a href="associations_list.php">Back to Associations</a>
</body>
</html>
