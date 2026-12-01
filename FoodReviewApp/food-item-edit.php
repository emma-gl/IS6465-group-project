<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireRole('Admin', 'Restaurant');

$foodItemId = parseId($_GET['id'] ?? null);
$foodItem = $foodItemId === null ? null : getFoodItem($foodItemId);
$isNew = $foodItemId === null;

$restaurantId = $isNew ? parseId($_GET['restaurant'] ?? null) : ($foodItem === null ? null : (int) $foodItem['restaurant_id']);
$restaurant = $restaurantId === null ? null : getRestaurant($restaurantId);

if ($restaurant === null || (!$isNew && $foodItem === null)) {
    http_response_code(404);
} elseif (!canManageRestaurant($restaurantId)) {
    denyAccess();
}

$categoryOptions = getFoodCategoryOptions();
$form = $foodItem ?? ['name' => '', 'description' => '', 'category' => '', 'price' => ''];
$errors = [];

if ($restaurant !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $errors] = validateFoodItemInput($_POST);
    $form = array_merge($form, $data);
    if ($errors === []) {
        $isNew ? createFoodItem($restaurantId, $data) : updateFoodItem($foodItemId, $data);
        header('Location: food-items.php?restaurant=' . $restaurantId . '&done=' . ($isNew ? 'added' : 'updated'));
        exit;
    }
}

$backUrl = 'food-items.php?restaurant=' . $restaurantId;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isNew ? 'Add food item' : 'Edit food item' ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <section class="restaurant-details">
            <?php if ($restaurant === null || (!$isNew && $foodItem === null)): ?>
                <h1>Food item not found</h1>
                <a class="details-button" href="food-items.php">Back to food items</a>
            <?php else: ?>
                <a class="back-link" href="<?= $backUrl ?>">← Back to <?= e($restaurant['name']) ?> menu</a>
                <h1><?= $isNew ? 'Add a food item' : 'Edit ' . e($foodItem['name']) ?></h1>
                <p class="intro"><?= e($restaurant['name']) ?></p>

                <?php if ($errors !== []): ?>
                    <ul class="form-errors" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form class="crud-form" method="post" action="">
                    <label for="name">Item name</label>
                    <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" maxlength="255" required>

                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categoryOptions as $category): ?>
                            <option value="<?= e($category) ?>"<?= $category === $form['category'] ? ' selected' : '' ?>><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="price">Price ($)</label>
                    <input type="text" id="price" name="price" inputmode="decimal" value="<?= $form['price'] === '' ? '' : e(number_format((float) $form['price'], 2, '.', '')) ?>" placeholder="12.50" required>

                    <label for="description">Description (optional)</label>
                    <textarea id="description" name="description" rows="3" maxlength="1000"><?= e($form['description']) ?></textarea>

                    <div class="page-actions">
                        <button class="follow-button" type="submit"><?= $isNew ? 'Add food item' : 'Save changes' ?></button>
                        <a class="secondary-button" href="<?= $backUrl ?>">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
