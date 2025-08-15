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

$farmer_id = isset($_GET['farmer_id']) ? (int)$_GET['farmer_id'] : 0;
if ($farmer_id <= 0) die("Invalid farmer ID");

// Dropdown options
$dropdownFields = [
    'land_tenure' => ['Owned', 'Leased', 'Tenant', 'Other'],
    'soil_type' => ['Loam', 'Clay', 'Sandy', 'Other'],
    'irrigation_source' => ['Rain-fed', 'Irrigated', 'Pump', 'Other']
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verify();

    // Update farmer
    $stmt = $pdo->prepare("
        UPDATE farmers SET
            association_id = :association_id,
            dob = :dob,
            contact_number = :contact_number,
            email = :email,
            barangay = :barangay,
            municipality = :municipality,
            province = :province
        WHERE id = :id
    ");

    // If association_name is a new name, you may need to insert it and get its ID
    $association_name = trim($_POST['association_name'] ?? '');
    $stmtAssoc = $pdo->prepare("SELECT id FROM associations WHERE name = ?");
    $stmtAssoc->execute([$association_name]);
    $assoc = $stmtAssoc->fetch(PDO::FETCH_ASSOC);
    if ($assoc) {
        $association_id = $assoc['id'];
    } else {
        $stmtInsertAssoc = $pdo->prepare("INSERT INTO associations(name) VALUES(?)");
        $stmtInsertAssoc->execute([$association_name]);
        $association_id = $pdo->lastInsertId();
    }

    $stmt->execute([
        ':association_id' => $association_id,
        ':dob' => $_POST['dob'] ?? null,
        ':contact_number' => $_POST['contact_number'] ?? '',
        ':email' => $_POST['email'] ?? '',
        ':barangay' => $_POST['barangay'] ?? '',
        ':municipality' => $_POST['municipality'] ?? '',
        ':province' => $_POST['province'] ?? '',
        ':id' => $farmer_id
    ]);

    // Update or insert farm
    $stmt = $pdo->prepare("SELECT id FROM farms WHERE farmer_id = ?");
    $stmt->execute([$farmer_id]);
    $farm = $stmt->fetch(PDO::FETCH_ASSOC);

    $map_image = '';
    if (!empty($_FILES['map_image']['name'])) {
        $ext = pathinfo($_FILES['map_image']['name'], PATHINFO_EXTENSION);
        $map_image = 'map_'.$farmer_id.'.'.$ext;
        move_uploaded_file($_FILES['map_image']['tmp_name'], __DIR__.'/../assets/uploads/'.$map_image);
    }

    if ($farm) {
        $stmt = $pdo->prepare("
            UPDATE farms SET
                land_area = :land_area,
                latitude = :latitude,
                longitude = :longitude,
                map_image = COALESCE(:map_image, map_image),
                land_tenure = :land_tenure,
                soil_type = :soil_type,
                irrigation_source = :irrigation_source,
                water_source_details = :water_source_details,
                government_subsidies = :government_subsidies,
                training = :training,
                loans = :loans,
                pest_disease_history = :pest_disease_history,
                calamity_damage = :calamity_damage,
                insurance_coverage = :insurance_coverage
            WHERE id = :id
        ");
        $stmt->execute([
            ':land_area' => $_POST['land_area'] ?? '',
            ':latitude' => $_POST['latitude'] ?? '',
            ':longitude' => $_POST['longitude'] ?? '',
            ':map_image' => $map_image ?: null,
            ':land_tenure' => $_POST['land_tenure'] ?? '',
            ':soil_type' => $_POST['soil_type'] ?? '',
            ':irrigation_source' => $_POST['irrigation_source'] ?? '',
            ':water_source_details' => $_POST['water_source_details'] ?? '',
            ':government_subsidies' => $_POST['government_subsidies'] ?? '',
            ':training' => $_POST['training'] ?? '',
            ':loans' => $_POST['loans'] ?? '',
            ':pest_disease_history' => $_POST['pest_disease_history'] ?? '',
            ':calamity_damage' => $_POST['calamity_damage'] ?? '',
            ':insurance_coverage' => $_POST['insurance_coverage'] ?? '',
            ':id' => $farm['id']
        ]);
        $farm_id = $farm['id'];
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO farms (farmer_id, land_area, latitude, longitude, map_image, land_tenure, soil_type, irrigation_source, water_source_details,
                government_subsidies, training, loans, pest_disease_history, calamity_damage, insurance_coverage)
            VALUES (:farmer_id, :land_area, :latitude, :longitude, :map_image, :land_tenure, :soil_type, :irrigation_source, :water_source_details,
                :government_subsidies, :training, :loans, :pest_disease_history, :calamity_damage, :insurance_coverage)
        ");
        $stmt->execute([
            ':farmer_id' => $farmer_id,
            ':land_area' => $_POST['land_area'] ?? '',
            ':latitude' => $_POST['latitude'] ?? '',
            ':longitude' => $_POST['longitude'] ?? '',
            ':map_image' => $map_image ?: null,
            ':land_tenure' => $_POST['land_tenure'] ?? '',
            ':soil_type' => $_POST['soil_type'] ?? '',
            ':irrigation_source' => $_POST['irrigation_source'] ?? '',
            ':water_source_details' => $_POST['water_source_details'] ?? '',
            ':government_subsidies' => $_POST['government_subsidies'] ?? '',
            ':training' => $_POST['training'] ?? '',
            ':loans' => $_POST['loans'] ?? '',
            ':pest_disease_history' => $_POST['pest_disease_history'] ?? '',
            ':calamity_damage' => $_POST['calamity_damage'] ?? '',
            ':insurance_coverage' => $_POST['insurance_coverage'] ?? ''
        ]);
        $farm_id = $pdo->lastInsertId();
    }

    // Handle crops
    foreach ($_POST['crops'] as $crop) {
        if (!empty($crop['id']) && $crop['id'] > 0) {
            $stmt = $pdo->prepare("
                UPDATE crops SET crop_type=:crop_type, variety=:variety, planting_season=:planting_season,
                    harvest_season=:harvest_season, expected_yield=:expected_yield, actual_yield=:actual_yield,
                    planting_cycles_per_year=:planting_cycles_per_year
                WHERE id=:id
            ");
            $stmt->execute([
                ':crop_type' => $crop['crop_type'] ?? '',
                ':variety' => $crop['variety'] ?? '',
                ':planting_season' => $crop['planting_season'] ?? '',
                ':harvest_season' => $crop['harvest_season'] ?? '',
                ':expected_yield' => $crop['expected_yield'] ?? '',
                ':actual_yield' => $crop['actual_yield'] ?? '',
                ':planting_cycles_per_year' => $crop['planting_cycles_per_year'] ?? '',
                ':id' => $crop['id']
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO crops (farm_id, crop_type, variety, planting_season, harvest_season, expected_yield, actual_yield, planting_cycles_per_year)
                VALUES (:farm_id, :crop_type, :variety, :planting_season, :harvest_season, :expected_yield, :actual_yield, :planting_cycles_per_year)
            ");
            $stmt->execute([
                ':farm_id' => $farm_id,
                ':crop_type' => $crop['crop_type'] ?? '',
                ':variety' => $crop['variety'] ?? '',
                ':planting_season' => $crop['planting_season'] ?? '',
                ':harvest_season' => $crop['harvest_season'] ?? '',
                ':expected_yield' => $crop['expected_yield'] ?? '',
                ':actual_yield' => $crop['actual_yield'] ?? '',
                ':planting_cycles_per_year' => $crop['planting_cycles_per_year'] ?? ''
            ]);
        }
    }

    header("Location: farmer_profile.php?farmer_id=$farmer_id&success=1");
    exit;
}

// Fetch farmer info
$stmt = $pdo->prepare("
    SELECT f.*, TIMESTAMPDIFF(YEAR, f.dob, CURDATE()) AS age, a.name AS association_name
    FROM farmers f
    LEFT JOIN associations a ON f.association_id = a.id
    WHERE f.is_deleted=0 AND f.id=?
");
$stmt->execute([$farmer_id]);
$farmer = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$farmer) die("Farmer not found");

// Fetch farm
$stmt = $pdo->prepare("SELECT * FROM farms WHERE farmer_id = ?");
$stmt->execute([$farmer_id]);
$farm = $stmt->fetch(PDO::FETCH_ASSOC);

// Merge farm fields into $farmer for form display
if ($farm) {
    $farmer = array_merge($farmer, $farm);
}

// Fetch crops
$crops = [];
if (!empty($farm['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM crops WHERE farm_id = ?");
    $stmt->execute([$farm['id']]);
    $crops = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ensure at least one empty crop row
if (empty($crops)) {
    $crops[] = ['id'=>0,'crop_type'=>'','variety'=>'','planting_season'=>'','harvest_season'=>'','expected_yield'=>'','actual_yield'=>'','planting_cycles_per_year'=>''];
}

// CSRF token
$csrf_token = CSRFProtection::generateToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= e($farmer['full_name']) ?> - Profile</title>
<style>
    .profile-container { max-width: 900px; margin:auto; font-family:Arial,sans-serif; }
    h2,h3 { margin-top:0; }
    label { display:block; margin:5px 0; }
    input, select { width:100%; max-width:400px; padding:5px; }
    fieldset { margin-bottom:15px; }
</style>
</head>
<body>
<div class="profile-container">
    <?php if(isset($_GET['success'])): ?>
        <p style="color:green;">Data saved successfully!</p>
    <?php endif; ?>

    <h2><?= e($farmer['full_name']) ?> (<?= e($farmer['gender']) ?>)</h2>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="farmer_id" value="<?= $farmer_id ?>">
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

        <h3>Personal Information</h3>
        <label>Association: <input type="text" name="association_name" value="<?= e($farmer['association_name'] ?? '') ?>"></label>
        <label>DOB: <input type="date" name="dob" value="<?= e($farmer['dob'] ?? '') ?>"></label>
        <label>Contact: <input type="text" name="contact" value="<?= e($farmer['contact'] ?? '') ?>"></label>
        <label>Email: <input type="email" name="email" value="<?= e($farmer['email'] ?? '') ?>"></label>
        <label>Address:</label>
        <input type="text" name="barangay" placeholder="Barangay" value="<?= e($farmer['barangay'] ?? '') ?>">
        <input type="text" name="municipality" placeholder="Municipality" value="<?= e($farmer['municipality'] ?? '') ?>">
        <input type="text" name="province" placeholder="Province" value="<?= e($farmer['province'] ?? '') ?>">

        <h3>Farm & Land Information</h3>
        <label>Land Area: <input type="text" name="land_area" value="<?= e($farmer['land_area'] ?? '') ?>"></label>
        <label>Latitude: <input type="text" name="latitude" value="<?= e($farmer['latitude'] ?? '') ?>"></label>
        <label>Longitude: <input type="text" name="longitude" value="<?= e($farmer['longitude'] ?? '') ?>"></label>
        <label>Map Image: <input type="file" name="map_image"></label>
        <label>Land Tenure:
            <select name="land_tenure">
                <?php foreach($dropdownFields['land_tenure'] as $opt): ?>
                    <option value="<?= $opt ?>" <?= ($farmer['land_tenure'] ?? '')==$opt?'selected':'' ?>><?= $opt ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Soil Type:
            <select name="soil_type">
                <?php foreach($dropdownFields['soil_type'] as $opt): ?>
                    <option value="<?= $opt ?>" <?= ($farmer['soil_type'] ?? '')==$opt?'selected':'' ?>><?= $opt ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Irrigation:
            <select name="irrigation_source">
                <?php foreach($dropdownFields['irrigation_source'] as $opt): ?>
                    <option value="<?= $opt ?>" <?= ($farmer['irrigation_source'] ?? '')==$opt?'selected':'' ?>><?= $opt ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Water Source: <input type="text" name="water_source_details" value="<?= e($farmer['water_source_details'] ?? '') ?>"></label>

        <h3>Crops & Production Information</h3>
        <?php foreach($crops as $i=>$crop): ?>
            <fieldset>
                <legend>Crop <?= $i+1 ?></legend>
                <input type="hidden" name="crops[<?= $i ?>][id]" value="<?= $crop['id'] ?>">
                <label>Crop Type: <input type="text" name="crops[<?= $i ?>][crop_type]" value="<?= e($crop['crop_type'] ?? '') ?>"></label>
                <label>Variety: <input type="text" name="crops[<?= $i ?>][variety]" value="<?= e($crop['variety'] ?? '') ?>"></label>
                <label>Planting Season: <input type="text" name="crops[<?= $i ?>][planting_season]" value="<?= e($crop['planting_season'] ?? '') ?>"></label>
                <label>Harvest Season: <input type="text" name="crops[<?= $i ?>][harvest_season]" value="<?= e($crop['harvest_season'] ?? '') ?>"></label>
                <label>Expected Yield: <input type="text" name="crops[<?= $i ?>][expected_yield]" value="<?= e($crop['expected_yield'] ?? '') ?>"></label>
                <label>Actual Yield: <input type="text" name="crops[<?= $i ?>][actual_yield]" value="<?= e($crop['actual_yield'] ?? '') ?>"></label>
                <label>Planting Cycles / Year: <input type="text" name="crops[<?= $i ?>][planting_cycles_per_year]" value="<?= e($crop['planting_cycles_per_year'] ?? '') ?>"></label>
            </fieldset>
        <?php endforeach; ?>

        <h3>Support & Assistance</h3>
        <label>Government Subsidies: <input type="text" name="government_subsidies" value="<?= e($farmer['government_subsidies'] ?? '') ?>"></label>
        <label>Training: <input type="text" name="training" value="<?= e($farmer['training'] ?? '') ?>"></label>
        <label>Loans: <input type="text" name="loans" value="<?= e($farmer['loans'] ?? '') ?>"></label>

        <h3>Disaster & Risk</h3>
        <label>Pest / Disease History: <input type="text" name="pest_disease_history" value="<?= e($farmer['pest_disease_history'] ?? '') ?>"></label>
        <label>Calamity Damage: <input type="text" name="calamity_damage" value="<?= e($farmer['calamity_damage'] ?? '') ?>"></label>
        <label>Insurance Coverage: <input type="text" name="insurance_coverage" value="<?= e($farmer['insurance_coverage'] ?? '') ?>"></label>

        <button type="submit">Save All Data</button>
    </form>
</div>
</body>
</html>
