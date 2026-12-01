<?php
// Delete a review: its author or an admin.
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/reviews.php';

requireLogin();

$reviewId = parseId($_GET['id'] ?? null);
$review = $reviewId === null ? null : getReview($reviewId);
$returnUrl = hasRole('Admin') ? 'admin-reviews.php' : 'account-info.php';

if ($review === null) {
    http_response_code(404);
} elseif (!canEditReview($review)) {
    denyAccess();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    deleteReview($reviewId);
    header('Location: ' . $returnUrl . '?done=deleted');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete review | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <section class="restaurant-details">
            <?php if ($review === null): ?>
                <h1>Review not found</h1>
                <a class="details-button" href="<?= $returnUrl ?>">Back</a>
            <?php else: ?>
                <h1>Delete review</h1>
                <p class="intro">
                    Delete <?= e($review['user']) ?>'s <?= (int) $review['rating'] ?>-star review of
                    <strong><?= e($review['food_item']) ?></strong> at <?= e($review['restaurant_name']) ?>?
                    This can't be undone.
                </p>
                <?php if ($review['comment'] !== null && $review['comment'] !== ''): ?>
                    <blockquote class="review-quote"><?= e($review['comment']) ?></blockquote>
                <?php endif; ?>
                <form class="page-actions" method="post" action="">
                    <button class="danger-button" type="submit">Delete</button>
                    <a class="secondary-button" href="<?= $returnUrl ?>">Cancel</a>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
