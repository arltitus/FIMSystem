<?php
session_start();
include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/csrf.php';
include_once __DIR__ . '/../includes/functions.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Only admin can edit
function isAdmin($user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user && $user['role'] === 'admin';
}

if (!isAdmin($_SESSION['user_id'], $pdo)) {
    die("You do not have permission to edit");
}

// Validate inputs
$farmer_id = isset($_GET['farmer_id']) ? (int)$_GET['farmer_id'] : 0;
$field     = isset($_GET['field']) ? $_GET['field'] : '';
$value     = isset($_GET['value']) ? $_GET['value'] : '';
$csrf_token = $_GET['csrf_token'] ?? '';

if ($farmer_id <= 0 || !$field) {
    die("Invalid request");
}

// Verify CSRF token
CSRFProtection::verify(); // Will die() if invalid

// Define which fields belong to farms table
$fields_farms = [
    'land_area','latitude','longitude','map_image','land_tenure',
    'soil_type','irrigation_source','water_source_details'
];

// Allowed fields to edit
$allowed_fields = array_merge($fields_farms, [
    'full_name','gender','dob','contact','email','barangay','municipality','province','association_id'
]);

if (!in_array($field, $allowed_fields)) {
    die("Field not allowed for editing");
}

// Update database
try {
    if (in_array($field, $fields_farms)) {
        // Check if farm row exists
        $stmtCheck = $pdo->prepare("SELECT id FROM farms WHERE farmer_id = ?");
        $stmtCheck->execute([$farmer_id]);
        $farm = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$farm) {
            // Insert new farm row
            $stmtInsert = $pdo->prepare("INSERT INTO farms (farmer_id, {$field}) VALUES (?, ?)");
            $stmtInsert->execute([$farmer_id, $value]);
        } else {
            // Update existing farm row
            $stmtUpdate = $pdo->prepare("UPDATE farms SET {$field} = ? WHERE farmer_id = ?");
            $stmtUpdate->execute([$value, $farmer_id]);
        }
    } else {
        // Update farmers table
        $stmtUpdate = $pdo->prepare("UPDATE farmers SET {$field} = ? WHERE id = ?");
        $stmtUpdate->execute([$value, $farmer_id]);
    }

    // Log action
    $stmtLog = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmtLog->execute([
        $_SESSION['user_id'],
        'Edit Farmer Field',
        "Updated $field of farmer ID $farmer_id to '$value'",
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);

    header("Location: farmers_profile.php?farmer_id={$farmer_id}");
    exit;

} catch (Exception $e) {
    die("Error updating: " . $e->getMessage());
}
?>
