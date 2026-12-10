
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

// Delete found item
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {

    $deleteQuery = $conn->prepare("
        SELECT image_path
        FROM posts
        WHERE post_id = ? AND post_type = 'found'
    ");
    $deleteQuery->execute([$_POST["delete_id"]]);
    $item = $deleteQuery->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        $deleteQuery = $conn->prepare("
            DELETE FROM posts
            WHERE post_id = ? AND post_type = 'found'
        ");
        $deleteQuery->execute([$_POST["delete_id"]]);

        if (!empty($item["image_path"])) {
            $imagePath = "../uploads/" . basename($item["image_path"]);

            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
    }

    header("Location: found.php");
    exit;
}

// Update found item status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $status = $_POST["status"];
    $postId = $_POST["post_id"];

    if (in_array($status, ["active", "returned"], true)) {
        $updateQuery = $conn->prepare("
            UPDATE posts
            SET status = ?
            WHERE post_id = ? AND post_type = 'found'
        ");

        $updateQuery->execute([$status, $postId]);
    }

    header("Location: found.php");
    exit;
}

// Fetch found items
$query = $conn->prepare("
    SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.user_id = users.user_id
    WHERE posts.post_type = 'found'
    ORDER BY posts.created_at DESC
");

$query->execute();
$foundItems = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Found Items</title>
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

    <h1>Found Items</h1>
    <p>View and manage items found on campus.</p>

    <a href="report.php" class="report-button">
        Upload Found Item
    </a>

    <div class="posts-grid">

        <?php if (count($foundItems) > 0): ?>

            <?php foreach ($foundItems as $item): ?>

                <div class="item-card">

                    <?php if (!empty($item["image_path"])): ?>
                        <img
                            src="../uploads/<?php echo htmlspecialchars($item["image_path"]); ?>"
                            alt="Found item"
                        >
                    <?php else: ?>
                        <div class="no-image">No Image</div>
                    <?php endif; ?>

                    <div class="item-content">

                        <h3><?php echo htmlspecialchars($item["title"]); ?></h3>

                        <p><?php echo htmlspecialchars($item["description"]); ?></p>

                        <p>
                            <strong>Location:</strong>
                            <?php echo htmlspecialchars($item["location"]); ?>
                        </p>

                        <p>
                            <strong>Date Found:</strong>
                            <?php echo htmlspecialchars($item["date_lost_found"]); ?>
                        </p>

                        <p>
                            <strong>Posted by:</strong>
                            <?php echo htmlspecialchars($item["username"]); ?>
                        </p>

                        <p>
                            <strong>Status:</strong>
                            <?php echo htmlspecialchars($item["status"]); ?>
                        </p>

                        <form method="POST">
                            <input type="hidden" name="post_id"
                                value="<?php echo $item["post_id"]; ?>">

                            <select name="status">
                                <option value="active"
                                    <?php echo $item["status"] === "active" ? "selected" : ""; ?>>
                                    Active
                                </option>

                                <option value="returned"
                                    <?php echo $item["status"] === "returned" ? "selected" : ""; ?>>
                                    Returned
                                </option>
                            </select>

                            <button type="submit" name="update_status">
                                Update Status
                            </button>
                        </form>

                                                <form method="POST"
                              onsubmit="return confirm('Delete this found item?');">

                            <input type="hidden" name="delete_id"
                                value="<?php echo $item["post_id"]; ?>">

                            <button type="submit" class="delete-button">
                                Delete Item
                            </button>
                        </form>

                        <!-- USER COMMENTS AND REPLIES -->
                        <div class="comment-section">

                            <h4>User Comments</h4>

                            <?php
                            $commentQuery = $conn->prepare("
                                SELECT comments.*, users.username
                                FROM comments
                                JOIN users ON comments.user_id = users.user_id
                                WHERE comments.post_id = ?
                                ORDER BY comments.created_at ASC
                            ");

                            $commentQuery->execute([$item["post_id"]]);
                            $allComments = $commentQuery->fetchAll(PDO::FETCH_ASSOC);

                            $mainComments = [];

                            foreach ($allComments as $comment) {
                                if ($comment["parent_comment_id"] === null) {
                                    $mainComments[] = $comment;
                                }
                            }
                            ?>

                            <?php if (count($mainComments) > 0): ?>

                                <?php foreach ($mainComments as $comment): ?>

                                    <div class="comment" id="comment-<?php echo $comment["comment_id"]; ?>">

                                        <strong>
                                            <?php echo htmlspecialchars($comment["username"]); ?>
                                        </strong>

                                        <p>
                                            <?php echo nl2br(htmlspecialchars($comment["comment_text"])); ?>
                                        </p>

                                        <small>
                                            <?php echo htmlspecialchars($comment["created_at"]); ?>
                                        </small>

                                        <!-- REPLIES -->
                                        <?php foreach ($allComments as $reply): ?>

                                            <?php if ($reply["parent_comment_id"] == $comment["comment_id"]): ?>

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

                                        <!-- MODERATOR REPLY FORM -->
                                        <?php if ($item["status"] === "active"): ?>

                                            <form method="POST" action="../user/found.php" class="reply-form">

                                                <input type="hidden" name="post_id"
                                                    value="<?php echo $item["post_id"]; ?>">

                                                <input type="hidden" name="parent_comment_id"
                                                    value="<?php echo $comment["comment_id"]; ?>">

                                                <textarea name="comment_text"
                                                    placeholder="Reply to this comment..."
                                                    required></textarea>

                                                <button type="submit" name="submit_reply">
                                                    Reply
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <p class="no-comments">No comments yet.</p>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No found items have been uploaded yet.</p>

        <?php endif; ?>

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
