<?php
require_once 'includes/owner-page-setup.php';

$followers = getFollowers($restaurantId);
$pageTitle = 'People who follow this restaurant.';
$activeTab = 'followers';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Followers · <?= e($restaurant['name']) ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <?php require 'includes/owner-page-header.php'; ?>

        <section class="account-section" aria-labelledby="followers-heading">
            <h2 id="followers-heading">
                <?= number_format(count($followers)) ?> follower<?= count($followers) === 1 ? '' : 's' ?>
            </h2>

            <?php if (count($followers) === 0): ?>
                <p class="intro">No one follows this restaurant yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Username</th>
                                <th scope="col">Following since</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($followers as $follower): ?>
                                <tr>
                                    <td><?= e($follower['first_name'] . ' ' . $follower['last_name']) ?></td>
                                    <td><?= e($follower['username']) ?></td>
                                    <td><?= formatDate($follower['followed_at']) ?></td>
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
