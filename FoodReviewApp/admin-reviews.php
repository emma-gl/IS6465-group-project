<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/reviews.php';

requireRole('Admin');

$restaurantFilter = parseId($_GET['restaurant'] ?? null);
$ratingFilter = filter_var($_GET['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$ratingFilter = $ratingFilter === false ? null : $ratingFilter;
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$reviews = getAllReviews($restaurantFilter, $ratingFilter, $search);
$restaurantChoices = getRestaurants('rating', 'desc');
usort($restaurantChoices, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
$isFiltered = $restaurantFilter !== null || $ratingFilter !== null || $search !== '';

$messages = ['updated' => 'Review updated.', 'deleted' => 'Review deleted.'];
$message = $messages[$_GET['done'] ?? ''] ?? null;
$adminTab = 'reviews';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage reviews | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1>Manage reviews</h1>
        <p class="intro">
            Find and remove spam or abusive reviews, or correct any review.
            To add a review, open a restaurant's reviews page and use "Write a review".
        </p>
        <?php require 'includes/admin-nav.php'; ?>

        <?php if ($message !== null): ?>
            <p class="form-success" role="status"><?= $message ?></p>
        <?php endif; ?>

        <form class="sort-form filter-form" method="get" action="">
            <label for="q" class="visually-hidden">Search</label>
            <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Search text, dish or reviewer">

            <label for="restaurant" class="visually-hidden">Restaurant</label>
            <select id="restaurant" name="restaurant">
                <option value="">All restaurants</option>
                <?php foreach ($restaurantChoices as $choice): ?>
                    <option value="<?= (int) $choice['id'] ?>"<?= (int) $choice['id'] === $restaurantFilter ? ' selected' : '' ?>><?= e($choice['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="rating" class="visually-hidden">Rating</label>
            <select id="rating" name="rating">
                <option value="">Any rating</option>
                <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                    <option value="<?= $stars ?>"<?= $stars === $ratingFilter ? ' selected' : '' ?>><?= $stars ?> star<?= $stars === 1 ? '' : 's' ?></option>
                <?php endfor; ?>
            </select>

            <button class="secondary-button" type="submit">Filter</button>
            <?php if ($isFiltered): ?><a href="admin-reviews.php">Clear</a><?php endif; ?>
        </form>

        <section class="account-section">
            <h2><?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?></h2>
            <?php if (count($reviews) === 0): ?>
                <p class="intro">No reviews match.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Review</th>
                                <th scope="col">Rating</th>
                                <th scope="col">Reviewer</th>
                                <th scope="col">Date</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviews as $review): ?>
                                <tr>
                                    <td class="review-cell">
                                        <strong><?= e($review['food_item']) ?></strong> · <?= e($review['restaurant_name']) ?>
                                        <span class="cell-note"><?= $review['comment'] === null || $review['comment'] === '' ? '<em>No comment</em>' : e($review['comment']) ?></span>
                                    </td>
                                    <td class="rating" aria-label="Rated <?= (int) $review['rating'] ?> out of 5"><?= ratingStars($review['rating']) ?></td>
                                    <td><?= e($review['user']) ?></td>
                                    <td><?= formatReviewDate($review['created_at']) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a class="secondary-button button-small" href="review-edit.php?id=<?= (int) $review['id'] ?>">Edit</a>
                                            <a class="danger-button button-small" href="review-delete.php?id=<?= (int) $review['id'] ?>">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
