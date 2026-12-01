<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireRole('Restaurant', 'Admin');

$isAdmin = hasRole('Admin');
$owners = $isAdmin ? getRestaurantOwners() : [];
$cuisineOptions = getCuisineOptions();

$form = ['name' => '', 'cuisine' => '', 'price_range' => '', 'address' => '', 'city' => '', 'phone' => '', 'owner' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $errors] = validateRestaurantInput($_POST);
    $form = array_merge($form, $data);

    // Owners always add restaurants for themselves; an admin picks the owner.
    $ownerId = currentUser()['id'];
    if ($isAdmin) {
        $form['owner'] = is_string($_POST['owner'] ?? null) ? $_POST['owner'] : '';
        $ownerId = parseId($form['owner']);
        if (!in_array($ownerId, array_map('intval', array_column($owners, 'id')), true)) {
            $errors[] = 'Please choose the restaurant owner.';
        }
    }

    if ($errors === []) {
        $restaurantId = createRestaurant($data, $ownerId);
        header('Location: restaurant-details.php?restaurant=' . $restaurantId . '&added=1');
        exit;
    }
}

$cancelUrl = hasRole('Restaurant') ? 'owner-account-info.php' : 'admin-restaurants.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add a Restaurant | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <section class="restaurant-details">
            <a class="back-link" href="<?= $cancelUrl ?>">← Back</a>
            <h1>Add a restaurant</h1>
            <p class="intro">Share a new restaurant so diners can start reviewing it.</p>

            <?php if ($errors !== []): ?>
                <ul class="form-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="crud-form" method="post" action="">
                <?php if ($isAdmin): ?>
                    <label for="owner">Owner</label>
                    <select id="owner" name="owner" required>
                        <option value="">Select an owner</option>
                        <?php foreach ($owners as $owner): ?>
                            <option value="<?= (int) $owner['id'] ?>"<?= (string) $owner['id'] === $form['owner'] ? ' selected' : '' ?>>
                                <?= e($owner['first_name'] . ' ' . $owner['last_name'] . ' (' . $owner['username'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <?php require 'includes/restaurant-form-fields.php'; ?>

                <div class="page-actions">
                    <button class="follow-button" type="submit">Add restaurant</button>
                    <a class="secondary-button" href="<?= $cancelUrl ?>">Cancel</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
