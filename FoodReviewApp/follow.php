<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';

requireRole('Member');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: restaurant-list.php');
    exit;
}

$restaurantId = parseId($_POST['restaurant'] ?? null);
$action = $_POST['action'] ?? '';

if ($restaurantId === null || getRestaurant($restaurantId) === null) {
    http_response_code(404);
    exit('Restaurant not found.');
}

if ($action === 'follow') {
    followRestaurant(currentUser()['id'], $restaurantId);
} elseif ($action === 'unfollow') {
    unfollowRestaurant(currentUser()['id'], $restaurantId);
}

$returnTo = $_POST['return_to'] ?? '';
$returnPages = [
    'details' => 'restaurant-details.php?restaurant=' . $restaurantId,
    'account' => 'account-info.php',
];
header('Location: ' . ($returnPages[$returnTo] ?? $returnPages['details']));
exit;
