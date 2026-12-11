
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

$userId = (int) $_SESSION["user_id"];

// ADD COMMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_comment"])) {
    $postId = (int) $_POST["post_id"];
    $commentText = trim($_POST["comment_text"] ?? "");

    if ($commentText !== "") {
        $check = $conn->prepare(
            "SELECT post_id FROM posts WHERE post_id = ? AND post_type = 'lost'"
        );
        $check->execute([$postId]);

        if ($check->fetch()) {
            $stmt = $conn->prepare(
                "INSERT INTO comments (post_id, user_id, comment_text) VALUES (?, ?, ?)"
            );
            $stmt->execute([$postId, $userId, $commentText]);
        }
    }

    header("Location: lost.php#comments-" . $postId);
    exit;
}

// DELETE OWN COMMENT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_comment"])) {
    $commentId = (int) $_POST["comment_id"];
    $postId = (int) $_POST["post_id"];

    $stmt = $conn->prepare(
        "DELETE c FROM comments c
         INNER JOIN posts p ON c.post_id = p.post_id
         WHERE c.comment_id = ? AND c.user_id = ?
         AND c.post_id = ? AND p.post_type = 'lost'"
    );
    $stmt->execute([$commentId, $userId, $postId]);

    header("Location: lost.php#comments-" . $postId);
    exit;
}

// DELETE OWN LOST POST
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_post"])) {
    $postId = (int) $_POST["post_id"];

    $stmt = $conn->prepare(
        "SELECT image_path FROM posts
         WHERE post_id = ? AND user_id = ? AND post_type = 'lost'"
    );
    $stmt->execute([$postId, $userId]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($post) {
        $delete = $conn->prepare(
            "DELETE FROM posts
             WHERE post_id = ? AND user_id = ? AND post_type = 'lost'"
        );
        $delete->execute([$postId, $userId]);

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
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="top-navigation">
    <div class="nav-brand">
        <img src="../images/logo.jpg" alt="EAC Logo">
        <h2>EAC Lost & Found</h2>
    </div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="lost.php" class="active">Lost Items</a>
        <a href="found.php">Found Items</a>
        <a href="../logout.php" class="logout-link">Logout</a>
    </div>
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
                        <img src="../uploads/<?= htmlspecialchars($post["image_path"]) ?>" class="post-image" alt="Lost item">
                    <?php else: ?>
                        <div class="image-placeholder">No image available</div>
                    <?php endif; ?>

                    <div class="item-info">
                        <h3><?= htmlspecialchars($post["title"]) ?></h3>
                        <p class="item-description"><?= nl2br(htmlspecialchars($post["description"])) ?></p>
                        <p class="item-detail">Location: <?= htmlspecialchars($post["location"]) ?></p>
                        <p class="item-detail">Date lost: <?= htmlspecialchars($post["date_lost_found"]) ?></p>
                        <p class="item-detail">Reported by: <?= htmlspecialchars($post["username"]) ?></p>
                        <span class="status <?= htmlspecialchars(strtolower($post["status"])) ?>">
                            <?= htmlspecialchars($post["status"]) ?>
                        </span>

                        <?php if ($post["user_id"] == $userId): ?>
                            <form method="POST" class="delete-form" onsubmit="return confirm('Delete this report?');">
                                <input type="hidden" name="post_id" value="<?= (int)$post["post_id"] ?>">
                                <button type="submit" name="delete_post" class="delete-button">Delete</button>
                            </form>
                        <?php endif; ?>

                        <details class="comments-section" id="comments-<?= (int)$post["post_id"] ?>">
                            <?php
                            $commentStmt = $conn->prepare(
                                "SELECT comments.*, users.username
                                 FROM comments
                                 JOIN users ON comments.user_id = users.user_id
                                 WHERE comments.post_id = ?
                                 ORDER BY comments.created_at ASC"
                            );
                            $commentStmt->execute([$post["post_id"]]);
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

                                            <?php if ((int)$comment["user_id"] === $userId): ?>
                                                <form method="POST" onsubmit="return confirm('Delete this comment?');">
                                                    <input type="hidden" name="comment_id" value="<?= (int)$comment["comment_id"] ?>">
                                                    <input type="hidden" name="post_id" value="<?= (int)$post["post_id"] ?>">
                                                    <button type="submit" name="delete_comment" class="delete-comment">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="no-comments">No comments yet.</p>
                                <?php endif; ?>

                                <form method="POST" class="comment-form">
                                    <input type="hidden" name="post_id" value="<?= (int)$post["post_id"] ?>">
                                    <textarea name="comment_text" rows="2" maxlength="1000" placeholder="Write a comment..." required></textarea>
                                    <button type="submit" name="add_comment">Post Comment</button>
                                </form>
                            </div>
                        </details>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-state">No lost items reported yet.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
