<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireRole('Restaurant');

$managedRestaurants = getRestaurantsByIds(getOwnedRestaurantIds());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Info | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1>Account Info</h1>
        <?php if (is_string($_GET['deleted'] ?? null)): ?>
            <p class="form-success" role="status"><?= e($_GET['deleted']) ?> was deleted.</p>
        <?php endif; ?>
        <p class="intro">
            The restaurants you manage. Check followers and food ratings, update details, or go premium to appear at the top of the restaurant list.
        </p>

        <section class="account-section" aria-labelledby="restaurants-heading">
            <h2 id="restaurants-heading">Your Restaurants</h2>
            <?php if (count($managedRestaurants) === 0): ?>
                <p class="intro">You don't have any restaurants yet. Add one to get started.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Restaurant</th>
                                <th scope="col">Avg Rating</th>
                                <th scope="col">Followers</th>
                                <th scope="col">Premium</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($managedRestaurants as $restaurant): ?>
                                <?php
                                $restaurantId = (int) $restaurant['id'];
                                $premiumUntil = getPremiumUntil($restaurantId);
                                ?>
                                <tr>
                                    <td>
                                        <?= e($restaurant['name']) ?>
                                        <span class="cell-note"><?= e($restaurant['cuisine']) ?> · <?= e($restaurant['price_range']) ?></span>
                                        <span class="cell-note"><?= e($restaurant['address'] . ', ' . $restaurant['city']) ?> · <?= e($restaurant['phone']) ?></span>
                                    </td>
                                    <td class="rating" aria-label="Rating: <?= formatRating($restaurant['rating']) ?>"><?= ratingStars($restaurant['rating']) ?> <?= formatRating($restaurant['rating']) ?></td>
                                    <td>
                                        <a href="restaurant-followers.php?restaurant=<?= $restaurantId ?>"><?= number_format($restaurant['followers']) ?></a>
                                    </td>
                                    <td>
                                        <?php if ($premiumUntil !== null): ?>
                                            <?= premiumBadge() ?>
                                            <span class="cell-note">Until <?= formatDate($premiumUntil) ?></span>
                                        <?php else: ?>
                                            <a href="restaurant-premium.php?restaurant=<?= $restaurantId ?>">Go premium</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="table-actions table-actions-wrap">
                                            <a class="secondary-button button-small" href="restaurant-details.php?restaurant=<?= $restaurantId ?>">Info</a>
                                            <a class="secondary-button button-small" href="restaurant-edit.php?restaurant=<?= $restaurantId ?>">Edit</a>
                                            <a class="secondary-button button-small" href="restaurant-followers.php?restaurant=<?= $restaurantId ?>">Followers</a>
                                            <a class="secondary-button button-small" href="food-items.php?restaurant=<?= $restaurantId ?>">Menu</a>
                                            <a class="secondary-button button-small" href="restaurant-ratings.php?restaurant=<?= $restaurantId ?>">Ratings</a>
                                            <a class="secondary-button button-small" href="restaurant-premium.php?restaurant=<?= $restaurantId ?>">Premium</a>
                                            <a class="danger-button button-small" href="restaurant-delete.php?restaurant=<?= $restaurantId ?>">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <div class="center-action">
            <a class="details-button" href="restaurant-add.php">Add new restaurant</a>
        </div>
    </main>
</body>
</html>
