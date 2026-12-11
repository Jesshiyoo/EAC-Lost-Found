
<?php
require_once "config/database.php";

// Get active lost and found items
$sql = "
    SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.user_id = users.user_id
    WHERE posts.status = 'active'
    ORDER BY posts.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>EAC Lost & Found</title>

    <link rel="stylesheet" href="css/style.css">
</head>



<body>

    <nav class="public-navbar">
        <a href="index.php" class="nav-brand">
            <img src="images/logo.jpg" alt="EAC Logo">
            <h2>EAC Lost & Found</h2>
        </a>
        <div class="public-nav-links">
            <a href="index.php">Home</a>
            <a href="login.html">Login</a>
            <a href="register.html">Register</a>
        </div>
    </nav>

    <main class="public-container">

        <div class="public-heading">
            <h1>Lost and Found Items</h1>
            <p>Browse items reported by the EAC community.</p>
        </div>

        <div class="public-items">

            <?php foreach ($items as $item): ?>

                <div class="public-card">

                    <?php if (!empty($item["image_path"])): ?>
                        <img
                            src="<?php echo htmlspecialchars($item["image_path"]); ?>"
                            alt="Item"
                        >
                    <?php else: ?>
                        <div class="public-no-image">
                            No image available
                        </div>
                    <?php endif; ?>

                    <div class="public-card-content">

                        <h3>
                            <?php echo htmlspecialchars($item["title"]); ?>
                        </h3>

                        <p>
                            <?php echo htmlspecialchars($item["description"]); ?>
                        </p>

                        <p>
                            <strong>Type:</strong>
                            <?php echo htmlspecialchars(ucfirst($item["post_type"])); ?>
                        </p>

                        <p>
                            <strong>Location:</strong>
                            <?php echo htmlspecialchars($item["location"]); ?>
                        </p>

                        <p>
                            <strong>Posted by:</strong>
                            <?php echo htmlspecialchars($item["username"]); ?>
                        </p>

                    </div>
                </div>

            <?php endforeach; ?>

            <?php if (count($items) === 0): ?>
                <p class="public-empty">No items available.</p>
            <?php endif; ?>

        </div>

    </main>

</body>
</html>

</html>
