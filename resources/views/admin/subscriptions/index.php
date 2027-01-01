<?php $formatDate = static fn ($date): string => \App\Services\MalaysiaTimeFormatter::dateTime($date); ?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme-scope="admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subscriptions - EcoCycle Admin</title>
    <link rel="stylesheet" href="/css/admin/review.css?v=<?= filemtime(public_path('css/admin/review.css')) ?>">
    <link rel="stylesheet" href="/css/admin/reports.css?v=<?= filemtime(public_path('css/admin/reports.css')) ?>">
    <link rel="stylesheet" href="/css/admin/subscriptions.css?v=<?= filemtime(public_path('css/admin/subscriptions.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <link rel="stylesheet" href="/css/admin/workspace-theme.css?v=<?= filemtime(public_path("css/admin/workspace-theme.css")) ?>">
</head>
<body class="admin-page">
<?php include resource_path('views/admin/workspace-header.php'); ?>
<main class="admin-content admin-workspace admin-subscriptions">
    <header class="admin-title admin-page-heading"><div><h1>Subscriptions</h1><p class="admin-muted">Verified subscription revenue, plans and payment history.</p></div></header>
    <?php
    $businessCount = array_sum($planCounts);
    $peak = max(1, max($planCounts));
    $feePeak = max(0.01, max($feeTrend));
    $points = [];
    foreach (array_values($feeTrend) as $index => $amount) {
        $points[] = (30 + $index * 60).','.round(100 - 88 * $amount / $feePeak, 2);
    }
    $freeEnd = 100 * $planCounts['free'] / max(1, $businessCount);
    $plusEnd = $freeEnd + 100 * $planCounts['plus'] / max(1, $businessCount);
    ?>
    <div class="plan-charts analytics-cards">
        <section class="reports-panel">
            <h2>Platform transaction fee revenue</h2>
            <strong class="plan-total">RM <?= number_format($platformFeeRevenue, 2) ?></strong>
            <p class="admin-muted">All time · Monthly fees below (RM)</p>
            <svg class="fee-line" viewBox="0 0 360 110" aria-hidden="true">
                <path d="M0 12H360 M0 56H360 M0 100H360" stroke="var(--line)" />
                <polyline points="<?= implode(' ', $points) ?>" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                <?php foreach ($points as $point): ?>
                    <?php [$x, $y] = explode(',', $point); ?>
                    <circle cx="<?= $x ?>" cy="<?= $y ?>" r="4" fill="currentColor"/>
                <?php endforeach; ?>
            </svg>
            <div class="fee-months">
                <?php foreach ($feeTrend as $month => $amount): ?>
                    <span><?= e($month) ?><b><?= number_format($amount, 2) ?></b></span>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="reports-panel">
            <h2>Total subscription revenue</h2>
            <strong class="plan-total">RM <?= number_format($totalRevenue, 2) ?></strong>
            <p class="admin-muted">Businesses by current plan</p>
            <div class="plan-bars">
                <?php foreach ($planCounts as $code => $count): ?>
                    <div class="plan-<?= e($code) ?>"><span><?= ucfirst($code) ?></span><div><i style="width:<?= 100 * $count / $peak ?>%"></i></div><b><?= $count ?></b></div>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="reports-panel">
            <h2>Active paid subscriptions</h2>
            <strong class="plan-total"><?= number_format($activePaid) ?></strong>
            <p class="admin-muted">Plan share across all businesses</p>
            <?php if ($businessCount): ?>
                <div class="plan-share">
                    <div class="plan-pie" aria-hidden="true" style="--free-end:<?= $freeEnd ?>%;--plus-end:<?= $plusEnd ?>%"></div>
                    <div>
                        <?php foreach ($planCounts as $code => $count): ?>
                            <div class="plan-<?= e($code) ?>"><i></i><?= ucfirst($code) ?> <b><?= round(100 * $count / $businessCount, 1) ?>%</b></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p>No businesses yet.</p>
            <?php endif; ?>
        </section>
    </div>
    <section class="reports-panel subscription-block">
        <h2>Business subscriptions</h2>
        <div class="subscription-table-wrap"><table class="subscription-table"><thead><tr><th>Business</th><th>Plan</th><th>Status</th><th>Start</th><th>Expiry</th></tr></thead><tbody>
        <?php foreach ($subscriptions as $subscription): ?>
            <?php $expired = $subscription->plan_code !== 'free' && $subscription->expires_at?->lte($now); ?>
            <tr><td><?= e($subscription->business?->business_name ?? 'Deleted business') ?></td><td><?= e($subscription->plan?->name ?? ucfirst($subscription->plan_code)) ?></td><td><span class="reports-status" data-status="<?= $expired ? 'expired' : 'active' ?>"><?= $expired ? 'Expired' : 'Active' ?></span></td><td><?= e($formatDate($subscription->started_at)) ?></td><td><?= e($formatDate($subscription->expires_at)) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div><?= $subscriptions->links() ?>
    </section>
    <section class="reports-panel subscription-block">
        <h2>Marketplace purchases by fee rate</h2>
        <p class="admin-muted">All paid purchases grouped by the rate recorded at checkout.</p>
        <?php $ratePeak = max([1, ...array_column($rateSummary, 'count')]); ?>
        <div class="charged-purchases fee-breakdown">
            <?php foreach ($rateSummary as $rate => $summary): ?>
                <div class="purchase-month">
                    <strong><?= is_numeric($rate) ? number_format((float) $rate, 2).'%' : 'Unknown' ?></strong>
                    <div class="purchase-track" aria-hidden="true"><i style="width:<?= 100 * $summary['count'] / $ratePeak ?>%"></i></div>
                    <strong><?= number_format($summary['count']) ?> <?= $summary['count'] === 1 ? 'purchase' : 'purchases' ?></strong>
                    <span>RM <?= number_format($summary['fees'], 2) ?> in fees</span>
                </div>
            <?php endforeach; ?>
        </div>
        <details class="monthly-fees">
            <summary>Monthly purchases with a fee</summary>
            <p class="admin-muted">Paid purchases with a fee above RM 0.00 over the last six months.</p>
            <?php $purchasePeak = max(1, max($chargedPurchases)); ?>
            <div class="charged-purchases">
                <?php foreach ($chargedPurchases as $month => $count): ?>
                    <div class="purchase-month">
                        <span><?= e($month) ?></span>
                        <div class="purchase-track" aria-hidden="true"><i style="width:<?= 100 * $count / $purchasePeak ?>%"></i></div>
                        <strong><?= number_format($count) ?> <?= $count === 1 ? 'purchase' : 'purchases' ?></strong>
                        <span>RM <?= number_format($feeTrend[$month], 2) ?> in fees</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </details>
    </section>
    <section class="reports-panel subscription-block">
        <h2 id="buyer-fees">Buyer transaction fees</h2>
        <p class="admin-muted">All paid marketplace purchases with a transaction fee above RM 0.00.</p>
        <div class="subscription-table-wrap">
            <table class="subscription-table buyer-fee-table">
                <thead><tr><th>Paid at</th><th>Buyer</th><th>Seller</th><th>Item</th><th>Rate</th><th>Fee</th><th>Total paid</th><th>Receipt</th></tr></thead>
                <tbody>
                <?php foreach ($buyerPayments as $purchase): ?>
                    <?php $invoice = $purchase->invoice; ?>
                    <tr>
                        <td><?= e($formatDate($purchase->paid_at)) ?></td>
                        <td><?= e($invoice?->buyer_business_name ?: $purchase->buyer?->business_name ?: '—') ?></td>
                        <td><?= e($invoice?->seller_business_name ?: $purchase->seller?->business_name ?: '—') ?></td>
                        <td><?= e($invoice?->item_name ?: '—') ?></td>
                        <td><?= $purchase->platform_fee_rate === null ? '—' : e($purchase->platform_fee_rate).'%' ?></td>
                        <td>RM <?= number_format((float) $purchase->platform_fee_amount, 2) ?></td>
                        <td>RM <?= number_format((float) $purchase->amount, 2) ?></td>
                        <td>
                            <?php if ($invoice): ?>
                                <a class="admin-outline" target="_blank" rel="noopener" href="<?= e(route('admin.subscriptions.marketplace.receipt', $purchase)) ?>" aria-label="View receipt <?= e($invoice->invoice_number) ?>">View</a>
                            <?php else: ?>
                                Unavailable
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($buyerPayments->isEmpty()): ?><tr><td colspan="8">No paid purchases with a transaction fee.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= $buyerPayments->links() ?>
    </section>
    <section class="reports-panel subscription-block">
        <h2>Subscription payment history</h2>
        <form class="subscription-filters" method="get" action="<?= e(route('admin.subscriptions')) ?>">
            <label>Business <input name="business" value="<?= e($filters['business'] ?? '') ?>" placeholder="Search business"></label>
            <label>Plan <select name="plan"><option value="">All</option><?php foreach (['free' => 'Free', 'plus' => 'Plus', 'premium' => 'Premium'] as $code => $label): ?><option value="<?= $code ?>" <?= ($filters['plan'] ?? '') === $code ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
            <label>Status <select name="status"><option value="">All</option><?php foreach (['pending', 'paid', 'failed', 'expired'] as $status): ?><option value="<?= $status ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select></label>
            <label>From <input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></label>
            <label>To <input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></label>
            <button type="submit">Filter</button><a href="<?= e(route('admin.subscriptions')) ?>">Clear</a>
        </form>
        <div class="subscription-table-wrap"><table class="subscription-table subscription-payment-table"><thead><tr><th>Business</th><th>Plan</th><th>Amount</th><th>Paid at</th><th>Expiry</th><th>Term</th><th>Payment</th><th>Receipt</th></tr></thead><tbody>
        <?php foreach ($payments as $payment): ?>
            <tr><td><?= e($payment->business?->business_name ?? 'Deleted business') ?></td><td><?= e($payment->plan?->name ?? ucfirst($payment->plan_code)) ?></td><td>RM <?= number_format((float) $payment->amount, 2) ?></td><td><?= e($formatDate($payment->paid_at)) ?></td><td><?= e($formatDate($payment->billing_ends_at)) ?></td><td><?php if ($payment->billing_ends_at): ?><span class="reports-status" data-status="<?= $payment->billing_ends_at->lte($now) ? 'expired' : 'active' ?>"><?= $payment->billing_ends_at->lte($now) ? 'Expired' : 'Active' ?></span><?php else: ?>-<?php endif; ?></td><td><span class="reports-status" data-status="<?= e($payment->status) ?>"><?= e(ucfirst($payment->status)) ?></span></td><td><?php if ($payment->status === 'paid'): ?><a href="<?= e(route('admin.subscriptions.receipt', $payment)) ?>" target="_blank" rel="noopener">View</a> · <a href="<?= e(route('admin.subscriptions.receipt', [$payment, 'download' => 1])) ?>">Download</a><?php else: ?>-<?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if ($payments->isEmpty()): ?><tr><td colspan="8">No subscription payments match these filters.</td></tr><?php endif; ?>
        </tbody></table></div><?= $payments->links() ?>
    </section>
</main>
</body>
</html>
