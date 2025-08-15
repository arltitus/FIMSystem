<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    .navbar {
        background-color: #333;
        overflow: hidden;
    }
    .navbar a {
        float: left;
        display: block;
        color: #f2f2f2;
        text-align: center;
        padding: 14px 20px;
        text-decoration: none;
    }
    .navbar a:hover {
        background-color: #ddd;
        color: black;
    }
</style>

<div class="navbar">
    <a href="dashboard.php" <?= $current_page == 'dashboard.php' ? 'style="background-color:#1abc9c;"' : '' ?>>Dashboard</a>
    <a href="farmers_list.php" <?= $current_page == 'farmers_list.php' ? 'style="background-color:#1abc9c;"' : '' ?>>View Farmers</a>
    <a href="associations_list.php" <?= $current_page == 'associations_list.php' ? 'style="background-color:#1abc9c;"' : '' ?>>Associations</a>
    <a href="audit_logs.php" <?= $current_page == 'audit_logs.php' ? 'style="background-color:#1abc9c;"' : '' ?>>Audit Logs</a>
    <a href="logout.php">Logout</a>
</div>
