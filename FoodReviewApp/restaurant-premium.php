<?php
require_once 'includes/owner-page-setup.php';

$error = '';
$selectedTier = 'Monthly';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedTier = is_string($_POST['tier'] ?? null) ? $_POST['tier'] : '';

    if (!isset(PREMIUM_PLANS[$selectedTier])) {
        $error = 'Please choose a plan.';
    } elseif (($_POST['confirm'] ?? '') !== '1') {
        $error = 'Please confirm the payment.';
    } else {
        $period = purchasePremium($restaurantId, $selectedTier);
        header(
            'Location: restaurant-premium.php?restaurant=' . $restaurantId
            . '&paid=' . urlencode($period['start_date']) . '_' . urlencode($period['end_date'])
        );
        exit;
    }
}

$premiumUntil = getPremiumUntil($restaurantId);
$history = getMembershipHistory($restaurantId);

// After a payment, show which dates it covers.
$paidPeriod = null;
if (is_string($_GET['paid'] ?? null) && preg_match('/^(\d{4}-\d{2}-\d{2})_(\d{4}-\d{2}-\d{2})$/', $_GET['paid'], $match)) {
    $paidPeriod = [$match[1], $match[2]];
}

$pageTitle = 'Premium restaurants appear at the top of the restaurant list with a Premium badge.';
$activeTab = 'premium';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium · <?= e($restaurant['name']) ?> | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main>
        <?php require 'includes/owner-page-header.php'; ?>

        <?php if ($paidPeriod !== null): ?>
            <p class="form-success" role="status">
                Payment received. Premium covers <?= formatDate($paidPeriod[0]) ?> – <?= formatDate($paidPeriod[1]) ?>.
            </p>
        <?php endif; ?>

        <div class="account-grid">
            <section class="account-section" aria-labelledby="pay-heading">
                <h2 id="pay-heading"><?= $premiumUntil !== null ? 'Extend premium' : 'Go premium' ?></h2>

                <?php if ($premiumUntil !== null): ?>
                    <p class="intro">
                        Premium is active until <strong><?= formatDate($premiumUntil) ?></strong>.
                        Paying now adds time after your current membership ends.
                    </p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <ul class="form-errors" role="alert"><li><?= e($error) ?></li></ul>
                <?php endif; ?>

                <form class="crud-form" method="post" action="">
                    <fieldset class="plan-options">
                        <legend>Choose a plan</legend>
                        <?php foreach (PREMIUM_PLANS as $tier => $plan): ?>
                            <label class="plan-option">
                                <input type="radio" name="tier" value="<?= e($tier) ?>"<?= $tier === $selectedTier ? ' checked' : '' ?> required>
                                <span class="plan-name"><?= e($plan['label']) ?></span>
                                <span class="plan-price">$<?= number_format($plan['price'], 2) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <label class="checkbox-label">
                        <input type="checkbox" name="confirm" value="1" required>
                        I agree to pay the subscription fee for <?= e($restaurant['name']) ?>.
                    </label>

                    <p class="cell-note">This is a class project: no real payment is taken and no card details are collected.</p>

                    <div class="page-actions">
                        <button class="follow-button" type="submit">Pay subscription fee</button>
                    </div>
                </form>
            </section>

            <section class="account-section" aria-labelledby="history-heading">
                <h2 id="history-heading">Payment history</h2>
                <?php if (count($history) === 0): ?>
                    <p class="intro">No payments yet.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Plan</th>
                                    <th scope="col">Period</th>
                                    <th scope="col">Paid</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $membership): ?>
                                    <tr>
                                        <td>
                                            <?= e($membership['tier']) ?>
                                            <span class="cell-note"><?= e($membership['status']) ?></span>
                                        </td>
                                        <td><?= formatDate($membership['start_date']) ?> – <?= formatDate($membership['end_date']) ?></td>
                                        <td>
                                            $<?= number_format((float) $membership['amount_paid'], 2) ?>
                                            <span class="cell-note"><?= formatDate($membership['paid_at']) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</body>
</html>
