<?php
// Membership fee report (UC-25).
require_once __DIR__ . '/db.php';

function getFeePayments(?string $from = null, ?string $to = null): array
{
    $sql = 'SELECT pm.membership_id, pm.restaurant_id, pm.tier, pm.amount_paid, pm.paid_at,
                   pm.start_date, pm.end_date, pm.status, r.name AS restaurant_name
            FROM premium_membership pm
            LEFT JOIN restaurants r ON r.restaurant_id = pm.restaurant_id
            WHERE 1 = 1';
    $params = [];
    if ($from !== null) {
        $sql .= ' AND date(pm.paid_at) >= ?';
        $params[] = $from;
    }
    if ($to !== null) {
        $sql .= ' AND date(pm.paid_at) <= ?';
        $params[] = $to;
    }
    $statement = db()->prepare($sql . ' ORDER BY pm.paid_at DESC, pm.membership_id DESC');
    $statement->execute($params);
    return $statement->fetchAll();
}

// Totals for a list of payments: overall, and grouped by month, plan and restaurant.
function summarizeFees(array $payments): array
{
    $summary = ['total' => 0.0, 'count' => count($payments), 'by_month' => [], 'by_tier' => [], 'by_restaurant' => []];

    foreach ($payments as $payment) {
        $amount = (float) $payment['amount_paid'];
        $summary['total'] += $amount;

        $groups = [
            'by_month' => substr($payment['paid_at'], 0, 7),
            'by_tier' => $payment['tier'],
            'by_restaurant' => $payment['restaurant_name'] ?? 'Deleted restaurant #' . $payment['restaurant_id'],
        ];
        foreach ($groups as $group => $key) {
            $summary[$group][$key] ??= ['count' => 0, 'total' => 0.0];
            $summary[$group][$key]['count']++;
            $summary[$group][$key]['total'] += $amount;
        }
    }

    krsort($summary['by_month']);
    uasort($summary['by_restaurant'], fn ($a, $b) => $b['total'] <=> $a['total']);
    uasort($summary['by_tier'], fn ($a, $b) => $b['total'] <=> $a['total']);
    return $summary;
}

function countActivePremiumRestaurants(): int
{
    return (int) db()->query(
        "SELECT COUNT(DISTINCT pm.restaurant_id) FROM premium_membership pm
         JOIN restaurants r ON r.restaurant_id = pm.restaurant_id
         WHERE pm.status = 'Active' AND date('now', 'localtime') BETWEEN pm.start_date AND pm.end_date"
    )->fetchColumn();
}

function formatMoney(float $amount): string
{
    return '$' . number_format($amount, 2);
}
