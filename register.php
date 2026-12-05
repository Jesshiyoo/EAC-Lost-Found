
<?php
require_once "config/database.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Please enter valid information.");
    }

    if (strlen($password) < 8 ||
        !preg_match("/[a-z]/", $password) ||
        !preg_match("/[A-Z]/", $password)) {
        die("Password must have at least 8 characters, one uppercase and one lowercase letter.");
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    try {
        $sql = "INSERT INTO users (username, email, password)
                VALUES (:username, :email, :password)";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ":username" => $username,
            ":email" => $email,
            ":password" => $hashedPassword
        ]);

        header("Location: login.html");
        exit;

    } catch (PDOException $e) {
        if ($e->getCode() == "23000") {
            die("Email is already registered.");
        }

        die("Registration failed. Please try again.");
    }
}
?>
