<?php
session_start();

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

// Fetch associations for dropdown filter
$assocStmt = $pdo->query("SELECT id, name FROM associations ORDER BY name ASC");
$associations = $assocStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle filter submission
$selected_assoc_id = $_POST['association_id'] ?? '';

$whereClause = '';
$params = [];

if ($selected_assoc_id) {
    $whereClause = 'WHERE f.association_id = ? AND f.is_deleted = 0';
    $params[] = $selected_assoc_id;
} else {
    $whereClause = 'WHERE f.is_deleted = 0';
}

// Handle CSV export
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_csv'])) {
    CSRFProtection::verify();

    $sql = "
        SELECT a.name AS association_name, COUNT(f.id) AS total_farmers
        FROM associations a
        LEFT JOIN farmers f ON f.association_id = a.id AND f.is_deleted = 0
        " . ($selected_assoc_id ? "WHERE a.id = ?" : "") . "
        GROUP BY a.id
        ORDER BY total_farmers DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($selected_assoc_id ? [$selected_assoc_id] : []);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="farmer_summary_by_association.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Association', 'Total Farmers']);

    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

// Fetch report data for viewing
$sql = "
    SELECT a.name AS association_name, COUNT(f.id) AS total_farmers
    FROM associations a
    LEFT JOIN farmers f ON f.association_id = a.id AND f.is_deleted = 0
    GROUP BY a.id
    ORDER BY total_farmers DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmer Summary by Association</title>
</head>
<body>
<h1>Farmer Summary by Association</h1>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <label>Filter by Association:</label>
    <select name="association_id">
        <option value="">-- All Associations --</option>
        <?php foreach ($associations as $assoc): ?>
            <option value="<?= $assoc['id'] ?>" <?= ($selected_assoc_id == $assoc['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($assoc['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
    <button type="submit" name="export_csv">Export as CSV</button>
</form>

<table border="1" cellpadding="5" cellspacing="0" style="margin-top: 20px;">
    <tr>
        <th>Association</th>
        <th>Total Farmers</th>
    </tr>
    <?php foreach ($report_data as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row['association_name']) ?></td>
            <td><?= htmlspecialchars($row['total_farmers']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
