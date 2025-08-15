<?php
session_start();

include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/functions.php';
include_once __DIR__ . '/../includes/csrf.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch associations (for dropdown in form)
$assocStmt = $pdo->query("SELECT id, name FROM associations ORDER BY name ASC");
$associations = $assocStmt->fetchAll(PDO::FETCH_ASSOC);

// CSRF token
$csrf_token = CSRFProtection::generateToken();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verify(); // CSRF check

    $full_name = $_POST['full_name'];
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $contact_number = $_POST['contact_number'];
    $barangay = $_POST['barangay'];
    $municipality = $_POST['municipality'];

    // Capture association_id from form (optional)
    $association_id = !empty($_POST['association_id']) ? (int)$_POST['association_id'] : null;

    // Insert farmer safely
    $stmt = $pdo->prepare("
        INSERT INTO farmers 
        (full_name, gender, dob, contact_number, barangay, municipality, association_id, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $full_name,
        $gender,
        $dob,
        $contact_number,
        $barangay,
        $municipality,
        $association_id
    ]);

    // Log the action
    $stmtLog = $pdo->prepare("
        INSERT INTO audit_logs 
        (user_id, action, details, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmtLog->execute([
        $_SESSION['user_id'],
        'Add Farmer',
        'Added farmer: ' . $full_name . ($association_id ? ' (Association ID: ' . $association_id . ')' : ''),
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);

    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Farmer</title>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>
    
<h1>Add New Farmer</h1>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <label>Full Name: <input type="text" name="full_name" required></label><br>
    <label>Gender: 
        <select name="gender" required>
            <option value="">Select</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>
    </label><br>
    <label>Date of Birth: <input type="date" name="dob" required></label><br>
    <label>Contact Number: <input type="text" name="contact_number"></label><br>
    <label>Barangay: <input type="text" name="barangay" required></label><br>
    <label>Municipality: <input type="text" name="municipality" required></label><br>
    <label for="association">Association/Cluster:</label>
    <select name="association_id" id="association">
        <option value="">-- Select Association --</option>
        <?php foreach ($associations as $assoc): ?>
            <option value="<?= $assoc['id'] ?>" 
                <?= (isset($farmer['association_id']) && $farmer['association_id'] == $assoc['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($assoc['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>


    <!-- Add more fields as needed -->

    <button type="submit">Add Farmer</button>
</form>
<p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
