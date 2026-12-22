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
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
    <link rel="stylesheet" href="/css/admin/workspace-theme.css?v=<?= filemtime(public_path("css/admin/workspace-theme.css")) ?>">
</head>
<body class="admin-page">
<?php include resource_path('views/admin/workspace-header.php'); ?>
<main class="admin-content admin-workspace admin-subscriptions">
    <?php include resource_path('views/admin/back-link.php'); ?>
    <header class="admin-title admin-page-heading"><div><h1>Subscriptions</h1><p class="admin-muted">Verified subscription revenue, plans and payment history.</p></div></header>
    <div class="subscription-stat-grid">
        <section class="reports-panel subscription-stat"><span>Platform transaction fee revenue</span><strong>RM <?= number_format($platformFeeRevenue, 2) ?></strong></section>
        <section class="reports-panel subscription-stat"><span>Platform fees this month</span><strong>RM <?= number_format($monthlyPlatformFeeRevenue, 2) ?></strong></section>
        <?php foreach (['Total subscription revenue' => 'RM '.number_format($totalRevenue, 2), 'This month' => 'RM '.number_format($monthlyRevenue, 2), 'Active paid subscriptions' => number_format($activePaid), 'Expired paid periods' => number_format($expiredPaidPeriods), 'Free businesses' => number_format($planCounts['free'] ?? 0), 'Plus businesses' => number_format($planCounts['plus'] ?? 0), 'Premium businesses' => number_format($planCounts['premium'] ?? 0)] as $label => $value): ?>
            <section class="reports-panel subscription-stat"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></section>
        <?php endforeach; ?>
    </div>
    <section class="reports-panel subscription-block">
        <h2>Transaction fee rates</h2>
        <p class="admin-muted">Rates apply to new checkout sessions. Existing payments retain their recorded rate and amount.</p>
        <?php if (session('status')): ?><p role="status"><?= e(session('status')) ?></p><?php endif; ?>
        <div class="subscription-filters">
            <?php foreach ($feePlans as $plan): ?>
                <form method="post" action="<?= e(route('admin.subscriptions.fee.update', $plan)) ?>" class="subscription-filters">
                    <?= csrf_field() ?><?= method_field('PATCH') ?>
                    <label><?= e($plan->name) ?> fee (%) <input type="number" name="transaction_fee_rate" min="0" max="100" step="0.01" required value="<?= e($plan->transaction_fee_rate) ?>"></label>
                    <button type="submit">Save</button>
                </form>
            <?php endforeach; ?>
        </div>
    </section>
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
        <h2>Subscription payment history</h2>
        <form class="subscription-filters" method="get" action="<?= e(route('admin.subscriptions')) ?>">
            <label>Business <input name="business" value="<?= e($filters['business'] ?? '') ?>" placeholder="Search business"></label>
            <label>Plan <select name="plan"><option value="">All</option><?php foreach (['free' => 'Free', 'plus' => 'Plus', 'premium' => 'Premium'] as $code => $label): ?><option value="<?= $code ?>" <?= ($filters['plan'] ?? '') === $code ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
            <label>Status <select name="status"><option value="">All</option><?php foreach (['pending', 'paid', 'failed', 'expired'] as $status): ?><option value="<?= $status ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select></label>
            <label>From <input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></label>
            <label>To <input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></label>
            <button type="submit">Filter</button><a href="<?= e(route('admin.subscriptions')) ?>">Clear</a>
        </form>
        <div class="subscription-table-wrap"><table class="subscription-table"><thead><tr><th>Business</th><th>Plan</th><th>Amount</th><th>Paid at</th><th>Expiry</th><th>Term</th><th>Payment</th><th>Receipt</th></tr></thead><tbody>
        <?php foreach ($payments as $payment): ?>
            <tr><td><?= e($payment->business?->business_name ?? 'Deleted business') ?></td><td><?= e($payment->plan?->name ?? ucfirst($payment->plan_code)) ?></td><td>RM <?= number_format((float) $payment->amount, 2) ?></td><td><?= e($formatDate($payment->paid_at)) ?></td><td><?= e($formatDate($payment->billing_ends_at)) ?></td><td><?php if ($payment->billing_ends_at): ?><span class="reports-status" data-status="<?= $payment->billing_ends_at->lte($now) ? 'expired' : 'active' ?>"><?= $payment->billing_ends_at->lte($now) ? 'Expired' : 'Active' ?></span><?php else: ?>-<?php endif; ?></td><td><span class="reports-status" data-status="<?= e($payment->status) ?>"><?= e(ucfirst($payment->status)) ?></span></td><td><?php if ($payment->status === 'paid'): ?><a href="<?= e(route('admin.subscriptions.receipt', $payment)) ?>" target="_blank" rel="noopener">View</a> · <a href="<?= e(route('admin.subscriptions.receipt', [$payment, 'download' => 1])) ?>">Download</a><?php else: ?>-<?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if ($payments->isEmpty()): ?><tr><td colspan="8">No subscription payments match these filters.</td></tr><?php endif; ?>
        </tbody></table></div><?= $payments->links() ?>
    </section>
</main>
</body>
</html>
