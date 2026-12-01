<?php
?>
<label for="name">Restaurant name</label>
<input type="text" id="name" name="name" value="<?= e($form['name']) ?>" maxlength="255" required>

<label for="cuisine">Type of cuisine</label>
<select id="cuisine" name="cuisine" required>
    <option value="">Select a cuisine</option>
    <?php foreach ($cuisineOptions as $cuisine): ?>
        <option value="<?= e($cuisine) ?>"<?= $cuisine === $form['cuisine'] ? ' selected' : '' ?>><?= e($cuisine) ?></option>
    <?php endforeach; ?>
</select>

<label for="price-range">Price range</label>
<select id="price-range" name="price_range" required>
    <option value="">Select a price range</option>
    <?php foreach ($priceRangeOptions as $priceRange): ?>
        <option value="<?= e($priceRange) ?>"<?= $priceRange === $form['price_range'] ? ' selected' : '' ?>><?= e($priceRange) ?></option>
    <?php endforeach; ?>
</select>

<label for="address">Address</label>
<input type="text" id="address" name="address" value="<?= e($form['address']) ?>" maxlength="255" required>

<label for="city">City</label>
<input type="text" id="city" name="city" value="<?= e($form['city']) ?>" maxlength="100" required>

<label for="phone">Phone</label>
<input type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" placeholder="801-555-0100" maxlength="30" required>
