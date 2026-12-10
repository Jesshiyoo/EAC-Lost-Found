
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

        // Handle image upload
        if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
                $error = "There was a problem uploading the image.";
            } elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {
                $error = "Image must not exceed 5MB.";
            } else {

                $allowedTypes = ["image/jpeg", "image/png", "image/webp"];

                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($_FILES["image"]["tmp_name"]);

                if (!in_array($mimeType, $allowedTypes, true)
                    || getimagesize($_FILES["image"]["tmp_name"]) === false) {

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

        // Save found item
        if ($error === "") {

            $query = $conn->prepare("
                INSERT INTO posts
                (user_id, post_type, title, description, location,
                 date_lost_found, image_path, status)
                VALUES (?, 'found', ?, ?, ?, ?, ?, 'active')
            ");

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

    <h1>Upload Found Item</h1>
    <p>Provide the details of the item found on campus.</p>

    <?php if ($error !== ""): ?>
        <p class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </p>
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

        <button type="submit" class="report-button">
            Upload Found Item
        </button>

        <a href="found.php">Cancel</a>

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
