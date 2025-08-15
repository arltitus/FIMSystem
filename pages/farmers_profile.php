<?php
session_start();
include_once __DIR__ . '/../includes/db.php';
include_once __DIR__ . '/../includes/auth.php';
include_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$farmer_id = isset($_GET['farmer_id']) ? (int)$_GET['farmer_id'] : 0;
if ($farmer_id <= 0) die("Invalid farmer ID");

$stmt = $pdo->prepare("
    SELECT 
        f.*,
        TIMESTAMPDIFF(YEAR, f.dob, CURDATE()) AS age,
        fr.land_area,
        fr.latitude,
        fr.longitude,
        fr.map_image,
        fr.land_tenure,
        fr.soil_type,
        fr.irrigation_source,
        fr.water_source_details,
        a.name AS association_name
    FROM farmers f
    LEFT JOIN farms fr ON f.id = fr.farmer_id
    LEFT JOIN associations a ON f.association_id = a.id
    WHERE f.is_deleted = 0 AND f.id = ?
");
$stmt->execute([$farmer_id]);
$farmer = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$farmer) die("Farmer not found");

// Fetch crops
$crops = [];
if (!empty($farmer['farm_id'])) {
    $stmtCrops = $pdo->prepare("
        SELECT crop_type, variety, planting_season, harvest_season, expected_yield, actual_yield, planting_cycles_per_year
        FROM crops
        WHERE farm_id = ?
    ");
    $stmtCrops->execute([$farmer['farm_id']]);
    $crops = $stmtCrops->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= e($farmer['full_name']) ?> - Profile</title>
<style>
.profile-container { max-width: 800px; margin: auto; }
h2 { margin-top: 0; }
table { width: 100%; border-collapse: collapse; margin-top: 15px; }
td, th { padding: 8px; border: 1px solid #ccc; }
th { background: #eee; }
</style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<a href="associations_list.php">Back</a>

<div class="profile-container">
    <h2><?= e($farmer['full_name']) ?> (<?= e($farmer['gender']) ?>)</h2>
    <p><strong>Association:</strong> <?= e($farmer['association_name']) ?></p>
    <p><strong>DOB / Age:</strong> <?= e($farmer['dob']) ?> / <?= e($farmer['age']) ?></p>
    <p><strong>Contact:</strong> <?= e($farmer['contact'] ?? '') ?></p>
    <p><strong>Email:</strong> <?= e($farmer['email'] ?? '') ?></p>
    <p><strong>Address:</strong> <?= e($farmer['barangay']) ?>, <?= e($farmer['municipality']) ?>, <?= e($farmer['province']) ?></p>

    <h3>Farm & Land Information</h3>
    <table>
        <tr><th>Land Area</th><td><?= e($farmer['land_area'] ?? '') ?></td></tr>
        <tr><th>GPS Coordinates</th><td><?= e(($farmer['latitude'] ?? '') . ', ' . ($farmer['longitude'] ?? '')) ?></td></tr>
        <tr><th>Map Image</th><td><?= $farmer['map_image'] ? "<img src='../assets/uploads/".e($farmer['map_image'])."' width='200'>" : 'N/A' ?></td></tr>
        <tr><th>Land Tenure</th><td><?= e($farmer['land_tenure'] ?? '') ?></td></tr>
        <tr><th>Soil Type</th><td><?= e($farmer['soil_type'] ?? '') ?></td></tr>
        <tr><th>Irrigation</th><td><?= e($farmer['irrigation_source'] ?? '') ?></td></tr>
        <tr><th>Water Source</th><td><?= e($farmer['water_source_details'] ?? '') ?></td></tr>
    </table>

    <h3>Crops & Production Information</h3>
    <table>
        <tr><th>Crop Type</th><td><?= e($crop['crop_type'] ?? '') ?></td></tr>
        <tr><th>Variety</th><td><?= e($crop['variety'] ?? '') ?></td></tr>
        <tr><th>Planting Season</th><td><?= e($crop['planting_season'] ?? '') ?></td></tr>
        <tr><th>Harvest Season</th><td><?= e($crop['harvest_season'] ?? '') ?></td></tr>
        <tr><th>Expected Yield</th><td><?= e($crop['expected_yield'] ?? '') ?></td></tr>
        <tr><th>Actual Yield</th><td><?= e($crop['actual_yield'] ?? '') ?></td></tr>
        <tr><th>Planting Cycles per Year</th><td><?= e($crop['planting_cycles_per_year'] ?? '') ?></td></tr>
    </table>

    <h3>Support & Assistance</h3>
    <table>
        <tr><th>Government Subsidies</th><td><?= e($farmer['government_subsidies'] ?? '') ?></td></tr>
        <tr><th>Training</th><td><?= e($farmer['training'] ?? '') ?></td></tr>
        <tr><th>Loans</th><td><?= e($farmer['loans'] ?? '') ?></td></tr>
    </table>

    <h3>Disaster & Risk</h3>
    <table>
        <tr><th>Pest / Disease History</th><td><?= e($farmer['pest_disease_history'] ?? '') ?></td></tr>
        <tr><th>Calamity Damage</th><td><?= e($farmer['calamity_damage'] ?? '') ?></td></tr>
        <tr><th>Insurance Coverage</th><td><?= e($farmer['insurance_coverage'] ?? '') ?></td></tr>
    </table>

    <a href="overall_info.php?farmer_id=<?= $farmer_id ?>">Edit Info</a>

</div>

</body>
</html>
