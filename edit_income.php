<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    header("Location: income.php");
    exit;
}

$id = (int) $_GET["id"];
$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT * FROM income WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$income = $result->fetch_assoc();

if (!$income) {
    header("Location: income.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"]);
    $amount = (float) $_POST["amount"];
    $source = trim($_POST["source"]);
    $income_date = $_POST["income_date"];

    if ($title === "" || $amount <= 0 || $source === "" || $income_date === "") {
        $error = "Please fill in all fields with valid information.";
    } else {
        $update = $conn->prepare(
            "UPDATE income SET title = ?, amount = ?, source = ?, income_date = ?
             WHERE id = ? AND user_id = ?"
        );

        $update->bind_param(
            "sdssii",
            $title,
            $amount,
            $source,
            $income_date,
            $id,
            $user_id
        );

        if ($update->execute()) {
            header("Location: income.php?updated=1");
            exit;
        } else {
            $error = "Unable to update income. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Income | FinTrack</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-body">

<div class="main-content">
    <div class="topbar">
        <h2>Edit Income</h2>
        <a href="income.php" class="edit-link">Back to Income</a>
    </div>

    <div class="expense-form-panel">
        <h3>Update Income Details</h3>

        <?php if ($error !== ""): ?>
            <p class="error-message">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="expense-form">

            <div class="form-group">
                <label>Income Title</label>
                <input type="text" name="title"
                    value="<?= htmlspecialchars($income["title"]) ?>" required>
            </div>

            <div class="form-group">
                <label>Amount (KSh)</label>
                <input type="number" name="amount" step="0.01" min="0.01"
                    value="<?= htmlspecialchars($income["amount"]) ?>" required>
            </div>

            <div class="form-group">
                <label>Income Source</label>
                <input type="text" name="source"
                    value="<?= htmlspecialchars($income["source"]) ?>" required>
            </div>

            <div class="form-group">
                <label>Date</label>
                <input type="date" name="income_date"
                    value="<?= htmlspecialchars($income["income_date"]) ?>" required>
            </div>

            <button type="submit">Save Changes</button>
        </form>
    </div>
</div>

</body>
</html>