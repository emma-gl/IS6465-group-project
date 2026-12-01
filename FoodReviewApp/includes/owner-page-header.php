<?php
$ownerTabs = [
    'menu' => ['food-items.php', 'Menu'],
    'followers' => ['restaurant-followers.php', 'Followers'],
    'ratings' => ['restaurant-ratings.php', 'Food ratings'],
    'premium' => ['restaurant-premium.php', 'Premium'],
];
?>
<a class="back-link" href="<?= hasRole('Restaurant') ? 'owner-account-info.php' : 'restaurant-details.php?restaurant=' . $restaurantId ?>">← Back</a>
<h1>
    <?= e($restaurant['name']) ?>
    <?php if ($restaurant['is_premium']): ?><?= premiumBadge() ?><?php endif; ?>
</h1>
<p class="intro"><?= e($pageTitle) ?></p>

<nav class="owner-tabs" aria-label="Manage restaurant">
    <a href="restaurant-details.php?restaurant=<?= $restaurantId ?>">Info</a>
    <a href="restaurant-edit.php?restaurant=<?= $restaurantId ?>">Edit</a>
    <?php foreach ($ownerTabs as $key => [$file, $label]): ?>
        <a href="<?= $file ?>?restaurant=<?= $restaurantId ?>"<?= $key === $activeTab ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
</nav>
