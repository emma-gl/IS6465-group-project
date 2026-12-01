<?php
require_once __DIR__ . '/db.php';

const REVIEW_SELECT = '
    SELECT v.review_id AS id,
           v.rating,
           v.comment,
           v.created_at,
           v.food_item_id,
           f.name AS food_item,
           f.restaurant_id,
           r.name AS restaurant_name,
           v.user_id,
           u.first_name AS user
    FROM review v
    JOIN food_item f ON f.food_item_id = v.food_item_id
    JOIN restaurants r ON r.restaurant_id = f.restaurant_id
    JOIN users u ON u.user_id = v.user_id';

function getReviewsForRestaurant(int $restaurantId): array
{
    $statement = db()->prepare(REVIEW_SELECT . ' WHERE f.restaurant_id = ? ORDER BY v.created_at DESC');
    $statement->execute([$restaurantId]);
    return $statement->fetchAll();
}

function getReviewsByUser(int $userId): array
{
    $statement = db()->prepare(REVIEW_SELECT . ' WHERE v.user_id = ? ORDER BY v.created_at DESC');
    $statement->execute([$userId]);
    return $statement->fetchAll();
}

function getReview(int $reviewId): ?array
{
    $statement = db()->prepare(REVIEW_SELECT . ' WHERE v.review_id = ?');
    $statement->execute([$reviewId]);
    return $statement->fetch() ?: null;
}

//converts timestamp into a readable date format
function formatReviewDate(string $timestamp): string
{
    return date('F j, Y', strtotime($timestamp));
}

function getAllReviews(?int $restaurantId = null, ?int $rating = null, string $search = ''): array
{
    $sql = REVIEW_SELECT . ' WHERE 1 = 1';
    $params = [];

    if ($restaurantId !== null) {
        $sql .= ' AND f.restaurant_id = ?';
        $params[] = $restaurantId;
    }
    if ($rating !== null) {
        $sql .= ' AND v.rating = ?';
        $params[] = $rating;
    }
    if ($search !== '') {
        $sql .= ' AND (v.comment LIKE ? OR f.name LIKE ? OR u.username LIKE ? OR u.first_name LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
    }

    $statement = db()->prepare($sql . ' ORDER BY v.created_at DESC, v.review_id DESC');
    $statement->execute($params);
    return $statement->fetchAll();
}

// Checks a review form against the restaurant's menu.
// Returns [cleaned data, list of error messages].
function validateReviewInput(array $input, int $restaurantId): array
{
    $foodItemId = parseId($input['food_item_id'] ?? null);
    $rating = filter_var($input['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    $comment = is_string($input['comment'] ?? null) ? trim($input['comment']) : '';

    $errors = [];
    $statement = db()->prepare('SELECT 1 FROM food_item WHERE food_item_id = ? AND restaurant_id = ?');
    $statement->execute([$foodItemId, $restaurantId]);
    if ($foodItemId === null || $statement->fetchColumn() === false) {
        $errors[] = 'Please choose a food item from this restaurant.';
    }
    if ($rating === false) {
        $errors[] = 'Please choose a rating from 1 to 5 stars.';
    }
    if (mb_strlen($comment) > 2000) {
        $errors[] = 'Reviews can be up to 2,000 characters.';
    }

    return [['food_item_id' => $foodItemId, 'rating' => $rating, 'comment' => $comment], $errors];
}

function createReview(int $userId, array $data): int
{
    $statement = db()->prepare(
        "INSERT INTO review (user_id, food_item_id, rating, comment, created_at, updated_at)
         VALUES (?, ?, ?, ?, datetime('now', 'localtime'), datetime('now', 'localtime'))"
    );
    $statement->execute([$userId, $data['food_item_id'], $data['rating'], $data['comment']]);
    return (int) db()->lastInsertId();
}

function updateReview(int $reviewId, array $data): void
{
    db()->prepare(
        "UPDATE review SET food_item_id = ?, rating = ?, comment = ?, updated_at = datetime('now', 'localtime')
         WHERE review_id = ?"
    )->execute([$data['food_item_id'], $data['rating'], $data['comment'], $reviewId]);
}

function deleteReview(int $reviewId): void
{
    db()->prepare('DELETE FROM review WHERE review_id = ?')->execute([$reviewId]);
}
