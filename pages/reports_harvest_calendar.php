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

$csrf_token = CSRFProtection::generateToken();

// Fetch associations for filter dropdown
$assocStmt = $pdo->query("SELECT id, name FROM associations ORDER BY name ASC");
$associations = $assocStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle filter
$selected_assoc_id = $_POST['association_id'] ?? '';
$selected_crop_type = $_POST['crop_type'] ?? '';

$where = 'WHERE f.is_deleted = 0';
$params = [];

if ($selected_assoc_id) {
    $where .= ' AND f.association_id = ?';
    $params[] = $selected_assoc_id;
}

if ($selected_crop_type) {
    $where .= ' AND f.crop_type = ?';
    $params[] = $selected_crop_type;
}

// Handle CSV export
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_csv'])) {
    CSRFProtection::verify();

    $sql = "
        SELECT f.full_name, f.crop_type, f.planting_season, f.harvest_season, a.name AS association_name
        FROM farmers f
        LEFT JOIN associations a ON f.association_id = a.id
        $where
        ORDER BY f.planting_season ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="harvest_calendar.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Farmer', 'Crop Type', 'Planting Month', 'Harvest Month', 'Association']);

    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

// Fetch report data for viewing
$sql = "
    SELECT f.full_name, f.crop_type, f.planting_season, f.harvest_season, a.name AS association_name
    FROM farmers f
    LEFT JOIN associations a ON f.association_id = a.id
    $where
    ORDER BY f.planting_season ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Harvest Calendar</title>
</head>
<body>
<h1>Harvest Calendar Report</h1>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

    <label>Filter by Association:</label>
    <select name="association_id">
        <option value="">-- All Associations --</option>
        <?php foreach ($associations as $assoc): ?>
            <option value="<?= $assoc['id'] ?>" <?= ($selected_assoc_id == $assoc['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($assoc['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Filter by Crop Type:</label>
    <input type="text" name="crop_type" value="<?= htmlspecialchars($selected_crop_type) ?>">

    <button type="submit">Filter</button>
    <button type="submit" name="export_csv">Export as CSV</button>
</form>

<table border="1" cellpadding="5" cellspacing="0" style="margin-top: 20px;">
    <tr>
        <th>Farmer</th>
        <th>Crop Type</th>
        <th>Planting Month</th>
        <th>Harvest Month</th>
        <th>Association</th>
    </tr>
    <?php foreach ($report_data as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row['full_name']) ?></td>
            <td><?= htmlspecialchars($row['crop_type']) ?></td>
            <td><?= htmlspecialchars($row['planting_season']) ?></td>
            <td><?= htmlspecialchars($row['harvest_season']) ?></td>
            <td><?= htmlspecialchars($row['association_name']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>
