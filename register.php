<?php
session_start();
require_once "config.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";

    } else {
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = "This email is already registered.";

        } else {
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (full_name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $full_name,
                $email,
                $hashed_password
            );

            if ($stmt->execute()) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account | FinTrack</title>
<link rel="stylesheet" href="style.css">
</head>

<body class="auth-body">

<div class="auth-container">

    <div class="auth-brand">
        <div class="brand-icon">F</div>
        <h1>FinTrack</h1>
        <p>Your money. Your control. Your future.</p>
    </div>

    <div class="auth-card">

        <h2>Create your account</h2>

        <p class="auth-subtitle">
            Start managing your student finances smarter.
        </p>

        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Full name</label>
            <input
                type="text"
                name="full_name"
                placeholder="Enter your full name"
                value="<?= htmlspecialchars($_POST["full_name"] ?? "") ?>"
                maxlength="100"
                required
            >

            <label>Email address</label>
            <input
                type="email"
                name="email"
                placeholder="you@example.com"
                value="<?= htmlspecialchars($_POST["email"] ?? "") ?>"
                maxlength="100"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Minimum 8 characters"
                minlength="8"
                required
            >

            <label>Confirm password</label>
            <input
                type="password"
                name="confirm_password"
                placeholder="Enter your password again"
                minlength="8"
                required
            >

            <button type="submit" class="primary-btn">
                Create Account
            </button>

        </form>

        <p class="auth-footer">
            Already have an account?
            <a href="login.php">Sign in</a>
        </p>

    </div>

    <p class="auth-note">
        © 2026 FinTrack. Manage smarter. Live better.
    </p>

</div>

</body>
</html>