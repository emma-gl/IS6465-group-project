<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireLogin();

$restaurantId = parseId($_GET['restaurant'] ?? null);
$restaurant = $restaurantId === null ? null : getRestaurant($restaurantId);

if ($restaurant === null) {
    http_response_code(404);
} elseif (!canManageRestaurant($restaurantId)) {
    denyAccess();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    deleteRestaurant($restaurantId);
    $returnPage = hasRole('Restaurant') ? 'owner-account-info.php' : 'admin-restaurants.php';
    header('Location: ' . $returnPage . '?deleted=' . urlencode($restaurant['name']));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Restaurant | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <section class="restaurant-details">
            <?php if ($restaurant === null): ?>
                <h1>Restaurant not found</h1>
                <p class="intro">Choose a restaurant from the list first.</p>
                <a class="details-button" href="restaurant-list.php">Back to restaurants</a>
            <?php else: ?>
                <?php $detailsUrl = 'restaurant-details.php?restaurant=' . $restaurantId; ?>
                <h1>Delete Restaurant</h1>
                <p class="intro">
                    Are you sure you want to delete <strong><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></strong>?
                    Its menu items, reviews and followers will be removed too, and any premium membership ends. Past payments stay in the fees report. This can't be undone.
                </p>
                <form class="page-actions" method="post" action="">
                    <button class="danger-button" type="submit">Delete</button>
                    <a class="secondary-button" href="<?= htmlspecialchars($detailsUrl, ENT_QUOTES, 'UTF-8') ?>">Cancel</a>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
