
<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}

// Allow regular users and moderators
if (!in_array($_SESSION["role"], ["user", "moderator"], true)) {
    header("Location: ../login.html");
    exit;
}

require_once "../config/database.php";

// ======================================
// SUBMIT COMMENT OR REPLY
// ======================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    (isset($_POST["submit_comment"]) || isset($_POST["submit_reply"]))
) {

    $postId = (int)($_POST["post_id"] ?? 0);
    $commentText = trim($_POST["comment_text"] ?? "");

    // Main comments have no parent comment
    $parentId = null;

    // If this is a reply, get the parent comment ID
    if (isset($_POST["submit_reply"])) {
        $parentId = (int)($_POST["parent_comment_id"] ?? 0);
    }

    if ($postId > 0 && $commentText !== "" && strlen($commentText) <= 2000) {

        // Check if lost item exists and is active
        $checkPost = $conn->prepare("
            SELECT post_id
            FROM posts
            WHERE post_id = ?
            AND post_type = 'lost'
            AND status = 'active'
        ");

        $checkPost->execute([$postId]);

        if ($checkPost->fetch()) {

            // Check if parent comment belongs to this post
            $validParent = true;

            if ($parentId !== null) {

                $checkParent = $conn->prepare("
                    SELECT comment_id
                    FROM comments
                    WHERE comment_id = ?
                    AND post_id = ?
                    AND parent_comment_id IS NULL
                ");

                $checkParent->execute([$parentId, $postId]);

                $validParent = (bool)$checkParent->fetch();
            }

            // Save comment or reply
            if ($validParent) {

                $insertComment = $conn->prepare("
                    INSERT INTO comments
                    (post_id, user_id, parent_comment_id, comment_text)
                    VALUES (?, ?, ?, ?)
                ");

                $insertComment->execute([
                    $postId,
                    $_SESSION["user_id"],
                    $parentId,
                    $commentText
                ]);
            }
        }
    }

    // Return to the correct comment section
    if (isset($_POST["submit_reply"]) && $parentId !== null) {
        header("Location: lost.php#comment-" . $parentId);
    } else {
        header("Location: lost.php#item-" . $postId);
    }

    exit;
}

// ======================================
// DELETE OWN LOST POST
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_post"])) {

    $postId = (int)($_POST["post_id"] ?? 0);

    $stmt = $conn->prepare("
        SELECT image_path
        FROM posts
        WHERE post_id = ?
        AND user_id = ?
        AND post_type = 'lost'
    ");

    $stmt->execute([$postId, $_SESSION["user_id"]]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($post) {

        $delete = $conn->prepare("
            DELETE FROM posts
            WHERE post_id = ?
            AND user_id = ?
            AND post_type = 'lost'
        ");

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

// ======================================
// GET LOST POSTS
// ======================================

$stmt = $conn->prepare("
    SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.user_id = users.user_id
    WHERE posts.post_type = 'lost'
    ORDER BY posts.created_at DESC
");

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

        <a href="report.php" class="primary-button">
            + Report Item
        </a>

    </div>

    <section class="posts-grid">

        <?php if (count($posts) > 0): ?>

            <?php foreach ($posts as $post): ?>

                <article class="item-card"
                         id="item-<?php echo (int)$post["post_id"]; ?>">

                    <?php if (!empty($post["image_path"])): ?>

                        <img
                            src="../uploads/<?php echo htmlspecialchars($post["image_path"]); ?>"
                            class="post-image"
                            alt="Lost item"
                        >

                    <?php else: ?>

                        <div class="image-placeholder">
                            No image available
                        </div>

                    <?php endif; ?>

                    <div class="item-info">

                        <h3>
                            <?php echo htmlspecialchars($post["title"]); ?>
                        </h3>

                        <p class="item-description">
                            <?php echo nl2br(htmlspecialchars($post["description"])); ?>
                        </p>

                        <p class="item-detail">
                            Location:
                            <?php echo htmlspecialchars($post["location"]); ?>
                        </p>

                        <p class="item-detail">
                            Date lost:
                            <?php echo htmlspecialchars($post["date_lost_found"]); ?>
                        </p>

                        <p class="item-detail">
                            Reported by:
                            <?php echo htmlspecialchars($post["username"]); ?>
                        </p>

                        <span class="status">
                            <?php echo htmlspecialchars($post["status"]); ?>
                        </span>

                        <!-- DELETE OWN POST -->

                        <?php if ($post["user_id"] == $_SESSION["user_id"] && $_SESSION["role"] === "user"): ?>

                            <form method="POST"
                                  class="delete-form"
                                  onsubmit="return confirm('Delete this report?');">

                                <input
                                    type="hidden"
                                    name="post_id"
                                    value="<?php echo (int)$post["post_id"]; ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_post"
                                    class="delete-button"
                                >
                                    Delete
                                </button>

                            </form>

                        <?php endif; ?>

                        <!-- COMMENT SECTION -->

                        <div class="comment-section">

                            <h4>Comments</h4>

                            <?php

                            $commentQuery = $conn->prepare("
                                SELECT comments.*, users.username
                                FROM comments
                                JOIN users ON comments.user_id = users.user_id
                                WHERE comments.post_id = ?
                                ORDER BY comments.created_at ASC
                            ");

                            $commentQuery->execute([$post["post_id"]]);
                            $allComments = $commentQuery->fetchAll(PDO::FETCH_ASSOC);

                            $mainComments = [];

                            foreach ($allComments as $c) {
                                if ($c["parent_comment_id"] === null) {
                                    $mainComments[] = $c;
                                }
                            }

                            ?>

                            <?php if (count($mainComments) > 0): ?>

                                <?php foreach ($mainComments as $comment): ?>

                                    <div class="comment"
                                         id="comment-<?php echo (int)$comment["comment_id"]; ?>">

                                        <strong>
                                            <?php echo htmlspecialchars($comment["username"]); ?>
                                        </strong>

                                        <p>
                                            <?php echo nl2br(htmlspecialchars($comment["comment_text"])); ?>
                                        </p>

                                        <small>
                                            <?php echo htmlspecialchars($comment["created_at"]); ?>
                                        </small>

                                        <!-- DISPLAY REPLIES -->

                                        <?php foreach ($allComments as $reply): ?>

                                            <?php if ((int)$reply["parent_comment_id"] === (int)$comment["comment_id"]): ?>

                                                <div class="comment-reply">

                                                    <strong>
                                                        <?php echo htmlspecialchars($reply["username"]); ?>
                                                    </strong>

                                                    <p>
                                                        <?php echo nl2br(htmlspecialchars($reply["comment_text"])); ?>
                                                    </p>

                                                    <small>
                                                        <?php echo htmlspecialchars($reply["created_at"]); ?>
                                                    </small>

                                                </div>

                                            <?php endif; ?>

                                        <?php endforeach; ?>

                                        <!-- REPLY FORM -->

                                        <?php if ($post["status"] === "active"): ?>

                                            <form method="POST" class="reply-form">

                                                <input
                                                    type="hidden"
                                                    name="post_id"
                                                    value="<?php echo (int)$post["post_id"]; ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="parent_comment_id"
                                                    value="<?php echo (int)$comment["comment_id"]; ?>"
                                                >

                                                <textarea
                                                    name="comment_text"
                                                    placeholder="Write a reply..."
                                                    maxlength="2000"
                                                    required
                                                ></textarea>

                                                <button type="submit" name="submit_reply">
                                                    Reply
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <p class="no-comments">
                                    No comments yet.
                                </p>

                            <?php endif; ?>

                            <!-- NEW MAIN COMMENT -->

                            <?php if ($post["status"] === "active"): ?>

                                <form method="POST" class="comment-form">

                                    <input
                                        type="hidden"
                                        name="post_id"
                                        value="<?php echo (int)$post["post_id"]; ?>"
                                    >

                                    <textarea
                                        name="comment_text"
                                        placeholder="Do you recognize this item? Write a comment..."
                                        maxlength="2000"
                                        required
                                    ></textarea>

                                    <button type="submit" name="submit_comment">
                                        Submit Comment
                                    </button>

                                </form>

                            <?php else: ?>

                                <p class="comment-closed">
                                    Comments are unavailable because this item is no longer active.
                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-state">
                No lost items reported yet.
            </p>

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
