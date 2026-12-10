
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}

if ($_SESSION["role"] !== "user") {
    header("Location: ../moderator/index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>

<nav class="top-navigation">
    <h2 class="logo">Lost & Found</h2>

    <div class="nav-links">
        <a href="index.php" class="active">Home</a>
        <a href="lost.php">Lost Items</a>
        <a href="found.php">Found Items</a>
    </div>

    <div class="nav-logo">
        <img src="../images/logo.jpg" alt="Lost and Found Logo">
    </div>

    <a href="../logout.php" class="logout-link">Logout</a>
</nav>

<main class="page-content">
    <section class="welcome-section">
        <h1>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>!</h1>
        <p>Find lost belongings and help other students recover their items.</p>
    </section>

    <section class="dashboard-cards">
        <div class="dashboard-card">
            <h3>Lost Items</h3>
            <p>Browse items reported lost around the campus.</p>
            <a href="lost.php">View Lost Items</a>
        </div>

        <div class="dashboard-card">
            <h3>Found Items</h3>
            <p>Check items found and reported by EAC staff.</p>
            <a href="found.php">View Found Items</a>
        </div>

        <div class="dashboard-card">
            <h3>Report an Item</h3>
            <p>Report an item that you have lost.</p>
            <a href="report.php">Create Report</a>
        </div>
    </section>
</main>

</body>

<footer class="site-footer">
    <h3>EAC Lost & Found</h3>
    <p>Emilio Aguinaldo College - Cavite</p>
    <p>Helping students reconnect with their lost belongings.</p>
    <small>&copy; 2026 EAC Lost & Found. All rights reserved.</small>
</footer>

</html>
