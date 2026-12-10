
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

// Count lost items
$lostQuery = $conn->prepare(
    "SELECT COUNT(*) FROM posts WHERE post_type = 'lost'"
);
$lostQuery->execute();
$totalLost = $lostQuery->fetchColumn();

// Count found items
$foundQuery = $conn->prepare(
    "SELECT COUNT(*) FROM posts WHERE post_type = 'found'"
);
$foundQuery->execute();
$totalFound = $foundQuery->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderator Dashboard</title>
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>

<nav class="navbar">
    <h2>Lost & Found</h2>

    <div class="nav-links">
        <a href="index.php">Dashboard</a>
        <a href="lost.php">Lost Items</a>
        <a href="found.php">Found Items</a>
        <a href="../logout.php">Logout</a>
    </div>
    
    <div class="nav-logo">
        <img src="../images/logo.jpg" alt="Lost and Found Logo">
    </div>
    
</nav>

<main class="dashboard-container">

    <h1>Moderator Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</p>

    <div class="dashboard-cards">

        <div class="dashboard-card">
            <h3>Total Lost Items</h3>
            <h2><?php echo $totalLost; ?></h2>
            <a href="lost.php">View Lost Items</a>
        </div>

        <div class="dashboard-card">
            <h3>Total Found Items</h3>
            <h2><?php echo $totalFound; ?></h2>
            <a href="found.php">Manage Found Items</a>
        </div>

        <div class="dashboard-card">
            <h3>Upload Found Item</h3>
            <p>Report an item that has been found.</p>
            <a href="report.php">Upload Item</a>
        </div>

    </div>

</main>

</body>
<footer class="site-footer">
    <h3>EAC Lost & Found</h3>
    <p>Emilio Aguinaldo College - Cavite</p>
    <p>Helping students reconnect with their lost belongings.</p>
    <small>&copy; 2026 EAC Lost & Found. All rights reserved.</small>
</footer>
</html>
