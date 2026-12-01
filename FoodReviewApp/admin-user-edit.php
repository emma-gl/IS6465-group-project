<?php
// Add a user (no ?id=) or edit one (?id=123). Admin only.
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/users.php';

requireRole('Admin');

$userId = parseId($_GET['id'] ?? null);
$user = $userId === null ? null : getUser($userId);
$isNew = $userId === null;

if (!$isNew && $user === null) {
    http_response_code(404);
}

$isSelf = !$isNew && $userId === currentUser()['id'];
$defaultRole = is_string($_GET['role'] ?? null) && isset(USER_ROLES[$_GET['role']]) ? $_GET['role'] : 'Member';
$form = $user ?? ['username' => '', 'first_name' => '', 'last_name' => '', 'email' => '', 'role' => $defaultRole];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($isNew || $user !== null)) {
    [$data, $errors] = validateUserInput($_POST, $userId, array_keys(USER_ROLES));
    $form = array_merge($form, $data);

    if ($isSelf && $data['role'] !== 'Admin') {
        $errors[] = "You can't remove your own admin role.";
    }
    if (!$isNew && (int) $user['restaurant_count'] > 0 && $data['role'] !== 'Restaurant') {
        $errors[] = 'This user owns ' . (int) $user['restaurant_count']
            . ' restaurant(s). Move them to another owner before changing the role.';
    }

    if ($errors === []) {
        if ($isNew) {
            createUser($data);
        } else {
            updateUser($userId, $data);
            if ($isSelf) {
                $_SESSION['user']['first_name'] = $data['first_name'];
            }
        }
        header('Location: admin-users.php?done=' . ($isNew ? 'added' : 'updated') . ($data['role'] === 'Member' ? '&role=Member' : ''));
        exit;
    }
}

$adminTab = $form['role'] === 'Member' ? 'members' : 'users';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isNew ? 'Add user' : 'Edit user' ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1><?= $isNew ? 'Add a user' : 'Edit ' . e($user['username'] ?? 'user') ?></h1>
        <p class="intro"><?= $isNew ? 'Create an account for a member, restaurant owner or admin.' : 'Update this account. Leave the password blank to keep it.' ?></p>
        <?php require 'includes/admin-nav.php'; ?>

        <section class="restaurant-details">
            <?php if (!$isNew && $user === null): ?>
                <h2>User not found</h2>
                <a class="details-button" href="admin-users.php">Back to users</a>
            <?php else: ?>
                <?php if ($errors !== []): ?>
                    <ul class="form-errors" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form class="crud-form" method="post" action="">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($form['username']) ?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.]+" required>

                    <label for="first_name">First name</label>
                    <input type="text" id="first_name" name="first_name" value="<?= e($form['first_name']) ?>" maxlength="100" required>

                    <label for="last_name">Last name</label>
                    <input type="text" id="last_name" name="last_name" value="<?= e($form['last_name']) ?>" maxlength="100" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" maxlength="255" required>

                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <?php foreach (USER_ROLES as $value => $label): ?>
                            <option value="<?= $value ?>"<?= $value === $form['role'] ? ' selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="password"><?= $isNew ? 'Password' : 'New password (optional)' ?></label>
                    <input type="password" id="password" name="password" minlength="8" autocomplete="new-password"<?= $isNew ? ' required' : '' ?>>

                    <label for="confirm_password">Confirm password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password"<?= $isNew ? ' required' : '' ?>>

                    <div class="page-actions">
                        <button class="follow-button" type="submit"><?= $isNew ? 'Add user' : 'Save changes' ?></button>
                        <a class="secondary-button" href="admin-users.php">Cancel</a>
                        <?php if (!$isNew && !$isSelf): ?>
                            <a class="danger-button" href="admin-user-delete.php?id=<?= $userId ?>">Delete user</a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
