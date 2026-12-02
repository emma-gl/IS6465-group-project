<?php
require_once 'includes/restaurants.php';
require_once 'includes/reviews.php';
session_start();

$restaurantId = $_GET['restaurant'] ?? '';
$restaurant = is_string($restaurantId) ? ($restaurants[$restaurantId] ?? null) : null;
$errors = [];
$success = '';
$selectedFoodItem = '';
$selectedRating = 0;
$selectedComment = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $restaurantId = is_string($_POST['restaurant'] ?? null) ? $_POST['restaurant'] : '';
    $restaurant = $restaurants[$restaurantId] ?? null;
    $selectedFoodItem = is_string($_POST['food_item'] ?? null) ? trim($_POST['food_item']) : '';
    $selectedRating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $selectedComment = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';

    if ($restaurant === null) {
        $errors[] = 'Please choose a valid restaurant.';
    }
    if (!in_array($selectedFoodItem, $restaurant['food_items'] ?? [], true)) {
        $errors[] = 'Please select a food item.';
    }
    if ($selectedRating === false || $selectedRating < 1 || $selectedRating > 5) {
        $errors[] = 'Please select a rating.';
    }
    if ($selectedComment === '') {
        $errors[] = 'Please enter your review.';
    }

    if ($errors === []) {
        try {
            $database = new PDO('sqlite:' . __DIR__ . '/database/restaurants.db');
            $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $username = trim((string) ($_SESSION['username'] ?? 'emma'));
            if ($username === '') {
                $username = 'emma';
            }
            $email = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $username)) . '@example.com';

            $userStatement = $database->prepare('SELECT user_id FROM users WHERE email = :email');
            $userStatement->execute(['email' => $email]);
            $userId = $userStatement->fetchColumn();

            if ($userId === false) {
                $insertUser = $database->prepare(
                    'INSERT INTO users (first_name, last_name, email, password_hash, role)
                     VALUES (:first_name, :last_name, :email, :password_hash, :role)'
                );
                $insertUser->execute([
                    'first_name' => $username,
                    'last_name' => 'Reviewer',
                    'email' => $email,
                    'password_hash' => password_hash($username, PASSWORD_DEFAULT),
                    'role' => 'reviewer',
                ]);
                $userId = (int) $database->lastInsertId();
            } else {
                $userId = (int) $userId;
            }

            $restaurantStatement = $database->prepare(
                'SELECT restaurant_id FROM restaurants WHERE name = :name LIMIT 1'
            );
            $restaurantStatement->execute(['name' => $restaurant['name']]);
            $databaseRestaurantId = $restaurantStatement->fetchColumn();

            if ($databaseRestaurantId === false) {
                $restaurantIds = array_keys($restaurants);
                $databaseRestaurantId = array_search($restaurantId, $restaurantIds, true) + 1;

                $insertRestaurant = $database->prepare(
                    'INSERT INTO restaurants
                     (membership_id, restaurant_id, name, cuisine_type, price_range, address, city, phone, avg_rating)
                     VALUES
                     (:membership_id, :restaurant_id, :name, :cuisine_type, :price_range, :address, :city, :phone, :avg_rating)'
                );
                $insertRestaurant->execute([
                    'membership_id' => $databaseRestaurantId,
                    'restaurant_id' => $databaseRestaurantId,
                    'name' => $restaurant['name'],
                    'cuisine_type' => $restaurant['cuisine'],
                    'price_range' => $restaurant['price_range'],
                    'address' => '',
                    'city' => '',
                    'phone' => '',
                    'avg_rating' => $restaurant['rating'],
                ]);
            } else {
                $databaseRestaurantId = (int) $databaseRestaurantId;
            }

            $foodStatement = $database->prepare(
                'SELECT food_item_id FROM food_item
                 WHERE restaurant_id = :restaurant_id AND name = :name LIMIT 1'
            );
            $foodStatement->execute([
                'restaurant_id' => $databaseRestaurantId,
                'name' => $selectedFoodItem,
            ]);
            $foodItemId = $foodStatement->fetchColumn();

            if ($foodItemId === false) {
                $insertFood = $database->prepare(
                    'INSERT INTO food_item (restaurant_id, name, description, price, category)
                     VALUES (:restaurant_id, :name, :description, :price, :category)'
                );
                $insertFood->execute([
                    'restaurant_id' => $databaseRestaurantId,
                    'name' => $selectedFoodItem,
                    'description' => '',
                    'price' => 0,
                    'category' => 'Menu',
                ]);
                $foodItemId = (int) $database->lastInsertId();
            } else {
                $foodItemId = (int) $foodItemId;
            }

            $insertReview = $database->prepare(
                'INSERT INTO review (user_id, food_item_id, rating, comment)
                 VALUES (:user_id, :food_item_id, :rating, :comment)'
            );
            $insertReview->execute([
                'user_id' => $userId,
                'food_item_id' => $foodItemId,
                'rating' => $selectedRating,
                'comment' => $selectedComment,
            ]);

            $_SESSION['review_success'] = 'Your review was submitted.';
            header('Location: restaurant-reviews.php?restaurant=' . urlencode($restaurantId) . '#write-review');
            exit;
        } catch (PDOException $exception) {
            $errors[] = 'Your review could not be saved. Please try again.';
        }
    }
}

if (isset($_SESSION['review_success'])) {
    $success = $_SESSION['review_success'];
    unset($_SESSION['review_success']);
}

if ($restaurant === null) {
    http_response_code(404);
    $restaurantReviews = [];
} else {
    $restaurantReviews = array_filter($reviews, fn ($review) => $review['restaurant'] === $restaurantId);

    try {
        $database = new PDO('sqlite:' . __DIR__ . '/database/restaurants.db');
        $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $databaseStatement = $database->prepare(
            'SELECT r.review_id, f.name AS food_item, u.first_name AS user,
                    r.rating, r.comment, r.created_at
             FROM review r
             JOIN food_item f ON f.food_item_id = r.food_item_id
             JOIN restaurants rest ON rest.restaurant_id = f.restaurant_id
             JOIN users u ON u.user_id = r.user_id
             WHERE rest.name = :restaurant_name
             ORDER BY r.created_at DESC'
        );
        $databaseStatement->execute(['restaurant_name' => $restaurant['name']]);

        foreach ($databaseStatement->fetchAll(PDO::FETCH_ASSOC) as $databaseReview) {
            $restaurantReviews[] = [
                'restaurant' => $restaurantId,
                'food_item' => $databaseReview['food_item'],
                'user' => $databaseReview['user'],
                'rating' => (int) $databaseReview['rating'],
                'date' => date('F j, Y', strtotime($databaseReview['created_at'])),
                'comment' => $databaseReview['comment'],
            ];
        }
    } catch (PDOException $exception) {
        // The placeholder reviews remain available if the database cannot be read.
    }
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
                <a class="back-link" href="restaurant-details.php?restaurant=<?= urlencode($restaurantId) ?>">← Back to restaurant details</a>

                <div class="restaurant-layout">
                    <div class="restaurant-image" role="img" aria-label="<?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?> logo placeholder">
                        <span><?= restaurantInitials($restaurant['name']) ?></span>
                        <small>Photo coming soon</small>
                    </div>

                    <div class="restaurant-info">
                        <h1><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></h1>
                        <div class="restaurant-stats">
                            <span class="rating" aria-label="Average rating <?= $restaurant['rating'] ?> out of 5">
                                <?= ratingStars($restaurant['rating']) ?> <?= $restaurant['rating'] ?> / 5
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
                                            By <?= htmlspecialchars($review['user'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($review['date'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="review-text"><?= htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <form class="crud-form write-review" method="post" action="">
                    <h2 id="write-review">Write a review</h2>
                    <input type="hidden" name="restaurant" value="<?= htmlspecialchars($restaurantId, ENT_QUOTES, 'UTF-8') ?>">

                    <?php if ($success !== ''): ?>
                        <p class="intro" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($errors !== []): ?>
                        <div class="error" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <label for="food-item">Food item</label>
                    <select id="food-item" name="food_item" required>
                        <option value="">Select a food item</option>
                        <?php foreach ($restaurant['food_items'] as $foodItem): ?>
                            <option value="<?= htmlspecialchars($foodItem, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedFoodItem === $foodItem ? ' selected' : '' ?>><?= htmlspecialchars($foodItem, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>

                    <?php require 'includes/star-input.php'; ?>

                    <label for="comment">Your review</label>
                    <textarea id="comment" name="comment" rows="5" required><?= htmlspecialchars($selectedComment, ENT_QUOTES, 'UTF-8') ?></textarea>

                    <button class="follow-button" type="submit">Submit review</button>
                </form>
            </article>
        <?php endif; ?>
    </main>
</body>
</html>
