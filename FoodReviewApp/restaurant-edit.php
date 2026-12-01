<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireLogin();

$restaurantId = parseId($_GET['restaurant'] ?? null);
$restaurant = $restaurantId === null ? null : getRestaurant($restaurantId);
$errors = [];

if ($restaurant === null) {
    http_response_code(404);
} elseif (!canManageRestaurant($restaurantId)) {
    denyAccess();
} else {
    $cuisineOptions = getCuisineOptions();
    $form = [
        'name' => $restaurant['name'],
        'cuisine' => $restaurant['cuisine'],
        'price_range' => $restaurant['price_range'],
        'address' => $restaurant['address'],
        'city' => $restaurant['city'],
        'phone' => $restaurant['phone'],
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$form, $errors] = validateRestaurantInput($_POST);
        if ($errors === []) {
            updateRestaurant($restaurantId, $form);
            header('Location: restaurant-details.php?restaurant=' . $restaurantId . '&updated=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Restaurant | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <section class="restaurant-details">
            <?php if ($restaurant === null): ?>
                <h1>Restaurant not found</h1>
                <p class="intro">Choose a restaurant from the list to edit its information.</p>
                <a class="details-button" href="restaurant-list.php">Back to restaurants</a>
            <?php else: ?>
                <?php $detailsUrl = 'restaurant-details.php?restaurant=' . $restaurantId; ?>
                <a class="back-link" href="<?= $detailsUrl ?>">← Back to restaurant</a>
                <h1>Edit <?= e($restaurant['name']) ?></h1>
                <p class="intro">Update or correct this restaurant's information.</p>

                <?php if ($errors !== []): ?>
                    <ul class="form-errors" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form class="crud-form" method="post" action="">
                    <?php require 'includes/restaurant-form-fields.php'; ?>

                    <div class="page-actions">
                        <button class="follow-button" type="submit">Save changes</button>
                        <a class="secondary-button" href="<?= $detailsUrl ?>">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
