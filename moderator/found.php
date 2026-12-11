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

// DELETE FOUND ITEM
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $postId = (int)$_POST["delete_id"];

    $deleteQuery = $conn->prepare(
        "SELECT image_path FROM posts
         WHERE post_id = ? AND post_type = 'found'"
    );
    $deleteQuery->execute([$postId]);
    $item = $deleteQuery->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        $deleteQuery = $conn->prepare(
            "DELETE FROM posts
             WHERE post_id = ? AND post_type = 'found'"
        );
        $deleteQuery->execute([$postId]);

        if (!empty($item["image_path"])) {
            $imagePath = "../uploads/" . basename($item["image_path"]);
            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }
    }

    header("Location: found.php");
    exit;
}

// UPDATE FOUND ITEM STATUS
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {
    $status = $_POST["status"] ?? "";
    $postId = (int)($_POST["post_id"] ?? 0);

    if (in_array($status, ["active", "returned"], true)) {
        $updateQuery = $conn->prepare(
            "UPDATE posts
             SET status = ?
             WHERE post_id = ? AND post_type = 'found'"
        );
        $updateQuery->execute([$status, $postId]);
    }

    header("Location: found.php");
    exit;
}

// FETCH FOUND ITEMS
$query = $conn->prepare(
    "SELECT posts.*, users.username
     FROM posts
     JOIN users ON posts.user_id = users.user_id
     WHERE posts.post_type = 'found'
     ORDER BY posts.created_at DESC"
);
$query->execute();
$foundItems = $query->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Found Items</title>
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
    <div class="page-heading">
        <div>
            <h1>Found Items</h1>
            <p>View and manage items found on campus.</p>
        </div>
        <a href="report.php" class="primary-button">Upload Found Item</a>
    </div>

    <section class="posts-grid">
        <?php if (count($foundItems) > 0): ?>
            <?php foreach ($foundItems as $item): ?>
                <article class="item-card">
                    <?php if (!empty($item["image_path"])): ?>
                        <img src="../uploads/<?= htmlspecialchars($item["image_path"]) ?>" class="post-image" alt="Found item">
                    <?php else: ?>
                        <div class="image-placeholder">No Image</div>
                    <?php endif; ?>

                    <div class="item-info">
                        <h3><?= htmlspecialchars($item["title"]) ?></h3>
                        <p class="item-description"><?= nl2br(htmlspecialchars($item["description"])) ?></p>
                        <p class="item-detail"><strong>Location:</strong> <?= htmlspecialchars($item["location"]) ?></p>
                        <p class="item-detail"><strong>Date Found:</strong> <?= htmlspecialchars($item["date_lost_found"]) ?></p>
                        <p class="item-detail"><strong>Posted by:</strong> <?= htmlspecialchars($item["username"]) ?></p>
                        <p class="item-detail">
                            <strong>Status:</strong>
                            <span class="status <?= htmlspecialchars(strtolower($item["status"])) ?>">
                                <?= htmlspecialchars($item["status"]) ?>
                            </span>
                        </p>

                        <form method="POST" class="item-actions">
                            <input type="hidden" name="post_id" value="<?= (int)$item["post_id"] ?>">
                            <select name="status">
                                <option value="active" <?= $item["status"] === "active" ? "selected" : "" ?>>Active</option>
                                <option value="returned" <?= $item["status"] === "returned" ? "selected" : "" ?>>Returned</option>
                            </select>
                            <button type="submit" name="update_status">Update Status</button>
                        </form>

                        <form method="POST" class="delete-form" onsubmit="return confirm('Delete this found item?');">
                            <button type="submit" name="delete_id" value="<?= (int)$item["post_id"] ?>" class="delete-button">Delete Item</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-state">No found items have been uploaded yet.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>