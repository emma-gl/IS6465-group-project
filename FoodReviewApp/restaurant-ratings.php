<?php
require_once 'includes/owner-page-setup.php';

$foodItems = getFoodItemRatings($restaurantId);
$totalReviews = array_sum(array_column($foodItems, 'review_count'));
$pageTitle = 'How diners rate each item on your menu.';
$activeTab = 'ratings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food ratings · <?= e($restaurant['name']) ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <?php require 'includes/owner-page-header.php'; ?>

        <section class="account-section" aria-labelledby="ratings-heading">
            <h2 id="ratings-heading">
                <?= count($foodItems) ?> menu item<?= count($foodItems) === 1 ? '' : 's' ?> ·
                <?= number_format($totalReviews) ?> review<?= $totalReviews === 1 ? '' : 's' ?>
            </h2>

            <?php if (count($foodItems) === 0): ?>
                <p class="intro">This restaurant has no menu items yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Food item</th>
                                <th scope="col">Price</th>
                                <th scope="col">Avg rating</th>
                                <th scope="col">Reviews</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($foodItems as $item): ?>
                                <tr>
                                    <td>
                                        <?= e($item['name']) ?>
                                        <span class="cell-note"><?= e($item['category']) ?></span>
                                    </td>
                                    <td>$<?= number_format((float) $item['price'], 2) ?></td>
                                    <?php if ($item['avg_rating'] === null): ?>
                                        <td class="cell-note">No ratings yet</td>
                                    <?php else: ?>
                                        <td class="rating" aria-label="Average rating: <?= formatRating($item['avg_rating']) ?>">
                                            <?= ratingStars($item['avg_rating']) ?> <?= formatRating($item['avg_rating']) ?>
                                        </td>
                                    <?php endif; ?>
                                    <td><?= number_format((int) $item['review_count']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="center-action">
                <a class="secondary-button" href="restaurant-reviews.php?restaurant=<?= $restaurantId ?>">Read all reviews</a>
            </div>
        </section>
    </main>
</body>
</html>
