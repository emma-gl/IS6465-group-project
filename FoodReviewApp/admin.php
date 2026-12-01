<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/users.php';
require_once 'includes/reports.php';

requireRole('Admin');

$userCounts = countUsersByRole();
$fees = summarizeFees(getFeePayments());
$cards = [
    ['Restaurants', (int) db()->query('SELECT COUNT(*) FROM restaurants')->fetchColumn(), 'admin-restaurants.php', 'Manage restaurants'],
    ['Users', array_sum($userCounts), 'admin-users.php', 'Manage users'],
    ['Members', $userCounts['Member'], 'admin-users.php?role=Member', 'Manage members'],
    ['Food items', (int) db()->query('SELECT COUNT(*) FROM food_item')->fetchColumn(), 'food-items.php', 'Manage food items'],
    ['Reviews', (int) db()->query('SELECT COUNT(*) FROM review')->fetchColumn(), 'admin-reviews.php', 'Manage reviews'],
    ['Fees collected', formatMoney($fees['total']), 'admin-fees-report.php', 'View fees report'],
];
$adminTab = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1>Admin dashboard</h1>
        <p class="intro">Manage everything on FoodReview.</p>
        <?php require 'includes/admin-nav.php'; ?>

        <div class="stat-grid">
            <?php foreach ($cards as [$label, $value, $url, $action]): ?>
                <a class="stat-card" href="<?= $url ?>">
                    <span class="stat-label"><?= $label ?></span>
                    <span class="stat-value"><?= is_int($value) ? number_format($value) : $value ?></span>
                    <span class="stat-action"><?= $action ?> →</span>
                </a>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
