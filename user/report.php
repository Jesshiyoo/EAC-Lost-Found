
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

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $date = $_POST["date_lost_found"] ?? "";

    if ($title === "" || $description === "" || $location === "" || $date === "") {
        $message = "Please fill in all required fields.";
    } else {
        $imageName = null;

        if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES["image"];

            if ($file["error"] !== UPLOAD_ERR_OK || $file["size"] > 5 * 1024 * 1024) {
                $message = "Image must be under 5MB.";
            } else {
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $fileInfo->file($file["tmp_name"]);

                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowed[$mime]) || getimagesize($file["tmp_name"]) === false) {
                    $message = "Please upload a valid JPG, PNG, or WEBP image.";
                } else {
                    if (!is_dir("../uploads")) {
                        mkdir("../uploads", 0755, true);
                    }

                    $imageName = bin2hex(random_bytes(16)) . "." . $allowed[$mime];

                    if (!move_uploaded_file($file["tmp_name"], "../uploads/" . $imageName)) {
                        $message = "Image upload failed.";
                        $imageName = null;
                    }
                }
            }
        }

        if ($message === "") {
            $stmt = $conn->prepare(
                "INSERT INTO posts
                (user_id, post_type, title, description, location,
                 date_lost_found, image_path)
                VALUES (?, 'lost', ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $_SESSION["user_id"],
                $title,
                $description,
                $location,
                $date,
                $imageName
            ]);

            header("Location: lost.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Lost Item</title>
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

<main class="report-page">

    <h1>Report a Lost Item</h1>
    <p>Fill in the details of the item you lost.</p>

    <?php if ($message !== ""): ?>
        <p class="message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="report-form">

        <label>Item Name</label>
        <input type="text" name="title" maxlength="150" required>

        <label>Description</label>
        <textarea name="description" required></textarea>

        <label>Location Lost</label>
        <input type="text" name="location" required>

        <label>Date Lost</label>
        <input type="date" name="date_lost_found" required>

        <label>Upload Image</label>
        <input type="file" name="image"
               accept="image/jpeg,image/png,image/webp">

        <div class="report-actions">
            <a href="lost.php" class="cancel-button">Cancel</a>
            <button type="submit" class="submit-button">Submit Report</button>
        </div>

    </form>

</main>

</body>

<footer class="site-footer">
    <h3>EAC Lost & Found</h3>
    <p>Emilio Aguinaldo College - Cavite</p>
    <p>Helping students reconnect with their lost belongings.</p>
    <small>&copy; 2026 EAC Lost & Found. All rights reserved.</small>
</footer>

</html>
