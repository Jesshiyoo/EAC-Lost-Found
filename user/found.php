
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

require_once "../config/database.php";

$stmt = $conn->prepare(
    "SELECT posts.*, users.username
     FROM posts
     JOIN users ON posts.user_id = users.user_id
     WHERE posts.post_type = 'found'
     ORDER BY posts.created_at DESC"
);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Found Items</title>
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>

<nav class="top-navigation">
    <h2 class="logo">Lost & Found</h2>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="lost.php">Lost Items</a>
        <a href="found.php" class="active">Found Items</a>
    </div>

    <div class="nav-logo">
        <img src="../images/logo.jpg" alt="Lost and Found Logo">
    </div>

    <a href="../logout.php" class="logout-link">Logout</a>
</nav>

<main class="page-content">

    <div class="page-heading">
        <div>
            <h1>Found Items</h1>
            <p>Browse items found and reported around the campus.</p>
        </div>
    </div>

    <section class="posts-grid">

        <?php if (count($posts) > 0): ?>

            <?php foreach ($posts as $post): ?>
                <article class="item-card">

                    <?php if (!empty($post["image_path"])): ?>
                        <img
                            src="../uploads/<?= htmlspecialchars($post["image_path"]) ?>"
                            class="post-image"
                            alt="Found item"
                        >
                    <?php else: ?>
                        <div class="image-placeholder">No image available</div>
                    <?php endif; ?>

                    <div class="item-info">
                        <h3><?= htmlspecialchars($post["title"]) ?></h3>

                        <p class="item-description">
                            <?= nl2br(htmlspecialchars($post["description"])) ?>
                        </p>

                        <p class="item-detail">
                            Location found: <?= htmlspecialchars($post["location"]) ?>
                        </p>

                        <p class="item-detail">
                            Date found: <?= htmlspecialchars($post["date_lost_found"]) ?>
                        </p>

                        <p class="item-detail">
                            Reported by: <?= htmlspecialchars($post["username"]) ?>
                        </p>

                        <span class="status">
                            <?= htmlspecialchars($post["status"]) ?>
                        </span>
                    </div>

                </article>
            <?php endforeach; ?>

        <?php else: ?>
            <p class="empty-state">No found items reported yet.</p>
        <?php endif; ?>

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
