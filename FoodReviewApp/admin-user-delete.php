<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/users.php';

requireRole('Admin');

$userId = parseId($_GET['id'] ?? null);
$user = $userId === null ? null : getUser($userId);

$blockedReason = null;
if ($user !== null && $userId === currentUser()['id']) {
    $blockedReason = "You can't delete your own account.";
} elseif ($user !== null && (int) $user['restaurant_count'] > 0) {
    $blockedReason = e($user['username']) . ' owns ' . (int) $user['restaurant_count']
        . ' restaurant(s). Move them to another owner or delete them first.';
}

if ($user === null) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $blockedReason === null) {
    deleteUser($userId);
    header('Location: admin-users.php?done=deleted' . ($user['role'] === 'Member' ? '&role=Member' : ''));
    exit;
}

$adminTab = ($user['role'] ?? '') === 'Member' ? 'members' : 'users';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete user | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1>Delete user</h1>
        <p class="intro">Remove an account from FoodReview.</p>
        <?php require 'includes/admin-nav.php'; ?>

        <section class="restaurant-details">
            <?php if ($user === null): ?>
                <h2>User not found</h2>
                <a class="details-button" href="admin-users.php">Back to users</a>
            <?php elseif ($blockedReason !== null): ?>
                <p class="form-errors" role="alert"><?= $blockedReason ?></p>
                <a class="secondary-button" href="admin-users.php">Back to users</a>
            <?php else: ?>
                <p class="intro">
                    Are you sure you want to delete <strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong>
                    (<?= e($user['username']) ?>)? Their <?= (int) $user['review_count'] ?> review(s) and
                    <?= (int) $user['follow_count'] ?> follow(s) will be removed too. This can't be undone.
                </p>
                <form class="page-actions" method="post" action="">
                    <button class="danger-button" type="submit">Delete</button>
                    <a class="secondary-button" href="admin-users.php">Cancel</a>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
