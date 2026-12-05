<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$full_name = $_SESSION["full_name"] ?? "Student";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About FinTrack</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-body about-page">

<div class="main-content" style="margin-left:0; padding:40px;">
    <div class="content-panel">
        <h1>About FinTrack</h1>
        <p>Your smarter way to manage money.</p>

        <hr>

        <h2>Who We Are</h2>
        <p>
            FinTrack is a personal expense tracking system designed
            to help university students manage their finances,
            monitor spending and develop better financial habits.
        </p>

        <h2>Problem Statement</h2>
        <p>
            Many students struggle to keep track of their daily
            expenses and income. Without proper financial records,
            it becomes difficult to control spending and plan budgets.
        </p>

        <h2>Our Objectives</h2>
        <ul>
            <li>Help students record their income and expenses.</li>
            <li>Provide clear financial reports.</li>
            <li>Help users create and monitor budgets.</li>
            <li>Encourage responsible spending habits.</li>
        </ul>

        <h2>Key Features</h2>
        <ul>
            <li>Secure user registration and login.</li>
            <li>Income and expense management.</li>
            <li>Monthly budget tracking.</li>
            <li>Financial reports and charts.</li>
            <li>Transaction editing and deletion.</li>
        </ul>

        <h2>Our Mission</h2>
        <p>
            To make personal financial management simple,
            accessible and effective for every student.
        </p>

        <p><strong>FinTrack — Track Smart. Spend Wisely.</strong></p>

        <a href="dashboard.php">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>
/* FINTRACK ABOUT PAGE */

.about-container {
    max-width: 1050px;
    margin: 30px auto;
}

.about-hero {
    background: linear-gradient(135deg, #172B55, #3157D5);
    color: #FFFFFF;
    padding: 45px;
    border-radius: 18px;
    margin-bottom: 25px;
}

.about-hero h1 {
    color: #FFFFFF;
    font-size: 32px;
    margin-bottom: 12px;
}

.about-hero p {
    color: #E0E9FF;
    font-size: 16px;
}

.about-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.about-card {
    background: #FFFFFF;
    padding: 25px;
    border-radius: 15px;
    border: 1px solid #E5EAF2;
    box-shadow: 0 5px 18px rgba(0,0,0,0.04);
}

.about-card h2 {
    color: #243B75;
    margin-bottom: 12px;
    font-size: 19px;
}

.about-card p,
.about-card li {
    color: #64748B;
    line-height: 1.8;
}

.about-card ul {
    padding-left: 20px;
}

.about-mission {
    background: #EEF3FF;
    padding: 28px;
    border-radius: 15px;
    text-align: center;
}

.about-mission h2 {
    color: #2444B5;
}

@media (max-width: 650px) {
    .about-grid {
        grid-template-columns: 1fr;
    }

    .about-hero {
        padding: 28px;
    }
}