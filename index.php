
<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}

// Make sure this page is for regular users only
if ($_SESSION["role"] !== "user") {
    header("Location: ../moderator/index.php");
    exit;
}

require_once "../config/database.php";

// Submit comment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_comment"])) {

    $postId = (int)($_POST["post_id"] ?? 0);
    $comment = trim($_POST["comment_text"] ?? "");

    if ($comment !== "" && strlen($comment) <= 2000) {

        // Check if the post exists and is an active lost item
        $checkPost = $conn->prepare("
            SELECT post_id
            FROM posts
            WHERE post_id = ?
            AND post_type = 'lost'
            AND status = 'active'
        ");

        $checkPost->execute([$postId]);

        if ($checkPost->fetch()) {

            // Insert comment
            $insertComment = $conn->prepare("
                INSERT INTO comments (post_id, user_id, comment_text)
                VALUES (?, ?, ?)
            ");

            $insertComment->execute([
                $postId,
                $_SESSION["user_id"],
                $comment
            ]);
        }
    }

    header("Location: index.php");
    exit;
}

// Get active lost items
$lostQuery = $conn->prepare("
    SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.user_id = users.user_id
    WHERE posts.post_type = 'lost'
    AND posts.status = 'active'
    ORDER BY posts.created_at DESC
");

$lostQuery->execute();
$lostItems = $lostQuery->fetchAll(PDO::FETCH_ASSOC);

// Get active found items
$foundQuery = $conn->prepare("
    SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.user_id = users.user_id
    WHERE posts.post_type = 'found'
    AND posts.status = 'active'
    ORDER BY posts.created_at DESC
");

$foundQuery->execute();
$foundItems = $foundQuery->fetchAll(PDO::FETCH_ASSOC);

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

    <nav class="navbar">
        <h2>Lost & Found</h2>

        <div>
            <a href="index.php">Dashboard</a>
            <a href="#lost-items">Lost Items</a>
            <a href="#found-items">Found Items</a>
            <a href="../logout.php">Logout</a>
        </div>
    </nav>

    <main class="dashboard-container">

        <h1>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h1>
        <p>Browse lost and found items posted by the community.</p>

        <!-- LOST ITEMS -->
        <section id="lost-items">

            <h2>Lost Items</h2>

            <?php if (count($lostItems) > 0): ?>

                <div class="items-container">

                    <?php foreach ($lostItems as $item): ?>

                        <div class="item-card">

                            <?php if (!empty($item["image_path"])): ?>
                                <img
                                    src="../<?php echo htmlspecialchars($item["image_path"]); ?>"
                                    alt="Lost item"
                                    class="item-image"
                                >
                            <?php endif; ?>

                            <div class="item-details">

                                <h3>
                                    <?php echo htmlspecialchars($item["title"]); ?>
                                </h3>

                                <p>
                                    <?php echo htmlspecialchars($item["description"]); ?>
                                </p>

                                <p>
                                    <strong>Location:</strong>
                                    <?php echo htmlspecialchars($item["location"]); ?>
                                </p>

                                <p>
                                    <strong>Date:</strong>
                                    <?php echo htmlspecialchars($item["created_at"]); ?>
                                </p>

                                <p>
                                    <strong>Posted by:</strong>
                                    <?php echo htmlspecialchars($item["username"]); ?>
                                </p>

                                <hr>

                                <!-- COMMENTS -->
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

                                    $commentQuery->execute([$item["post_id"]]);
                                    $comments = $commentQuery->fetchAll(PDO::FETCH_ASSOC);
                                    ?>

                                    <?php if (count($comments) > 0): ?>

                                        <?php foreach ($comments as $comment): ?>

                                            <div class="comment">

                                                <strong>
                                                    <?php echo htmlspecialchars($comment["username"]); ?>
                                                </strong>

                                                <p>
                                                    <?php echo nl2br(htmlspecialchars($comment["comment_text"])); ?>
                                                </p>

                                                <small>
                                                    <?php echo htmlspecialchars($comment["created_at"]); ?>
                                                </small>

                                            </div>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <p>No comments yet.</p>

                                    <?php endif; ?>

                                    <!-- COMMENT FORM -->
                                    <form method="POST" class="comment-form">

                                        <input
                                            type="hidden"
                                            name="post_id"
                                            value="<?php echo (int)$item["post_id"]; ?>"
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

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p>No lost items available.</p>

            <?php endif; ?>

        </section>


        <!-- FOUND ITEMS -->
        <section id="found-items">

            <h2>Found Items</h2>

            <?php if (count($foundItems) > 0): ?>

                <div class="items-container">

                    <?php foreach ($foundItems as $item): ?>

                        <div class="item-card">

                            <?php if (!empty($item["image_path"])): ?>
                                <img
                                    src="../<?php echo htmlspecialchars($item["image_path"]); ?>"
                                    alt="Found item"
                                    class="item-image"
                                >
                            <?php endif; ?>

                            <div class="item-details">

                                <h3>
                                    <?php echo htmlspecialchars($item["title"]); ?>
                                </h3>

                                <p>
                                    <?php echo htmlspecialchars($item["description"]); ?>
                                </p>

                                <p>
                                    <strong>Location:</strong>
                                    <?php echo htmlspecialchars($item["location"]); ?>
                                </p>

                                <p>
                                    <strong>Date:</strong>
                                    <?php echo htmlspecialchars($item["created_at"]); ?>
                                </p>

                                <p>
                                    <strong>Posted by:</strong>
                                    <?php echo htmlspecialchars($item["username"]); ?>
                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p>No found items available.</p>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>
