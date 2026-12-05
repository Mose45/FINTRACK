<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";

if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    header("Location: expenses.php");
    exit;
}

$id = (int) $_GET["id"];

// Fetch the selected expense belonging to this user
$stmt = $conn->prepare(
    "SELECT * FROM expenses WHERE id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$expense = $stmt->get_result()->fetch_assoc();

if (!$expense) {
    header("Location: expenses.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST["title"]);
    $amount = $_POST["amount"];
    $category = trim($_POST["category"]);
    $description = trim($_POST["description"]);
    $expense_date = $_POST["expense_date"];

    if (
        $title === "" ||
        $category === "" ||
        !is_numeric($amount) ||
        $amount <= 0 ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expense_date)
    ) {
        $error = "Please enter valid expense details.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE expenses
             SET title = ?, amount = ?, category = ?,
                 description = ?, expense_date = ?
             WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param(
            "sdsssii",
            $title,
            $amount,
            $category,
            $description,
            $expense_date,
            $id,
            $user_id
        );

        if ($stmt->execute()) {
            header("Location: expenses.php?updated=1");
            exit;
        } else {
            $error = "Unable to update expense.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense | FinTrack</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="dashboard-body">
<div class="dashboard-layout">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">F</div>
            <h2>FinTrack</h2>
        </div>

        <p class="nav-label">MAIN MENU</p>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-link"><span>▦</span> Dashboard</a>
            <a href="expenses.php" class="nav-link active"><span>↗</span> Expenses</a>
            <a href="income.php" class="nav-link"><span>↙</span> Income</a>
            <a href="reports.php" class="nav-link"><span>▥</span> Reports</a>
            <a href="budget.php" class="nav-link"><span>◷</span> Budgets</a>
        </nav>

        <div class="sidebar-bottom">
            <p>PERSONAL FINANCE</p>
            <a href="logout.php" class="nav-link logout-link">
                <span>⇥</span> Sign Out
            </a>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <p class="topbar-greeting">FINANCIAL MANAGEMENT</p>
                <h1>Edit Expense</h1>
            </div>
        </header>

        <section class="content-panel">
            <div class="panel-heading">
                <div>
                    <h2>Update Expense Details</h2>
                    <p>Make changes to your recorded transaction.</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="expense-form">

                <div class="form-group">
                    <label>Expense name</label>
                    <input type="text" name="title"
                        value="<?= htmlspecialchars($expense["title"]) ?>" required>
                </div>

                <div class="form-group">
                    <label>Amount (KSh)</label>
                    <input type="number" name="amount"
                        value="<?= htmlspecialchars($expense["amount"]) ?>"
                        min="0.01" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select name="category" required>
                        <?php
                        $options = [
                            "Food", "Transport", "Accommodation",
                            "Shopping", "Education", "Entertainment", "Other"
                        ];
                        foreach ($options as $option):
                        ?>
                            <option value="<?= $option ?>"
                                <?= $expense["category"] === $option ? "selected" : "" ?>>
                                <?= $option ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="expense_date"
                        value="<?= htmlspecialchars($expense["expense_date"]) ?>" required>
                </div>

                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea name="description"><?= htmlspecialchars($expense["description"] ?? "") ?></textarea>
                </div>

                <button type="submit" class="primary-btn">
                    Update Expense
                </button>

            </form>

            <p class="auth-footer">
                <a href="expenses.php">← Back to Expenses</a>
            </p>
        </section>

    </main>
</div>
</body>
</html>