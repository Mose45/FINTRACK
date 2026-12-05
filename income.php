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
    $title = trim($_POST["title"]);
    $amount = $_POST["amount"];
    $source = trim($_POST["source"]);
    $income_date = $_POST["income_date"];

    if ($title === "" || $source === "" || !is_numeric($amount) || $amount <= 0) {
        $error = "Please enter valid income details.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO income
            (user_id, title, amount, source, income_date)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isdss",
            $user_id,
            $title,
            $amount,
            $source,
            $income_date
        );

        if ($stmt->execute()) {
            header("Location: income.php?success=1");
            exit;
        } else {
            $error = "Unable to save income. Please try again.";
        }
    }
}

if (isset($_GET["success"])) {
    $success = "Income recorded successfully!";
}
if (isset($_GET["updated"])) {
    $success = "Income updated successfully!";
}

if (isset($_GET["deleted"])) {
    $success = "Income deleted successfully!";
}

$stmt = $conn->prepare(
    "SELECT * FROM income
     WHERE user_id = ?
     ORDER BY income_date DESC, id DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$incomes = $stmt->get_result();

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM income WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_income = $stmt->get_result()->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Income | FinTrack</title>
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
            <a href="income.php" class="nav-link active"><span>↙</span> Income</a>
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
                <h1>Income</h1>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h2>Manage your income</h2>
                <p>Keep track of all the money you receive.</p>
            </div>
        </section>

        <section class="income-summary">
            <p>Total recorded income</p>
            <h2>KSh <?= number_format($total_income, 2) ?></h2>
        </section>

        <section class="content-panel">
            <div class="panel-heading">
                <div>
                    <h2>Add New Income</h2>
                    <p>Record money received</p>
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

            <form method="POST" class="income-form">

                <div class="form-group">
                    <label>Income name</label>
                    <input type="text" name="title"
                           placeholder="e.g. Monthly Allowance" required>
                </div>

                <div class="form-group">
                    <label>Amount (KSh)</label>
                    <input type="number" name="amount"
                           placeholder="e.g. 5000"
                           min="0.01" step="0.01" required>
                </div>

                <div class="form-group">
                    <label>Income source</label>
                    <select name="source" required>
                        <option value="">Select source</option>
                        <option value="Allowance">Allowance</option>
                        <option value="HELB">HELB</option>
                        <option value="Part-time Job">Part-time Job</option>
                        <option value="Scholarship">Scholarship</option>
                        <option value="Business">Business</option>
                        <option value="Gift">Gift</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date received</label>
                    <input type="date" name="income_date"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <button type="submit" class="primary-btn">
                    Record Income
                </button>

            </form>
        </section>

        <section class="content-panel">
            <div class="panel-heading">
                <div>
                    <h2>Income History</h2>
                    <p>Your recorded income activities</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>Income</th>
                            <th>Source</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($incomes->num_rows > 0): ?>
                            <?php while ($row = $incomes->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($row["title"]) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($row["source"]) ?></td>
                                    <td><?= htmlspecialchars($row["income_date"]) ?></td>
                                    <td class="income-amount">
                                        + KSh <?= number_format($row["amount"], 2) ?>
                                    </td>
                                    <td class="action-cell">
    <a class="edit-link" href="edit_income.php?id=<?= (int)$row["id"] ?>">Edit</a>

    <a class="delete-link" href="delete_income.php?id=<?= (int)$row["id"] ?>"
       onclick="return confirm('Are you sure you want to delete this income?')">Delete</a>
</td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="empty-state">
                                    No income recorded yet.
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