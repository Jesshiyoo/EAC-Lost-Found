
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

// DELETE ANY COMMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_comment"])) {
    $commentId = (int) $_POST["comment_id"];
    $postId = (int) $_POST["post_id"];

    $stmt = $conn->prepare(
        "DELETE c FROM comments c
         INNER JOIN posts p ON c.post_id = p.post_id
         WHERE c.comment_id = ? AND c.post_id = ?
         AND p.post_type = 'lost'"
    );
    $stmt->execute([$commentId, $postId]);

    header("Location: lost.php#comments-" . $postId);
    exit;
}

// GET LOST POSTS
$query = $conn->prepare(
    "SELECT posts.*, users.username
     FROM posts
     JOIN users ON posts.user_id = users.user_id
     WHERE posts.post_type = 'lost'
     ORDER BY posts.created_at DESC"
);
$query->execute();
$lostItems = $query->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost Items</title>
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
            <h1>Lost Items</h1>
            <p>View all lost-item reports submitted by students.</p>
        </div>
    </div>

    <section class="posts-grid">
        <?php if (count($lostItems) > 0): ?>
            <?php foreach ($lostItems as $item): ?>
                <article class="item-card">
                    <?php if (!empty($item["image_path"])): ?>
                        <img src="../uploads/<?= htmlspecialchars($item["image_path"]) ?>" class="post-image" alt="Lost item">
                    <?php else: ?>
                        <div class="image-placeholder">No Image</div>
                    <?php endif; ?>

                    <div class="item-info">
                        <h3><?= htmlspecialchars($item["title"]) ?></h3>
                        <p class="item-description"><?= nl2br(htmlspecialchars($item["description"])) ?></p>
                        <p class="item-detail"><strong>Location:</strong> <?= htmlspecialchars($item["location"]) ?></p>
                        <p class="item-detail"><strong>Date Lost:</strong> <?= htmlspecialchars($item["date_lost_found"]) ?></p>
                        <p class="item-detail"><strong>Reported by:</strong> <?= htmlspecialchars($item["username"]) ?></p>
                        <span class="status <?= htmlspecialchars(strtolower($item["status"])) ?>">
                            <?= htmlspecialchars($item["status"]) ?>
                        </span>

                        <details class="comments-section" id="comments-<?= (int)$item["post_id"] ?>">
                            <?php
                            $commentStmt = $conn->prepare(
                                "SELECT comments.*, users.username
                                 FROM comments
                                 JOIN users ON comments.user_id = users.user_id
                                 WHERE comments.post_id = ?
                                 ORDER BY comments.created_at ASC"
                            );
                            $commentStmt->execute([$item["post_id"]]);
                            $comments = $commentStmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <summary>
                                <span>Comments (<?= count($comments) ?>)</span>
                            </summary>

                            <div class="comments-content">
                                <?php if ($comments): ?>
                                    <?php foreach ($comments as $comment): ?>
                                        <div class="comment-item">
                                            <div class="comment-header">
                                                <strong><?= htmlspecialchars($comment["username"]) ?></strong>
                                                <small><?= htmlspecialchars($comment["created_at"]) ?></small>
                                            </div>
                                            <p><?= nl2br(htmlspecialchars($comment["comment_text"])) ?></p>

                                            <form method="POST" onsubmit="return confirm('Delete this comment?');">
                                                <input type="hidden" name="comment_id" value="<?= (int)$comment["comment_id"] ?>">
                                                <input type="hidden" name="post_id" value="<?= (int)$item["post_id"] ?>">
                                                <button type="submit" name="delete_comment" class="delete-comment">Delete Comment</button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="no-comments">No comments yet.</p>
                                <?php endif; ?>
                            </div>
                        </details>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-state">No lost items have been reported yet.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
