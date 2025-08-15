<?php
session_start();

include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/csrf.php';
include_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$assoc_id = (int)($_GET['id'] ?? 0);
if (!$assoc_id) die("Invalid association ID.");

// CSRF token
$csrf_token = CSRFProtection::generateToken();

// Fetch association
$stmt = $pdo->prepare("SELECT * FROM associations WHERE id = ? AND is_deleted = 0");
$stmt->execute([$assoc_id]);
$assoc = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$assoc) die("Association not found.");

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verify();

    $name = trim($_POST['name']);
    if ($name) {
        $stmt = $pdo->prepare("UPDATE associations SET name = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$name, $assoc_id]);

        // Log
        $stmtLog = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmtLog->execute([
            $_SESSION['user_id'],
            'Edit Association',
            'Edited association ID: ' . $assoc_id,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);

        $_SESSION['flash_message'] = "Association updated successfully!";
        header("Location: associations_list.php");
        exit;
    }
}

$flash_message = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Association</title>
</head>
<body>
<h1>Edit Association</h1>

<?php if ($flash_message): ?>
    <p style="color: green;"><?php echo e($flash_message); ?></p>
<?php endif; ?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <label>Name: <input type="text" name="name" value="<?php echo e($assoc['name']); ?>" required></label><br><br>
    <button type="submit">Update Association</button>
</form>

<p><a href="associations_list.php">Back to Associations List</a></p>
</body>
</html>
