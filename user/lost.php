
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

// DELETE OWN LOST POST
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_post"])) {
    $postId = (int) $_POST["post_id"];

    $stmt = $conn->prepare(
        "SELECT image_path FROM posts
         WHERE post_id = ? AND user_id = ? AND post_type = 'lost'"
    );
    $stmt->execute([$postId, $_SESSION["user_id"]]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($post) {
        $delete = $conn->prepare(
            "DELETE FROM posts
             WHERE post_id = ? AND user_id = ? AND post_type = 'lost'"
        );
        $delete->execute([$postId, $_SESSION["user_id"]]);

        if (!empty($post["image_path"])) {
            $imagePath = "../uploads/" . basename($post["image_path"]);

            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }
    }

    header("Location: lost.php");
    exit;
}

// GET LOST POSTS
$stmt = $conn->prepare(
    "SELECT posts.*, users.username
     FROM posts
     JOIN users ON posts.user_id = users.user_id
     WHERE posts.post_type = 'lost'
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
    <title>Lost Items</title>
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>

<nav class="top-navigation">
    <h2 class="logo">Lost & Found</h2>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="lost.php" class="active">Lost Items</a>
        <a href="found.php">Found Items</a>
    </div>
    
    <div class="nav-logo">
        <img src="../images/logo.jpg" alt="Lost and Found Logo">
    </div>

    <a href="../logout.php" class="logout-link">Logout</a>
</nav>

<main class="page-content">

    <div class="page-heading">
        <div>
            <h1>Lost Items</h1>
            <p>Browse items reported lost around the campus.</p>
        </div>

        <a href="report.php" class="primary-button">+ Report Item</a>
    </div>

    <section class="posts-grid">

        <?php if (count($posts) > 0): ?>

            <?php foreach ($posts as $post): ?>
                <article class="item-card">

                    <?php if (!empty($post["image_path"])): ?>
                        <img
                            src="../uploads/<?= htmlspecialchars($post["image_path"]) ?>"
                            class="post-image"
                            alt="Lost item"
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
                            Location: <?= htmlspecialchars($post["location"]) ?>
                        </p>

                        <p class="item-detail">
                            Date lost: <?= htmlspecialchars($post["date_lost_found"]) ?>
                        </p>

                        <p class="item-detail">
                            Reported by: <?= htmlspecialchars($post["username"]) ?>
                        </p>

                        <span class="status">
                            <?= htmlspecialchars($post["status"]) ?>
                        </span>

                        <?php if ($post["user_id"] == $_SESSION["user_id"]): ?>
                            <form method="POST" class="delete-form"
                                  onsubmit="return confirm('Delete this report?');">
                                <input type="hidden" name="post_id"
                                       value="<?= (int)$post["post_id"] ?>">

                                <button type="submit" name="delete_post"
                                        class="delete-button">
                                    Delete
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                </article>
            <?php endforeach; ?>

        <?php else: ?>
            <p class="empty-state">No lost items reported yet.</p>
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
