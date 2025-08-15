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

// CSRF token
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

    header("Location: dashboard.php");
    exit;
}

// Fetch total number of active farmers
$totalStmt = $pdo->query("SELECT COUNT(*) as total FROM farmers WHERE is_deleted = 0");
$total = $totalStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Fetch total associations
$totalAssocStmt = $pdo->query("SELECT COUNT(*) as total FROM associations WHERE is_deleted = 0");
$total_assoc = $totalAssocStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Fetch recent farmers (last 5 active farmers)
$recentStmt = $pdo->query("SELECT * FROM farmers WHERE is_deleted = 0 ORDER BY created_at DESC LIMIT 5");
$recent_farmers = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - FIMS</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; }
        nav { background: #333; color: #fff; padding: 10px; }
        nav a { color: #fff; margin-right: 15px; text-decoration: none; }
        .container { padding: 20px; }
        .stats { display: flex; gap: 20px; margin-bottom: 20px; }
        .stat-box { background: #eee; padding: 15px; flex: 1; text-align: center; }
        table {border-collapse: collapse; width: 100%;}
        th, td {border: 1px solid #ccc; padding: 8px; text-align: left;}
        th {background-color: #eee;}
        .btn {padding: 5px 10px; text-decoration: none; border: 1px solid #333; margin-right: 5px; cursor: pointer;}
        .btn-delete {color: red; border: 1px solid red; background: #fff;}
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="container">
    <h1>Welcome, <?php echo e($_SESSION['username']); ?>!</h1>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-box">
            <h2><?php echo $total; ?></h2>
            <p>Active Farmers</p>
        </div>
        <div class="stat-box">
            <h2><?php echo $total_assoc; ?></h2>
            <p>Associations</p>
        </div>
    </div>

    <!-- Recent Farmers -->
    <h2>Recent Farmers</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Barangay</th>
            <th>Municipality</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($recent_farmers as $farmer): ?>
        <tr>
            <td><?php echo $farmer['id']; ?></td>
            <td><?php echo e($farmer['full_name']); ?></td>
            <td><?php echo e($farmer['barangay']); ?></td>
            <td><?php echo e($farmer['municipality']); ?></td>
            <td>
                <a class="btn" href="edit_farmer.php?id=<?php echo $farmer['id']; ?>">Edit</a>
                <form style="display:inline" method="POST" onsubmit="return confirm('Are you sure?');">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="farmer_id" value="<?php echo $farmer['id']; ?>">
                    <button class="btn btn-delete" type="submit" name="delete_farmer">Delete</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>
