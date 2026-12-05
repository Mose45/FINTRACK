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
    $category = trim($_POST["category"]);
    $description = trim($_POST["description"]);
    $expense_date = $_POST["expense_date"];

    if ($title === "" || $category === "" || !is_numeric($amount) || $amount <= 0) {
        $error = "Please enter valid expense details.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO expenses
            (user_id, title, amount, category, description, expense_date)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isdsss",
            $user_id,
            $title,
            $amount,
            $category,
            $description,
            $expense_date
        );

        if ($stmt->execute()) {
            header("Location: expenses.php?success=1");
            exit;
        } else {
            $error = "Unable to save expense. Please try again.";
        }
    }
}

if (isset($_GET["success"])) {
    $success = "Expense recorded successfully!";
}

if (isset($_GET["deleted"])) {
    $success = "Expense deleted successfully!";
}

$stmt = $conn->prepare(
    "SELECT * FROM expenses
     WHERE user_id = ?
     ORDER BY expense_date DESC, id DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$expenses = $stmt->get_result();

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM expenses WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_expenses = $stmt->get_result()->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses | FinTrack</title>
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
                <h1>Expenses</h1>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <h2>Manage your expenses</h2>
                <p>Keep track of where your money goes.</p>
            </div>
        </section>

        <section class="expense-summary">
            <p>Total recorded expenses</p>
            <h2>KSh <?= number_format($total_expenses, 2) ?></h2>
        </section>

        <section class="content-panel expense-form-panel">
            <div class="panel-heading">
                <div>
                    <h2>Add New Expense</h2>
                    <p>Enter the details of your spending</p>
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

            <form method="POST" class="expense-form">

                <div class="form-group">
                    <label>Expense name</label>
                    <input type="text" name="title"
                           placeholder="e.g. Lunch, Transport, Rent" required>
                </div>

                <div class="form-group">
                    <label>Amount (KSh)</label>
                    <input type="number" name="amount"
                           placeholder="e.g. 500" min="0.01"
                           step="0.01" required>
                </div>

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
                    <label>Date</label>
                    <input type="date" name="expense_date"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea name="description"
                              placeholder="What was this expense for?"></textarea>
                </div>

                <button type="submit" class="primary-btn">
                    Record Expense
                </button>

            </form>
        </section>

        <section class="content-panel">
            <div class="panel-heading">
                <div>
                    <h2>Expense History</h2>
                    <p>Your recorded spending activities</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>Expense</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($expenses->num_rows > 0): ?>
                            <?php while ($row = $expenses->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($row["title"]) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($row["category"]) ?></td>
                                    <td><?= htmlspecialchars($row["expense_date"]) ?></td>
                                    <td class="expense-amount">
                                        - KSh <?= number_format($row["amount"], 2) ?>
                                    </td>
                                    <td class="action-cell">
    <a class="edit-link" href="edit_expense.php?id=<?= (int)$row["id"] ?>">Edit</a>

    <a class="delete-link" href="delete_expense.php?id=<?= (int)$row["id"] ?>"
       onclick="return confirm('Are you sure you want to delete this expense?')">Delete</a>
</td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    No expenses recorded yet.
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