<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/reviews.php';

$restaurantId = parseId($_GET['restaurant'] ?? null);
$restaurant = $restaurantId === null ? null : getRestaurant($restaurantId);

if ($restaurant === null) {
    http_response_code(404);
    $restaurantReviews = [];
    $foodItems = [];
} else {
    $foodItems = getFoodItems($restaurantId);
}

// Members (and admins) can post a review.
$canWriteReview = hasRole('Member', 'Admin');
$reviewForm = ['food_item_id' => null, 'rating' => 0, 'comment' => ''];
$reviewErrors = [];

if ($restaurant !== null && $canWriteReview && $_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $reviewErrors] = validateReviewInput($_POST, $restaurantId);
    if ($reviewErrors === []) {
        createReview(currentUser()['id'], $data);
        header('Location: restaurant-reviews.php?restaurant=' . $restaurantId . '&posted=1');
        exit;
    }
    $reviewForm = ['food_item_id' => $data['food_item_id'], 'rating' => $data['rating'] ?: 0, 'comment' => $data['comment']];
}

if ($restaurant !== null) {
    $restaurantReviews = getReviewsForRestaurant($restaurantId);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $restaurant === null ? 'Restaurant not found' : htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') . ' Reviews' ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <?php if ($restaurant === null): ?>
            <section class="restaurant-details">
                <h1>Restaurant not found</h1>
                <p class="intro">Choose a restaurant from the list to see its reviews.</p>
                <a class="details-button" href="restaurant-list.php">Back to restaurants</a>
            </section>
        <?php else: ?>
            <article class="restaurant-details">
                <a class="back-link" href="restaurant-details.php?restaurant=<?= $restaurantId ?>">← Back to restaurant details</a>

                <div class="restaurant-layout">
                    <div class="restaurant-image" role="img" aria-label="<?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?> logo placeholder">
                        <span><?= restaurantInitials($restaurant['name']) ?></span>
                        <small>Photo coming soon</small>
                    </div>

                    <div class="restaurant-info">
                        <h1><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></h1>
                        <div class="restaurant-stats">
                            <span class="rating" aria-label="Average rating: <?= formatRating($restaurant['rating']) ?>">
                                <?= ratingStars($restaurant['rating']) ?> <?= formatRating($restaurant['rating']) ?>
                            </span>
                            <span class="followers"><?= count($restaurantReviews) ?> review<?= count($restaurantReviews) === 1 ? '' : 's' ?></span>
                        </div>

                        <h2 class="section-label">Customer reviews</h2>
                        <?php if (count($restaurantReviews) === 0): ?>
                            <p class="intro">No reviews yet. Be the first to add one!</p>
                        <?php else: ?>
                            <div class="review-list">
                                <?php foreach ($restaurantReviews as $review): ?>
                                    <article class="review-item">
                                        <div class="review-heading">
                                            <h3><?= htmlspecialchars($review['food_item'], ENT_QUOTES, 'UTF-8') ?></h3>
                                            <span class="rating" aria-label="Rated <?= (int) $review['rating'] ?> out of 5">
                                                <?= ratingStars($review['rating']) ?> <?= (int) $review['rating'] ?> / 5
                                            </span>
                                        </div>
                                        <p class="review-date">
                                            By <?= htmlspecialchars($review['user'], ENT_QUOTES, 'UTF-8') ?> · <?= formatReviewDate($review['created_at']) ?>
                                        </p>
                                        <p class="review-text"><?= htmlspecialchars($review['comment'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!isLoggedIn()): ?>
                    <p class="intro"><a href="login.php">Log in</a>.</p>
                <?php elseif ($canWriteReview): ?>
                <form class="crud-form write-review" method="post" action="#write-review">
                    <h2 id="write-review">Write a review</h2>

                    <?php if (isset($_GET['posted'])): ?>
                        <p class="form-success" role="status">Thanks! Your review was posted.</p>
                    <?php endif; ?>
                    <?php if ($reviewErrors !== []): ?>
                        <ul class="form-errors" role="alert">
                            <?php foreach ($reviewErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <label for="food-item">Food item</label>
                    <select id="food-item" name="food_item_id" required>
                        <option value="">Select a food item</option>
                        <?php foreach ($foodItems as $foodItem): ?>
                            <option value="<?= (int) $foodItem['id'] ?>"<?= (int) $foodItem['id'] === $reviewForm['food_item_id'] ? ' selected' : '' ?>><?= htmlspecialchars($foodItem['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>

                    <?php $selectedRating = $reviewForm['rating']; require 'includes/star-input.php'; ?>

                    <label for="comment">Your review</label>
                    <textarea id="comment" name="comment" rows="5" maxlength="2000"><?= e($reviewForm['comment']) ?></textarea>

                    <button class="follow-button" type="submit">Submit review</button>
                </form>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </main>
</body>
</html>
