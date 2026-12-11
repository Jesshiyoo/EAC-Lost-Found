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

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $date = $_POST["date_lost_found"] ?? "";

    if ($title === "" || $description === "" || $location === "" || $date === "") {
        $error = "Please fill in all required fields.";
    } else {
        $imageName = null;

        if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
                $error = "There was a problem uploading the image.";
            } elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {
                $error = "Image must not exceed 5MB.";
            } else {
                $allowedTypes = ["image/jpeg", "image/png", "image/webp"];
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($_FILES["image"]["tmp_name"]);

                if (!in_array($mimeType, $allowedTypes, true) ||
                    getimagesize($_FILES["image"]["tmp_name"]) === false) {
                    $error = "Only JPG, PNG, and WEBP images are allowed.";
                } else {
                    $extension = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    $imageName = bin2hex(random_bytes(16)) . "." . $extension[$mimeType];
                    $uploadDirectory = "../uploads/";

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    if (!move_uploaded_file(
                        $_FILES["image"]["tmp_name"],
                        $uploadDirectory . $imageName
                    )) {
                        $error = "Failed to save the uploaded image.";
                    }
                }
            }
        }

        if ($error === "") {
            $query = $conn->prepare(
                "INSERT INTO posts
                (user_id, post_type, title, description, location, date_lost_found, image_path, status)
                VALUES (?, 'found', ?, ?, ?, ?, ?, 'active')"
            );

            $query->execute([
                $_SESSION["user_id"],
                $title,
                $description,
                $location,
                $date,
                $imageName
            ]);

            header("Location: found.php");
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
    <title>Upload Found Item</title>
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

<main class="report-page">
    <h1>Upload Found Item</h1>
    <p>Provide the details of the item found on campus.</p>

    <?php if ($error !== ""): ?>
        <p class="error-message"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="report-form">
        <label>Item Name</label>
        <input type="text" name="title" required>

        <label>Description</label>
        <textarea name="description" required></textarea>

        <label>Location Found</label>
        <input type="text" name="location" required>

        <label>Date Found</label>
        <input type="date" name="date_lost_found" required>

        <label>Item Image (Optional)</label>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">

        <div class="report-actions">
            <a href="found.php" class="cancel-button">Cancel</a>
            <button type="submit" class="submit-button">Upload Found Item</button>
        </div>
    </form>
</main>
</body>
</html>