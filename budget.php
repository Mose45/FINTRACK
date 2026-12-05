<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $category = trim($_POST["category"]);
    $amount = $_POST["amount"];
    $budget_month = $_POST["budget_month"];

    if (
        $category === "" ||
        !is_numeric($amount) ||
        $amount <= 0 ||
        !preg_match('/^\d{4}-\d{2}$/', $budget_month)
    ) {
        $error = "Please enter valid budget details.";
    } else {
        $budget_date = $budget_month . "-01";

        $stmt = $conn->prepare(
            "INSERT INTO budgets (user_id, category, amount, budget_month)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount)"
        );

        $stmt->bind_param(
            "isds",
            $user_id,
            $category,
            $amount,
            $budget_date
        );

        if ($stmt->execute()) {
            header("Location: budget.php?success=1");
            exit;
        } else {
            $error = "Unable to save budget. Please try again.";
        }
    }
}

if (isset($_GET["success"])) {
    $success = "Budget saved successfully!";
}

// Retrieve budgets and calculate actual spending
$stmt = $conn->prepare(
    "SELECT
        b.id,
        b.category,
        b.amount AS budget_amount,
        b.budget_month,
        COALESCE(SUM(e.amount), 0) AS spent
     FROM budgets b
     LEFT JOIN expenses e
        ON e.user_id = b.user_id
        AND e.category = b.category
        AND DATE_FORMAT(e.expense_date, '%Y-%m')
            = DATE_FORMAT(b.budget_month, '%Y-%m')
     WHERE b.user_id = ?
     GROUP BY b.id, b.category, b.amount, b.budget_month
     ORDER BY b.budget_month DESC, b.category ASC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$budgets = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budgets | FinTrack</title>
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
            <a href="expenses.php" class="nav-link"><span>↗</span> Expenses</a>
            <a href="income.php" class="nav-link"><span>↙</span> Income</a>
            <a href="reports.php" class="nav-link"><span>▥</span> Reports</a>
            <a href="budget.php" class="nav-link active"><span>◷</span> Budgets</a>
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
                <p class="topbar-greeting">FINANCIAL PLANNING</p>
                <h1>Budgets</h1>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h2>Plan your spending</h2>
                <p>Set limits and stay in control of your money.</p>
            </div>
        </section>

        <section class="content-panel">
            <div class="panel-heading">
                <div>
                    <h2>Create a Budget</h2>
                    <p>Set a monthly spending limit for a category</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="budget-form">

                <div class="form-group">
                    <label>Category</label>
                    <select name="category" required>
                        <option value="">Select category</option>
                        <option value="Food">Food</option>
                        <option value="Transport">Transport</option>
                        <option value="Accommodation">Accommodation</option>
                        <option value="Shopping">Shopping</option>
                        <option value="Education">Education</option>
                        <option value="Entertainment">Entertainment</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Monthly budget (KSh)</label>
                    <input type="number" name="amount"
                           placeholder="e.g. 5000"
                           min="0.01" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Budget month</label>
                    <input type="month" name="budget_month"
                           value="<?= date('Y-m') ?>" required>
                </div>

                <button type="submit" class="primary-btn">
                    Save Budget
                </button>

            </form>
        </section>

        <section class="content-panel budget-list-panel">
            <div class="panel-heading">
                <div>
                    <h2>Your Budgets</h2>
                    <p>Monitor your spending against your limits</p>
                </div>
            </div>

            <div class="budget-list">

                <?php if ($budgets->num_rows > 0): ?>

                    <?php while ($row = $budgets->fetch_assoc()): ?>

                        <?php
                        $budget_amount = (float)$row["budget_amount"];
                        $spent = (float)$row["spent"];

                        $percentage = $budget_amount > 0
                            ? ($spent / $budget_amount) * 100
                            : 0;

                        $remaining = $budget_amount - $spent;

                        $progress_class = $percentage >= 100
                            ? "over-budget"
                            : ($percentage >= 80 ? "near-budget" : "");
                        ?>

                        <div class="budget-item">

                            <div class="budget-item-top">
                                <div>
                                    <h3><?= htmlspecialchars($row["category"]) ?></h3>
                                    <p><?= date("F Y", strtotime($row["budget_month"])) ?></p>
                                </div>

                                <span class="budget-status <?= $progress_class ?>">
                                    <?= $percentage >= 100
                                        ? "Budget exceeded"
                                        : ($percentage >= 80 ? "Almost reached" : "On track") ?>
                                </span>
                            </div>

                            <div class="budget-numbers">
                                <strong>KSh <?= number_format($spent, 2) ?></strong>
                                <span>of KSh <?= number_format($budget_amount, 2) ?></span>
                            </div>

                            <div class="budget-progress">
                                <div class="budget-progress-fill <?= $progress_class ?>"
                                     style="width: <?= min(100, $percentage) ?>%">
                                </div>
                            </div>

                            <div class="budget-item-bottom">
                                <span><?= number_format($percentage, 1) ?>% used</span>

                                <strong>
                                    <?= $remaining >= 0
                                        ? "KSh " . number_format($remaining, 2) . " remaining"
                                        : "KSh " . number_format(abs($remaining), 2) . " over budget" ?>
                                </strong>
                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-state">
                        No budgets created yet. Create your first monthly budget above.
                    </div>

                <?php endif; ?>

            </div>
        </section>

        <footer class="dashboard-footer">
            © 2026 FinTrack. All rights reserved.
        </footer>

    </main>
</div>

</body>
</html>