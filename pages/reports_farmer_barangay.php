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

// Handle CSV export
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_csv'])) {
    CSRFProtection::verify();

    $stmt = $pdo->query("SELECT barangay, COUNT(*) AS total_farmers 
                         FROM farmers 
                         WHERE is_deleted = 0 
                         GROUP BY barangay 
                         ORDER BY total_farmers DESC");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="farmer_summary_by_barangay.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Barangay', 'Total Farmers']);

    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

// Fetch report data for viewing
$stmt = $pdo->query("SELECT barangay, COUNT(*) AS total_farmers 
                     FROM farmers 
                     WHERE is_deleted = 0 
                     GROUP BY barangay 
                     ORDER BY total_farmers DESC");
$report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmer Summary by Barangay</title>
</head>
<body>
<h1>Farmer Summary by Barangay</h1>

<table border="1" cellpadding="5" cellspacing="0">
    <tr>
        <th>Barangay</th>
        <th>Total Farmers</th>
    </tr>
    <?php foreach ($report_data as $row): ?>
        <tr>
            <td><?php echo e($row['barangay']); ?></td>
            <td><?php echo e($row['total_farmers']); ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<form method="POST" style="margin-top: 20px;">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <button type="submit" name="export_csv">Export as CSV</button>
</form>

<p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
