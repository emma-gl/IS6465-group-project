<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/restaurants.php';

requireLogin();

$restaurantId = parseId($_GET['restaurant'] ?? null);
$restaurant = $restaurantId === null ? null : getRestaurant($restaurantId);

if ($restaurant === null) {
    http_response_code(404);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant not found | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require __DIR__ . '/header.php'; ?>
    <main>
        <section class="restaurant-details">
            <h1>Restaurant not found</h1>
            <p class="intro">Choose one of your restaurants from your account page.</p>
            <a class="details-button" href="account-info.php">Back to account</a>
        </section>
    </main>
</body>
</html>
    <?php
    exit;
}

if (!canManageRestaurant($restaurantId)) {
    denyAccess();
}
