<?php
require_once 'includes/auth.php';
require_once 'includes/restaurants.php';
require_once 'includes/reports.php';

requireRole('Admin');

// Optional date range on the payment date (YYYY-MM-DD).
function reportDate(string $key): ?string
{
    $value = $_GET[$key] ?? '';
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return null;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $value));
    return checkdate($m, $d, $y) ? $value : null;
}

$from = reportDate('from');
$to = reportDate('to');
$payments = getFeePayments($from, $to);
$summary = summarizeFees($payments);

if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="membership-fees-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    $writeRow = function (array $row) use ($out): void {
        // Restaurant names are typed by owners; stop Excel treating "=..." as a formula.
        $row = array_map(fn ($cell) => preg_match('/^[=+\-@]/', (string) $cell) ? "'" . $cell : $cell, $row);
        fputcsv($out, $row, ',', '"', '');
    };
    $writeRow(['Payment ID', 'Paid at', 'Restaurant', 'Plan', 'Amount', 'Start date', 'End date', 'Status']);
    foreach ($payments as $p) {
        $writeRow([
            $p['membership_id'], $p['paid_at'], $p['restaurant_name'] ?? 'Deleted restaurant #' . $p['restaurant_id'],
            $p['tier'], number_format((float) $p['amount_paid'], 2, '.', ''), $p['start_date'], $p['end_date'], $p['status'],
        ]);
    }
    $writeRow(['', '', '', 'Total', number_format($summary['total'], 2, '.', ''), '', '', '']);
    exit;
}

$periodLabel = match (true) {
    $from !== null && $to !== null => formatDate($from) . ' – ' . formatDate($to),
    $from !== null => 'Since ' . formatDate($from),
    $to !== null => 'Up to ' . formatDate($to),
    default => 'All time',
};
$csvUrl = 'admin-fees-report.php?' . http_build_query(array_filter(['from' => $from, 'to' => $to, 'format' => 'csv']));
$adminTab = 'fees';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership fees report | FoodReview</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <main class="wide">
        <h1>Membership fees report</h1>
        <p class="intro">Premium membership fees collected from restaurants.</p>
        <?php require 'includes/admin-nav.php'; ?>

        <div class="list-toolbar">
            <form class="sort-form filter-form" method="get" action="">
                <label for="from">Paid from</label>
                <input type="date" id="from" name="from" value="<?= e($from) ?>">
                <label for="to">to</label>
                <input type="date" id="to" name="to" value="<?= e($to) ?>">
                <button class="secondary-button" type="submit">Apply</button>
                <?php if ($from !== null || $to !== null): ?><a href="admin-fees-report.php">All time</a><?php endif; ?>
            </form>
            <a class="details-button" href="<?= e($csvUrl) ?>">Download CSV</a>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <span class="stat-label">Fees collected · <?= e($periodLabel) ?></span>
                <span class="stat-value"><?= formatMoney($summary['total']) ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Payments</span>
                <span class="stat-value"><?= number_format($summary['count']) ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Average payment</span>
                <span class="stat-value"><?= formatMoney($summary['count'] ? $summary['total'] / $summary['count'] : 0) ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Premium restaurants today</span>
                <span class="stat-value"><?= number_format(countActivePremiumRestaurants()) ?></span>
            </div>
        </div>

        <?php if ($summary['count'] === 0): ?>
            <section class="account-section"><p class="intro">No payments in this period.</p></section>
        <?php else: ?>
            <div class="report-grid">
                <?php
                $breakdowns = [
                    'by_month' => ['By month', 'Month'],
                    'by_tier' => ['By plan', 'Plan'],
                    'by_restaurant' => ['By restaurant', 'Restaurant'],
                ];
                ?>
                <?php foreach ($breakdowns as $group => [$heading, $column]): ?>
                    <section class="account-section">
                        <h2><?= $heading ?></h2>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col"><?= $column ?></th>
                                        <th scope="col" class="num">Payments</th>
                                        <th scope="col" class="num">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($summary[$group] as $key => $row): ?>
                                        <tr>
                                            <td><?= $group === 'by_month' ? date('F Y', strtotime($key . '-01')) : e($key) ?></td>
                                            <td class="num"><?= $row['count'] ?></td>
                                            <td class="num"><?= formatMoney($row['total']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>

            <section class="account-section">
                <h2>All payments</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Paid</th>
                                <th scope="col">Restaurant</th>
                                <th scope="col">Plan</th>
                                <th scope="col">Covers</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="num">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><?= formatDate($p['paid_at']) ?></td>
                                    <td><?= $p['restaurant_name'] === null ? '<span class="cell-note">Deleted restaurant #' . (int) $p['restaurant_id'] . '</span>' : e($p['restaurant_name']) ?></td>
                                    <td><?= e($p['tier']) ?></td>
                                    <td><?= formatDate($p['start_date']) ?> – <?= formatDate($p['end_date']) ?></td>
                                    <td><?= e($p['status']) ?></td>
                                    <td class="num"><?= formatMoney((float) $p['amount_paid']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row" colspan="5">Total</th>
                                <td class="num"><strong><?= formatMoney($summary['total']) ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
