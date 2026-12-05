<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Financial totals
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total FROM income WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_income = $stmt->get_result()->fetch_assoc()["total"];

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_expenses = $stmt->get_result()->fetch_assoc()["total"];

$balance = $total_income - $total_expenses;

// Expenses grouped by category
$stmt = $conn->prepare(
    "SELECT category, SUM(amount) AS total
     FROM expenses
     WHERE user_id = ?
     GROUP BY category
     ORDER BY total DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$categories = $stmt->get_result();

// Monthly financial summary
$stmt = $conn->prepare(
    "SELECT month, SUM(income_total) AS income_total,
            SUM(expense_total) AS expense_total
     FROM (
        SELECT DATE_FORMAT(income_date, '%Y-%m') AS month,
               SUM(amount) AS income_total, 0 AS expense_total
        FROM income
        WHERE user_id = ?
        GROUP BY DATE_FORMAT(income_date, '%Y-%m')

        UNION ALL

        SELECT DATE_FORMAT(expense_date, '%Y-%m') AS month,
               0 AS income_total, SUM(amount) AS expense_total
        FROM expenses
        WHERE user_id = ?
        GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
     ) AS monthly_data
     GROUP BY month
     ORDER BY month DESC"
);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$monthly = $stmt->get_result();
$chart_months = [];
while ($row = $monthly->fetch_assoc()) {
    $chart_months[] = [
        "month" => $row["month"],
        "expenses" => (float)$row["expense_total"]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | FinTrack</title>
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
            <a href="reports.php" class="nav-link active"><span>▥</span> Reports</a>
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
                <p class="topbar-greeting">FINANCIAL ANALYTICS</p>
                <h1>Reports</h1>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h2>Your financial reports</h2>
                <p>Understand your income, spending and financial position.</p>
            </div>
        </section>
        <div class="content-panel report-panel spending-chart">
    <div class="panel-heading">
        <div>
            <h2>Monthly Spending Trend</h2>
            <p>Compare your expenses across recorded months</p>
        </div>
    </div>

    <?php
    $max_expense = !empty($chart_months)
        ? max(array_column($chart_months, "expenses"))
        : 0;
    ?>

    <?php if (!empty($chart_months)): ?>
        <div class="chart-list">
            <?php foreach ($chart_months as $item): ?>
                <?php
                $percentage = $max_expense > 0
                    ? ($item["expenses"] / $max_expense) * 100
                    : 0;
                ?>

                <div class="chart-item">
                    <div class="chart-label">
                        <strong>
                            <?= date("M Y", strtotime($item["month"] . "-01")) ?>
                        </strong>
                        <span>KSh <?= number_format($item["expenses"], 2) ?></span>
                    </div>

                    <div class="chart-track">
                        <div class="chart-fill"
                             style="width: <?= $percentage ?>%;">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty-state">No monthly spending data available yet.</p>
    <?php endif; ?>
</div>

        <section class="report-stats">

            <div class="report-card">
                <p>Total Income</p>
                <h2 class="income-amount">
                    KSh <?= number_format($total_income, 2) ?>
                </h2>
                <small>All recorded income</small>
            </div>

            <div class="report-card">
                <p>Total Expenses</p>
                <h2 class="expense-amount">
                    KSh <?= number_format($total_expenses, 2) ?>
                </h2>
                <small>All recorded spending</small>
            </div>

            <div class="report-card">
                <p>Net Balance</p>
                <h2 class="<?= $balance >= 0 ? 'income-amount' : 'expense-amount' ?>">
                    KSh <?= number_format($balance, 2) ?>
                </h2>
                <small>Income minus expenses</small>
            </div>

        </section>

        <section class="content-panel report-panel">
            <div class="panel-heading">
                <div>
                    <h2>Spending by Category</h2>
                    <p>See where most of your money goes</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Total Spent</th>
                            <th>Share of Expenses</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($categories->num_rows > 0): ?>
                            <?php while ($row = $categories->fetch_assoc()): ?>
                                <?php
                                $percentage = $total_expenses > 0
                                    ? ($row["total"] / $total_expenses) * 100
                                    : 0;
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row["category"]) ?></strong></td>
                                    <td>KSh <?= number_format($row["total"], 2) ?></td>
                                    <td>
                                        <div class="report-bar">
                                            <div class="report-bar-fill"
                                                 style="width: <?= min(100, $percentage) ?>%">
                                            </div>
                                        </div>
                                        <small><?= number_format($percentage, 1) ?>%</small>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="empty-state">
                                    No expense data available yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="content-panel report-panel">
            <div class="panel-heading">
                <div>
                    <h2>Monthly Financial Summary</h2>
                    <p>Compare your monthly income and expenses</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Income</th>
                            <th>Expenses</th>
                            <th>Net Balance</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($monthly->num_rows > 0): ?>
                            <?php while ($row = $monthly->fetch_assoc()): ?>
                                <?php
                                $monthly_balance = $row["income_total"] - $row["expense_total"];
                                $chart_months[] = [
    "month" => $row["month"],
    "expenses" => (float)$row["expense_total"]
];
                                ?>
                                <tr>
                                    <td><strong><?= date("F Y", strtotime($row["month"] . "-01")) ?></strong></td>
                                    <td class="income-amount">
                                        KSh <?= number_format($row["income_total"], 2) ?>
                                    </td>
                                    <td class="expense-amount">
                                        KSh <?= number_format($row["expense_total"], 2) ?>
                                    </td>
                                    <td class="<?= $monthly_balance >= 0 ? 'income-amount' : 'expense-amount' ?>">
                                        KSh <?= number_format($monthly_balance, 2) ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="empty-state">
                                    No monthly financial data available yet.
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

</body>
</html>