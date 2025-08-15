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

// Fetch associations (only active)
$stmt = $pdo->query("
    SELECT a.*, COUNT(f.id) AS farmer_count
    FROM associations a
    LEFT JOIN farmers f ON f.association_id = a.id AND f.is_deleted = 0
    WHERE a.is_deleted = 0
    GROUP BY a.id
    ORDER BY a.created_at DESC
");
$associations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Associations</title>
<style>
    .card-container {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }
    .card {
        border: 1px solid #ccc;
        border-radius: 8px;
        padding: 15px;
        width: 250px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        background-color: #fff;
        cursor: pointer;
        transition: 0.2s;
    }
    .card:hover {
        transform: scale(1.03);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .card-title {
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 8px;
    }
    .card-desc {
        font-size: 14px;
        color: #555;
        margin-bottom: 10px;
    }
    .card-footer {
        font-size: 13px;
        color: #888;
    }

    /* edit assoc */
    .card-container {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}
.card {
    position: relative; /* needed for absolute positioning of edit icon */
    border: 1px solid #ccc;
    border-radius: 8px;
    padding: 15px;
    width: 250px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    background-color: #fff;
    cursor: pointer;
    transition: 0.2s;
}
.card:hover {
    transform: scale(1.03);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.card-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 8px;
}
.card-desc {
    font-size: 14px;
    color: #555;
    margin-bottom: 10px;
}
.card-footer {
    font-size: 13px;
    color: #888;
}
.edit-icon {
    position: absolute;
    top: 10px;
    right: 10px;
    font-size: 16px;
    text-decoration: none;
}
</style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<h1>Associations / Clusters</h1>
<a href="add_association.php">Add New Association</a>

<div class="card-container">
    <?php foreach($associations as $assoc): ?>
        <div class="card" onclick="window.location='farmers_per_association.php?association_id=<?php echo $assoc['id']; ?>'">
            <a href="edit_association.php?id=<?php echo $assoc['id']; ?>" 
               class="edit-icon" 
               title="Edit Association" 
               onclick="event.stopPropagation();">✏️</a>
            <div class="card-title"><?php echo e($assoc['name']); ?></div>
            <div class="card-desc"><?php echo e($assoc['description']); ?></div>
            <div class="card-footer">
                <?php echo $assoc['farmer_count']; ?> Farmers
            </div>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>
