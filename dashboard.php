<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$name = $_SESSION["full_name"];

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM income WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_income = $stmt->get_result()->fetch_assoc()["total"];

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM expenses WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_expenses = $stmt->get_result()->fetch_assoc()["total"];

$balance = $total_income - $total_expenses;

$stmt = $conn->prepare(
    "SELECT title, amount, category, expense_date AS date,
    'Expense' AS type
    FROM expenses WHERE user_id = ?
    UNION ALL
    SELECT title, amount, source AS category, income_date AS date,
    'Income' AS type
    FROM income WHERE user_id = ?
    ORDER BY date DESC LIMIT 8"
);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$transactions = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | FinTrack</title>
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
            <a href="dashboard.php" class="nav-link active">
                <span>▦</span> Dashboard
            </a>
            <a href="expenses.php" class="nav-link">
                <span>↗</span> Expenses
            </a>
            <a href="income.php" class="nav-link">
                <span>↙</span> Income
            </a>
            <a href="reports.php" class="nav-link">
                <span>▥</span> Reports
            </a>
            <a href="budget.php" class="nav-link">
                <span>◷</span> Budgets
            </a>
            <a href="about.php" class="nav-link">
    <span>ℹ️</span>
    <span>About FinTrack</span>
</a>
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
                <p class="topbar-greeting">FINANCIAL OVERVIEW</p>
                <h1>Dashboard</h1>
                <button id="themeToggle" type="button">
    🌙 Dark Mode
</button>
            </div>

            <div class="user-profile">
                <div class="avatar">
                    <?= strtoupper(substr($name, 0, 1)) ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($name) ?></strong>
                    <small>Student Account</small>
                </div>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h2>Hello, <?= htmlspecialchars($name) ?> 👋</h2>
                <p>Here's an overview of your financial activity.</p>
            </div>
            <span class="welcome-tag">FINTRACK OVERVIEW</span>
        </section>

        <section class="stats-grid">

            <div class="stat-card balance-card">
                <div class="stat-top">
                    <span>Available Balance</span>
                    <span class="stat-icon">◈</span>
                </div>
                <h2>KSh <?= number_format($balance, 2) ?></h2>
                <p>Your current financial position</p>
            </div>
            

            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Income</span>
                    <span class="stat-icon income-icon">↙</span>
                </div>
                <h2>KSh <?= number_format($total_income, 2) ?></h2>
                <p>Money received</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <span>Total Expenses</span>
                    <span class="stat-icon expense-icon">↗</span>
                </div>
                <h2>KSh <?= number_format($total_expenses, 2) ?></h2>
                <p>Money spent</p>
            </div>

        </section>

        <section class="content-panel">
            <div class="panel-heading">
                <div>
                    <h2>Recent Transactions</h2>
                    <p>Your latest financial activities</p>
                </div>
                <a href="expenses.php">Manage transactions →</a>
            </div>

            <div class="table-wrapper">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Category / Source</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Amount</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($transactions->num_rows > 0): ?>
                        <?php while ($row = $transactions->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($row["title"]) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($row["category"]) ?></td>
                                <td><?= htmlspecialchars($row["date"]) ?></td>
                                <td>
                                    <span class="type-badge <?= strtolower($row["type"]) ?>">
                                        <?= htmlspecialchars($row["type"]) ?>
                                    </span>
                                </td>
                                <td class="<?= strtolower($row["type"]) ?>-amount">
                                    <?= $row["type"] === "Income" ? "+" : "-" ?>
                                    KSh <?= number_format($row["amount"], 2) ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                No transactions yet. Start by recording your income or expenses.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="dashboard-footer">
            © 2026 FinTrack. All rights reserved.
        </footer>

    </main>
</div>
<script src="theme.js"></script>
</body>
</html>