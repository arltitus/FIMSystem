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

// Get farmer ID from query string
$farmer_id = (int)($_GET['id'] ?? 0);

if (!$farmer_id) {
    die("Invalid farmer ID.");
}

// Fetch farmer data
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ? AND is_deleted = 0");
$stmt->execute([$farmer_id]);
$farmer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$farmer) {
    die("Farmer not found.");
}

// Fetch associations
$assocStmt = $pdo->query("SELECT id, name FROM associations ORDER BY name ASC");
$associations = $assocStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verify(); // CSRF check

    $full_name = trim($_POST['full_name']);
    $gender = trim($_POST['gender']);
    $barangay = trim($_POST['barangay']);
    $municipality = trim($_POST['municipality']);
    $province = trim($_POST['province']);
    $contact_number = trim($_POST['contact_number']);
    $association_id = !empty($_POST['association_id']) ? (int)$_POST['association_id'] : null;

    // Update farmer using prepared statement
    $stmt = $pdo->prepare("
        UPDATE farmers 
        SET full_name = ?, gender = ?, barangay = ?, municipality = ?, province = ?, contact_number = ?, association_id = ?, updated_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([
        $full_name, $gender, $barangay, $municipality, $province, $contact_number, $association_id, $farmer_id
    ]);

    // Log the action
    $stmtLog = $pdo->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmtLog->execute([
        $_SESSION['user_id'],
        'Edit Farmer',
        'Edited farmer ID: ' . $farmer_id . ($association_id ? ' (Association ID: ' . $association_id . ')' : ''),
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);

    $_SESSION['flash_message'] = "Farmer updated successfully!";
    header("Location: farmers_list.php");
    exit;
}

// Flash message
$flash_message = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Farmer</title>
</head>
<body>
<h1>Edit Farmer</h1>

<?php if ($flash_message): ?>
    <p style="color: green;"><?php echo e($flash_message); ?></p>
<?php endif; ?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

    <label>Full Name:</label><br>
    <input type="text" name="full_name" value="<?php echo e($farmer['full_name']); ?>" required><br><br>

    <label>Gender:</label><br>
    <select name="gender" required>
        <option value="Male" <?php echo $farmer['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
        <option value="Female" <?php echo $farmer['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
    </select><br><br>

    <label>Barangay:</label><br>
    <input type="text" name="barangay" value="<?php echo e($farmer['barangay']); ?>" required><br><br>

    <label>Municipality:</label><br>
    <input type="text" name="municipality" value="<?php echo e($farmer['municipality']); ?>" required><br><br>

    <label>Province:</label><br>
    <input type="text" name="province" value="<?php echo e($farmer['province']); ?>" required><br><br>

    <label>Contact Number:</label><br>
    <input type="text" name="contact_number" value="<?php echo e($farmer['contact_number']); ?>"><br><br>

    <label>Association/Cluster:</label><br>
    <select name="association_id">
        <option value="">-- Select Association --</option>
        <?php foreach ($associations as $assoc): ?>
            <option value="<?= $assoc['id'] ?>" <?= $farmer['association_id'] == $assoc['id'] ? 'selected' : '' ?>>
                <?= e($assoc['name']) ?>
            </option>
        <?php endforeach; ?>
    </select><br><br>

    <button type="submit">Update Farmer</button>
</form>

<p><a href="farmers_list.php">Back to Farmers List</a></p>
</body>
</html>
