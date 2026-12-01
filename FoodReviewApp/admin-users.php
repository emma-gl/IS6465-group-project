<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/users.php';

requireRole('Admin');

$role = is_string($_GET['role'] ?? null) && isset(USER_ROLES[$_GET['role']]) ? $_GET['role'] : '';
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$users = getUsers($role, $search);
$counts = countUsersByRole();

$isMembersView = $role === 'Member';
$adminTab = $isMembersView ? 'members' : 'users';
$title = $isMembersView ? 'Manage members' : 'Manage users';

$messages = ['added' => 'User added.', 'updated' => 'User updated.', 'deleted' => 'User deleted.'];
$message = $messages[$_GET['done'] ?? ''] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1><?= $title ?></h1>
        <p class="intro">
            <?= $isMembersView
                ? 'Members write reviews and follow restaurants. View, add, update or remove them.'
                : 'View, add, update or delete any account: members, restaurant owners and admins.' ?>
        </p>
        <?php require 'includes/admin-nav.php'; ?>

        <?php if ($message !== null): ?>
            <p class="form-success" role="status"><?= $message ?></p>
        <?php endif; ?>

        <div class="list-toolbar">
            <form class="sort-form" method="get" action="">
                <label for="role">Role</label>
                <select id="role" name="role" onchange="this.form.submit()">
                    <option value="">All (<?= array_sum($counts) ?>)</option>
                    <?php foreach (USER_ROLES as $value => $label): ?>
                        <option value="<?= $value ?>"<?= $value === $role ? ' selected' : '' ?>><?= $label ?> (<?= $counts[$value] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <label for="q" class="visually-hidden">Search</label>
                <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Name, username or email">
                <button class="secondary-button" type="submit">Search</button>
            </form>
            <a class="details-button" href="admin-user-edit.php<?= $isMembersView ? '?role=Member' : '' ?>">
                Add <?= $isMembersView ? 'member' : 'user' ?>
            </a>
        </div>

        <section class="account-section">
            <h2><?= count($users) ?> <?= $isMembersView ? 'member' : 'user' ?><?= count($users) === 1 ? '' : 's' ?></h2>
            <?php if (count($users) === 0): ?>
                <p class="intro">No accounts match.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <?php if (!$isMembersView): ?><th scope="col">Role</th><?php endif; ?>
                                <th scope="col">Activity</th>
                                <th scope="col">Joined</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <?= e($user['first_name'] . ' ' . $user['last_name']) ?>
                                        <span class="cell-note"><?= e($user['username']) ?></span>
                                    </td>
                                    <td><?= e($user['email']) ?></td>
                                    <?php if (!$isMembersView): ?><td><?= USER_ROLES[$user['role']] ?></td><?php endif; ?>
                                    <td>
                                        <?php if ($user['role'] === 'Restaurant'): ?>
                                            <?= (int) $user['restaurant_count'] ?> restaurant<?= (int) $user['restaurant_count'] === 1 ? '' : 's' ?>
                                        <?php elseif ($user['role'] === 'Member'): ?>
                                            <a href="admin-reviews.php?q=<?= urlencode($user['username']) ?>"><?= (int) $user['review_count'] ?> review<?= (int) $user['review_count'] === 1 ? '' : 's' ?></a>
                                            <span class="cell-note">Follows <?= (int) $user['follow_count'] ?></span>
                                        <?php else: ?>
                                            <span class="cell-note">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= formatDate($user['created_at']) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a class="secondary-button button-small" href="admin-user-edit.php?id=<?= (int) $user['id'] ?>">Edit</a>
                                            <?php if ((int) $user['id'] !== currentUser()['id']): ?>
                                                <a class="danger-button button-small" href="admin-user-delete.php?id=<?= (int) $user['id'] ?>">Delete</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
