<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}
if ($_SESSION["role"] !== "moderator") {
    header("Location: ../user/index.php");
    exit;
}

require_once "../config/database.php";

$lostQuery = $conn->prepare("SELECT COUNT(*) FROM posts WHERE post_type = 'lost'");
$lostQuery->execute();
$totalLost = $lostQuery->fetchColumn();

$foundQuery = $conn->prepare("SELECT COUNT(*) FROM posts WHERE post_type = 'found'");
$foundQuery->execute();
$totalFound = $foundQuery->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderator Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="top-navigation">
    <div class="nav-brand">
        <img src="../images/logo.jpg" alt="EAC Logo">
        <h2>EAC Lost & Found</h2>
    </div>
    <div class="nav-links">
        <a href="index.php" class="active">Home</a>
        <a href="lost.php">Lost Items</a>
        <a href="found.php">Found Items</a>
        <a href="../logout.php" class="logout-link">Logout</a>
    </div>
</nav>

<main class="page-content">
    <section class="welcome-section">
        <h1>Moderator Dashboard</h1>
        <p>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>!</p>
    </section>

    <section class="dashboard-cards">
        <div class="dashboard-card">
            <h3>Total Lost Items</h3>
            <h2><?= (int)$totalLost ?></h2>
            <a href="lost.php">View Lost Items</a>
        </div>

        <div class="dashboard-card">
            <h3>Total Found Items</h3>
            <h2><?= (int)$totalFound ?></h2>
            <a href="found.php">Manage Found Items</a>
        </div>

        <div class="dashboard-card">
            <h3>Upload Found Item</h3>
            <p>Report an item that has been found.</p>
            <a href="report.php">Upload Item</a>
        </div>
    </section>
</main>
</body>
</html>