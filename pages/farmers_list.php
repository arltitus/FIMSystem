<?php
session_start();

// Include required files
include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/csrf.php';
include_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// CSRF token for forms
$csrf_token = CSRFProtection::generateToken();

// Handle Soft Delete Farmer (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_farmer'])) {
    CSRFProtection::verify(); // verify CSRF token

    $farmer_id = (int)$_POST['farmer_id'];

    // Soft delete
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

    $_SESSION['flash_message'] = "Farmer soft-deleted successfully!";
    header("Location: farmers_list.php");
    exit;
}

// Fetch all active farmers
$stmt = $pdo->query("SELECT * FROM farmers WHERE is_deleted = 0 ORDER BY created_at DESC");
$farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Flash message handling
$flash_message = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmers List</title>
</head>
<body>

<?php include '../includes/navbar.php'; ?>
<h1>Farmers List</h1>

<a href="add_farmer.php">Add New Farmer</a>

<?php if ($flash_message): ?>
    <p style="color: green;"><?php echo e($flash_message); ?></p>
<?php endif; ?>

<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Gender</th>
            <th>Barangay</th>
            <th>Municipality</th>
            <th>Province</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($farmers as $farmer): ?>
            <tr>
                <td><?php echo e($farmer['id']); ?></td>
                <td><?php echo e($farmer['full_name']); ?></td>
                <td><?php echo e($farmer['gender']); ?></td>
                <td><?php echo e($farmer['barangay']); ?></td>
                <td><?php echo e($farmer['municipality']); ?></td>
                <td><?php echo e($farmer['province']); ?></td>
                <td>
                    <a href="edit_farmer.php?id=<?php echo e($farmer['id']); ?>">Edit</a>
                    
                    <!-- Soft Delete Form -->
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this farmer?');">
                        <input type="hidden" name="farmer_id" value="<?php echo e($farmer['id']); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <button type="submit" name="delete_farmer">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
