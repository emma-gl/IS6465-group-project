<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireRole('Admin', 'Restaurant');

$isAdmin = hasRole('Admin');
$restaurantId = parseId($_GET['restaurant'] ?? null);
$restaurant = $restaurantId === null ? null : getRestaurant($restaurantId);

if ($restaurant !== null && !canManageRestaurant($restaurantId)) {
    denyAccess();
}
if ($restaurant === null && !$isAdmin) {
    header('Location: owner-account-info.php');
    exit;
}

$restaurantChoices = $isAdmin ? getRestaurants('rating', 'desc') : [];
usort($restaurantChoices, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
$foodItems = $restaurant === null ? [] : getFoodItemRatings($restaurantId);

$messages = ['added' => 'Food item added.', 'updated' => 'Food item updated.', 'deleted' => 'Food item deleted.'];
$message = $messages[$_GET['done'] ?? ''] ?? null;

$adminTab = 'food';
$activeTab = 'menu';
$pageTitle = 'Add, update or remove items on the menu.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food items<?= $restaurant ? ' · ' . e($restaurant['name']) : '' ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <?php if ($isAdmin): ?>
            <h1>Manage food items</h1>
            <p class="intro">Choose a restaurant to view, add, update or delete its menu items.</p>
            <?php require 'includes/admin-nav.php'; ?>

            <form class="sort-form list-toolbar" method="get" action="">
                <label for="restaurant">Restaurant</label>
                <select id="restaurant" name="restaurant" onchange="this.form.submit()">
                    <option value="">Select a restaurant</option>
                    <?php foreach ($restaurantChoices as $choice): ?>
                        <option value="<?= (int) $choice['id'] ?>"<?= (int) $choice['id'] === $restaurantId ? ' selected' : '' ?>><?= e($choice['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="secondary-button" type="submit">Show</button></noscript>
            </form>
        <?php else: ?>
            <?php require 'includes/owner-page-header.php'; ?>
        <?php endif; ?>

        <?php if ($message !== null): ?>
            <p class="form-success" role="status"><?= $message ?></p>
        <?php endif; ?>

        <?php if ($restaurant !== null): ?>
            <section class="account-section">
                <div class="section-heading">
                    <h2><?= e($restaurant['name']) ?> · <?= count($foodItems) ?> item<?= count($foodItems) === 1 ? '' : 's' ?></h2>
                    <a class="details-button" href="food-item-edit.php?restaurant=<?= $restaurantId ?>">Add food item</a>
                </div>

                <?php if (count($foodItems) === 0): ?>
                    <p class="intro">No menu items yet.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Item</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Rating</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($foodItems as $item): ?>
                                    <tr>
                                        <td>
                                            <?= e($item['name']) ?>
                                            <?php if ($item['description'] !== null && $item['description'] !== ''): ?>
                                                <span class="cell-note"><?= e($item['description']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($item['category']) ?></td>
                                        <td>$<?= number_format((float) $item['price'], 2) ?></td>
                                        <td class="rating">
                                            <?= $item['avg_rating'] === null ? '<span class="cell-note">No ratings</span>' : formatRating($item['avg_rating']) ?>
                                            <span class="cell-note"><?= (int) $item['review_count'] ?> review<?= (int) $item['review_count'] === 1 ? '' : 's' ?></span>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a class="secondary-button button-small" href="food-item-edit.php?id=<?= (int) $item['id'] ?>">Edit</a>
                                                <a class="danger-button button-small" href="food-item-delete.php?id=<?= (int) $item['id'] ?>">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
