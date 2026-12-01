<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireRole('Admin', 'Restaurant');

$foodItemId = parseId($_GET['id'] ?? null);
$foodItem = $foodItemId === null ? null : getFoodItem($foodItemId);

if ($foodItem === null) {
    http_response_code(404);
} elseif (!canManageRestaurant((int) $foodItem['restaurant_id'])) {
    denyAccess();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    deleteFoodItem($foodItemId);
    header('Location: food-items.php?restaurant=' . (int) $foodItem['restaurant_id'] . '&done=deleted');
    exit;
}

if ($foodItem !== null) {
    $reviewCount = db()->prepare('SELECT COUNT(*) FROM review WHERE food_item_id = ?');
    $reviewCount->execute([$foodItemId]);
    $reviewCount = (int) $reviewCount->fetchColumn();
    $backUrl = 'food-items.php?restaurant=' . (int) $foodItem['restaurant_id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete food item | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <section class="restaurant-details">
            <?php if ($foodItem === null): ?>
                <h1>Food item not found</h1>
                <a class="details-button" href="food-items.php">Back to food items</a>
            <?php else: ?>
                <h1>Delete food item</h1>
                <p class="intro">
                    Are you sure you want to delete <strong><?= e($foodItem['name']) ?></strong>?
                    Its <?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?> will be removed too. This can't be undone.
                </p>
                <form class="page-actions" method="post" action="">
                    <button class="danger-button" type="submit">Delete</button>
                    <a class="secondary-button" href="<?= $backUrl ?>">Cancel</a>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
