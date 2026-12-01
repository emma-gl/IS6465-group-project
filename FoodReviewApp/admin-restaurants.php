<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireRole('Admin');

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$restaurants = getAllRestaurantsWithOwners($search);
$adminTab = 'restaurants';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage restaurants | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1>Manage restaurants</h1>
        <p class="intro">View, add, update or delete any restaurant.</p>
        <?php require 'includes/admin-nav.php'; ?>

        <?php if (is_string($_GET['deleted'] ?? null)): ?>
            <p class="form-success" role="status"><?= e($_GET['deleted']) ?> was deleted.</p>
        <?php endif; ?>

        <div class="list-toolbar">
            <form class="sort-form" method="get" action="">
                <label for="q">Search</label>
                <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Name, cuisine or city">
                <button class="secondary-button" type="submit">Search</button>
                <?php if ($search !== ''): ?><a href="admin-restaurants.php">Clear</a><?php endif; ?>
            </form>
            <a class="details-button" href="restaurant-add.php">Add restaurant</a>
        </div>

        <section class="account-section">
            <h2><?= count($restaurants) ?> restaurant<?= count($restaurants) === 1 ? '' : 's' ?></h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Restaurant</th>
                            <th scope="col">Owner</th>
                            <th scope="col">Rating</th>
                            <th scope="col">Followers</th>
                            <th scope="col">Menu</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($restaurants as $restaurant): ?>
                            <?php $id = (int) $restaurant['id']; ?>
                            <tr>
                                <td>
                                    <?= e($restaurant['name']) ?>
                                    <?php if ($restaurant['is_premium']): ?><?= premiumBadge() ?><?php endif; ?>
                                    <span class="cell-note"><?= e($restaurant['cuisine'] . ' · ' . $restaurant['price_range'] . ' · ' . $restaurant['city']) ?></span>
                                </td>
                                <td>
                                    <?php if ($restaurant['owner_username'] === null): ?>
                                        <span class="cell-note">No owner</span>
                                    <?php else: ?>
                                        <?= e($restaurant['owner_first_name'] . ' ' . $restaurant['owner_last_name']) ?>
                                        <span class="cell-note"><?= e($restaurant['owner_username']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="rating"><?= formatRating($restaurant['rating']) ?></td>
                                <td><?= number_format($restaurant['followers']) ?></td>
                                <td><a href="food-items.php?restaurant=<?= $id ?>"><?= (int) $restaurant['food_item_count'] ?> items</a></td>
                                <td>
                                    <div class="table-actions table-actions-wrap">
                                        <a class="secondary-button button-small" href="restaurant-details.php?restaurant=<?= $id ?>">View</a>
                                        <a class="secondary-button button-small" href="restaurant-edit.php?restaurant=<?= $id ?>">Edit</a>
                                        <a class="secondary-button button-small" href="food-items.php?restaurant=<?= $id ?>">Menu</a>
                                        <a class="danger-button button-small" href="restaurant-delete.php?restaurant=<?= $id ?>">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
