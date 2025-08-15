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

$association_id = isset($_GET['association_id']) ? (int)$_GET['association_id'] : 0;
if ($association_id <= 0) {
    die("Invalid association ID");
}

// Get association details
$stmtAssoc = $pdo->prepare("SELECT * FROM associations WHERE id = ? AND is_deleted = 0");
$stmtAssoc->execute([$association_id]);
$association = $stmtAssoc->fetch(PDO::FETCH_ASSOC);
if (!$association) {
    die("Association not found");
}

// Get farmers and farms under this association
$stmtFarmers = $pdo->prepare("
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
    WHERE f.is_deleted = 0 AND f.association_id = ?
    ORDER BY f.full_name ASC
");
$stmtFarmers->execute([$association_id]);
$farmers = $stmtFarmers->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Farmers in <?php echo e($association['name']); ?></title>
    <style>
        .card-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        .farmer-card {
            border: 1px solid #ccc;
            padding: 15px;
            width: 250px;
            cursor: pointer;
            border-radius: 5px;
            transition: box-shadow 0.2s;
        }
        .farmer-card:hover {
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
        }
        .farmer-card h3 {
            margin: 0 0 10px;
        }
        .farmer-card p {
            margin: 5px 0;
            font-size: 0.9em;
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<h1>Farmers in "<?php echo e($association['name']); ?>"</h1>
<p><?php echo e($association['description']); ?></p>
<a href="associations_list.php">← Back to Associations</a>

<?php if (empty($farmers)): ?>
    <p>No farmers found in this association.</p>
<?php else: ?>
<div class="card-container">
    <?php foreach ($farmers as $farmer): ?>
        <div class="farmer-card" onclick="window.location.href='farmers_profile.php?farmer_id=<?= $farmer['id'] ?>'">
            <h3><?= e($farmer['full_name']) ?></h3>
            <p><strong>Gender:</strong> <?= e($farmer['gender']) ?></p>
            <p><strong>DOB / Age:</strong> <?= e($farmer['dob']) ?> / <?= e($farmer['age']) ?></p>
            <p><strong>Contact:</strong> <?= e($farmer['contact'] ?? '') ?></p>
            <p><strong>Email:</strong> <?= e($farmer['email'] ?? '') ?></p>
            <p><strong>Address:</strong> <?= e($farmer['barangay'] . ', ' . $farmer['municipality'] . ', ' . $farmer['province']) ?></p>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

</body>
</html>
