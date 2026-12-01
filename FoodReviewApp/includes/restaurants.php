<?php
require_once __DIR__ . '/db.php';

$priceRangeOptions = ['$', '$$', '$$$', '$$$$'];

const ACTIVE_MEMBERSHIP_WHERE = "
    pm.restaurant_id = r.restaurant_id
    AND pm.status = 'Active'
    AND date('now', 'localtime') BETWEEN pm.start_date AND pm.end_date";

const RESTAURANT_SELECT = '
    SELECT r.restaurant_id AS id,
           r.owner_user_id,
           r.name,
           r.cuisine_type AS cuisine,
           r.price_range,
           r.address,
           r.city,
           r.phone,
           r.avg_rating AS rating,
           (SELECT COUNT(*) FROM follow f WHERE f.restaurant_id = r.restaurant_id) AS followers,
           EXISTS (SELECT 1 FROM premium_membership pm WHERE ' . ACTIVE_MEMBERSHIP_WHERE . ') AS is_premium
    FROM restaurants r';

function getRestaurants(string $sortField = 'rating', string $sortDirection = 'desc'): array
{
    $column = $sortField === 'followers' ? 'followers' : 'rating';
    $direction = $sortDirection === 'asc' ? 'ASC' : 'DESC';

    return db()->query(RESTAURANT_SELECT . " ORDER BY is_premium DESC, $column $direction, r.name")->fetchAll();
}

function getCuisineOptions(): array
{
    $defaults = ['American', 'Asian', 'Brunch', 'Italian', 'Mexican', 'Noodles', 'Seafood'];
    $used = db()->query('SELECT DISTINCT cuisine_type FROM restaurants')->fetchAll(PDO::FETCH_COLUMN);
    $options = array_unique(array_merge($defaults, $used));
    sort($options, SORT_NATURAL | SORT_FLAG_CASE);
    $options[] = 'Other';
    return array_values(array_unique($options));
}

function getRestaurantOwners(): array
{
    return db()->query(
        "SELECT user_id AS id, first_name, last_name, username FROM users WHERE role = 'Restaurant' ORDER BY first_name, last_name"
    )->fetchAll();
}

function validateRestaurantInput(array $input): array
{
    global $priceRangeOptions;

    $data = [];
    foreach (['name', 'cuisine', 'price_range', 'address', 'city', 'phone'] as $field) {
        $value = $input[$field] ?? '';
        $data[$field] = is_string($value) ? trim($value) : '';
    }

    $errors = [];
    if ($data['name'] === '' || mb_strlen($data['name']) > 255) {
        $errors[] = 'Please enter the restaurant name (up to 255 characters).';
    }
    if (!in_array($data['cuisine'], getCuisineOptions(), true)) {
        $errors[] = 'Please choose a type of cuisine.';
    }
    if (!in_array($data['price_range'], $priceRangeOptions, true)) {
        $errors[] = 'Please choose a price range.';
    }
    if ($data['address'] === '' || mb_strlen($data['address']) > 255) {
        $errors[] = 'Please enter the address (up to 255 characters).';
    }
    if ($data['city'] === '' || mb_strlen($data['city']) > 100) {
        $errors[] = 'Please enter the city (up to 100 characters).';
    }
    if (!preg_match('/^[0-9 ()+.-]{7,30}$/', $data['phone'])) {
        $errors[] = 'Please enter a valid phone number, e.g. 801-555-0100.';
    }

    return [$data, $errors];
}

function createRestaurant(array $data, int $ownerUserId): int
{
    $statement = db()->prepare(
        'INSERT INTO restaurants (owner_user_id, name, cuisine_type, price_range, address, city, phone)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $ownerUserId, $data['name'], $data['cuisine'], $data['price_range'],
        $data['address'], $data['city'], $data['phone'],
    ]);
    return (int) db()->lastInsertId();
}

function updateRestaurant(int $restaurantId, array $data): void
{
    $statement = db()->prepare(
        'UPDATE restaurants
         SET name = ?, cuisine_type = ?, price_range = ?, address = ?, city = ?, phone = ?
         WHERE restaurant_id = ?'
    );
    $statement->execute([
        $data['name'], $data['cuisine'], $data['price_range'],
        $data['address'], $data['city'], $data['phone'], $restaurantId,
    ]);
}

function deleteRestaurant(int $restaurantId): void
{
    $db = db();
    $db->beginTransaction();
    try {
        $db->prepare(
            'DELETE FROM review WHERE food_item_id IN (SELECT food_item_id FROM food_item WHERE restaurant_id = ?)'
        )->execute([$restaurantId]);
        foreach (['food_item', 'follow', 'restaurants'] as $table) {
            $db->prepare("DELETE FROM $table WHERE restaurant_id = ?")->execute([$restaurantId]);
        }
        $db->prepare(
            "UPDATE premium_membership SET status = 'Cancelled' WHERE restaurant_id = ? AND status = 'Active'"
        )->execute([$restaurantId]);
        $db->commit();
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
}

function followRestaurant(int $userId, int $restaurantId): void
{
    db()->prepare(
        "INSERT OR IGNORE INTO follow (user_id, restaurant_id, followed_at) VALUES (?, ?, datetime('now', 'localtime'))"
    )->execute([$userId, $restaurantId]);
}

function unfollowRestaurant(int $userId, int $restaurantId): void
{
    db()->prepare('DELETE FROM follow WHERE user_id = ? AND restaurant_id = ?')->execute([$userId, $restaurantId]);
}

function getFollowers(int $restaurantId): array
{
    $statement = db()->prepare(
        'SELECT u.username, u.first_name, u.last_name, f.followed_at
         FROM follow f
         JOIN users u ON u.user_id = f.user_id
         WHERE f.restaurant_id = ?
         ORDER BY f.followed_at DESC, u.username'
    );
    $statement->execute([$restaurantId]);
    return $statement->fetchAll();
}

function getFoodItemRatings(int $restaurantId): array
{
    $statement = db()->prepare(
        'SELECT f.food_item_id AS id,
                f.name,
                f.description,
                f.category,
                f.price,
                AVG(v.rating) AS avg_rating,
                COUNT(v.review_id) AS review_count
         FROM food_item f
         LEFT JOIN review v ON v.food_item_id = f.food_item_id
         WHERE f.restaurant_id = ?
         GROUP BY f.food_item_id
         ORDER BY avg_rating IS NULL, avg_rating DESC, f.name'
    );
    $statement->execute([$restaurantId]);
    return $statement->fetchAll();
}

const PREMIUM_PLANS = [
    'Monthly' => ['label' => 'Monthly', 'price' => 19.99, 'months' => 1],
    'Annual' => ['label' => 'Annual (save 17%)', 'price' => 199.99, 'months' => 12],
];

function getPremiumUntil(int $restaurantId): ?string
{
    $statement = db()->prepare(
        "SELECT MAX(pm.end_date)
         FROM premium_membership pm
         JOIN restaurants r ON r.restaurant_id = pm.restaurant_id
         WHERE r.restaurant_id = :id
           AND pm.status = 'Active'
           AND pm.end_date >= date('now', 'localtime')
           AND EXISTS (SELECT 1 FROM premium_membership pm WHERE " . ACTIVE_MEMBERSHIP_WHERE . ')'
    );
    $statement->execute([':id' => $restaurantId]);
    return $statement->fetchColumn() ?: null;
}

function getMembershipHistory(int $restaurantId): array
{
    $statement = db()->prepare(
        'SELECT * FROM premium_membership WHERE restaurant_id = ? ORDER BY start_date DESC, membership_id DESC'
    );
    $statement->execute([$restaurantId]);
    return $statement->fetchAll();
}

function purchasePremium(int $restaurantId, string $tier): array
{
    $plan = PREMIUM_PLANS[$tier];

    $statement = db()->prepare(
        "SELECT COALESCE(date(MAX(end_date), '+1 day'), date('now', 'localtime')) AS start_date
         FROM premium_membership
         WHERE restaurant_id = ? AND status = 'Active' AND end_date >= date('now', 'localtime')"
    );
    $statement->execute([$restaurantId]);
    $start = $statement->fetchColumn();

    $statement = db()->prepare("SELECT date(?, ?, '-1 day')");
    $statement->execute([$start, '+' . $plan['months'] . ' months']);
    $end = $statement->fetchColumn();

    $insert = db()->prepare(
        "INSERT INTO premium_membership (restaurant_id, tier, amount_paid, paid_at, start_date, end_date, status)
         VALUES (?, ?, ?, datetime('now', 'localtime'), ?, ?, 'Active')"
    );
    $insert->execute([$restaurantId, $tier, $plan['price'], $start, $end]);

    return ['start_date' => $start, 'end_date' => $end];
}

function formatDate(string $date): string
{
    return date('M j, Y', strtotime($date));
}

function premiumBadge(): string
{
    return '<span class="premium-badge" title="Premium restaurant">★ Premium</span>';
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function getRestaurant(int $restaurantId): ?array
{
    $statement = db()->prepare(RESTAURANT_SELECT . ' WHERE r.restaurant_id = ?');
    $statement->execute([$restaurantId]);
    return $statement->fetch() ?: null;
}

function getRestaurantsByIds(array $restaurantIds): array
{
    if (count($restaurantIds) === 0) {
        return [];
    }

    $placeholders = implode(', ', array_fill(0, count($restaurantIds), '?'));
    $statement = db()->prepare(RESTAURANT_SELECT . " WHERE r.restaurant_id IN ($placeholders) ORDER BY r.name");
    $statement->execute(array_values($restaurantIds));
    return $statement->fetchAll();
}

function getFollowedRestaurants(int $userId): array
{
    $statement = db()->prepare(
        RESTAURANT_SELECT . ' JOIN follow fl ON fl.restaurant_id = r.restaurant_id WHERE fl.user_id = ? ORDER BY r.name'
    );
    $statement->execute([$userId]);
    return $statement->fetchAll();
}

function isFollowing(int $userId, int $restaurantId): bool
{
    $statement = db()->prepare('SELECT 1 FROM follow WHERE user_id = ? AND restaurant_id = ?');
    $statement->execute([$userId, $restaurantId]);
    return $statement->fetchColumn() !== false;
}

function getFoodItems(int $restaurantId): array
{
    $statement = db()->prepare(
        'SELECT food_item_id AS id, name FROM food_item WHERE restaurant_id = ? ORDER BY food_item_id'
    );
    $statement->execute([$restaurantId]);
    return $statement->fetchAll();
}

//converts rating into stars
function ratingStars($rating): string
{
    $fullStars = max(0, min(5, (int) round((float) $rating)));
    return str_repeat('★', $fullStars) . str_repeat('☆', 5 - $fullStars);
}

function formatRating($rating): string
{
    return $rating === null ? 'No ratings yet' : number_format((float) $rating, 1) . ' / 5';
}

function restaurantInitials(string $name): string
{
    $words = array_filter(explode(' ', $name), fn ($word) => ctype_alpha(substr($word, 0, 1)));
    $letters = array_map(fn ($word) => strtoupper(substr($word, 0, 1)), array_slice($words, 0, 2));
    return implode('', $letters);
}

function getAllRestaurantsWithOwners(string $search = ''): array
{
    $sql = 'SELECT x.*, o.first_name AS owner_first_name, o.last_name AS owner_last_name, o.username AS owner_username,
                   (SELECT COUNT(*) FROM food_item fi WHERE fi.restaurant_id = x.id) AS food_item_count
            FROM (' . RESTAURANT_SELECT . ') x
            LEFT JOIN users o ON o.user_id = x.owner_user_id';
    $params = [];
    if ($search !== '') {
        $sql .= ' WHERE x.name LIKE ? OR x.cuisine LIKE ? OR x.city LIKE ?';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    $statement = db()->prepare($sql . ' ORDER BY x.name');
    $statement->execute($params);
    return $statement->fetchAll();
}

function updateRestaurantOwner(int $restaurantId, int $ownerUserId): void
{
    db()->prepare('UPDATE restaurants SET owner_user_id = ? WHERE restaurant_id = ?')->execute([$ownerUserId, $restaurantId]);
}

// ---- Food items ----

function getFoodItem(int $foodItemId): ?array
{
    $statement = db()->prepare(
        'SELECT food_item_id AS id, restaurant_id, name, description, price, category FROM food_item WHERE food_item_id = ?'
    );
    $statement->execute([$foodItemId]);
    return $statement->fetch() ?: null;
}

// Default categories plus any already used, so editing never drops a category.
function getFoodCategoryOptions(): array
{
    $defaults = ['Appetizer', 'Breakfast', 'Dessert', 'Drink', 'Entree', 'Side', 'Soup'];
    $used = db()->query('SELECT DISTINCT category FROM food_item')->fetchAll(PDO::FETCH_COLUMN);
    $options = array_unique(array_merge($defaults, $used));
    sort($options, SORT_NATURAL | SORT_FLAG_CASE);
    return array_values($options);
}

// Checks the food item form. Returns [cleaned data, list of error messages].
function validateFoodItemInput(array $input): array
{
    $data = [];
    foreach (['name', 'description', 'category', 'price'] as $field) {
        $value = $input[$field] ?? '';
        $data[$field] = is_string($value) ? trim($value) : '';
    }

    $errors = [];
    if ($data['name'] === '' || mb_strlen($data['name']) > 255) {
        $errors[] = 'Please enter the item name (up to 255 characters).';
    }
    if (mb_strlen($data['description']) > 1000) {
        $errors[] = 'Descriptions can be up to 1,000 characters.';
    }
    if (!in_array($data['category'], getFoodCategoryOptions(), true)) {
        $errors[] = 'Please choose a category.';
    }
    $price = filter_var(ltrim($data['price'], '$'), FILTER_VALIDATE_FLOAT);
    if ($price === false || $price < 0 || $price > 10000) {
        $errors[] = 'Please enter a price, e.g. 12.50.';
    } else {
        $data['price'] = round($price, 2);
    }

    return [$data, $errors];
}

function createFoodItem(int $restaurantId, array $data): int
{
    db()->prepare(
        'INSERT INTO food_item (restaurant_id, name, description, price, category) VALUES (?, ?, ?, ?, ?)'
    )->execute([$restaurantId, $data['name'], $data['description'], $data['price'], $data['category']]);
    return (int) db()->lastInsertId();
}

function updateFoodItem(int $foodItemId, array $data): void
{
    db()->prepare(
        'UPDATE food_item SET name = ?, description = ?, price = ?, category = ? WHERE food_item_id = ?'
    )->execute([$data['name'], $data['description'], $data['price'], $data['category'], $foodItemId]);
}

// Deletes a food item together with its reviews.
function deleteFoodItem(int $foodItemId): void
{
    $db = db();
    $db->beginTransaction();
    try {
        $db->prepare('DELETE FROM review WHERE food_item_id = ?')->execute([$foodItemId]);
        $db->prepare('DELETE FROM food_item WHERE food_item_id = ?')->execute([$foodItemId]);
        $db->commit();
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
}
