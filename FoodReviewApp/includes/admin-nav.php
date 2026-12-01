<?php
$adminTabs = [
    'dashboard' => ['admin.php', 'Dashboard'],
    'restaurants' => ['admin-restaurants.php', 'Restaurants'],
    'users' => ['admin-users.php', 'Users'],
    'members' => ['admin-users.php?role=Member', 'Members'],
    'food' => ['food-items.php', 'Food items'],
    'reviews' => ['admin-reviews.php', 'Reviews'],
    'fees' => ['admin-fees-report.php', 'Fees report'],
];
?>
<nav class="owner-tabs" aria-label="Admin">
    <?php foreach ($adminTabs as $key => [$url, $label]): ?>
        <a href="<?= $url ?>"<?= $key === ($adminTab ?? '') ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
</nav>
