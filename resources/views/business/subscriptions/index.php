<?php
/** @var \App\Models\User $business */
/** @var \App\Models\BusinessSubscription $subscription */
/** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\SubscriptionPlan> $plans */
/** @var \Illuminate\Pagination\LengthAwarePaginator<\App\Models\SubscriptionPayment> $payments */
$activeNav = 'subscription';
$limit = $subscription->plan->monthly_post_limit;
$remaining = $limit === null ? null : max(0, $limit - $subscription->used_postings);
$inMalaysia = static fn ($date): string => \App\Services\MalaysiaTimeFormatter::dateTime($date);
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Business Subscription — EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <link rel="stylesheet" href="/css/business/subscriptions.css?v=<?= filemtime(public_path('css/business/subscriptions.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page">
<?php include resource_path('views/business/partials/topbar.php'); ?>
<div class="dashboard-layout">
    <?php include resource_path('views/business/partials/sidebar.php'); ?>
    <main class="dashboard-main subscription-page">
        <div class="page-header">
            <div>
                <h1>Business subscription</h1>
                <p>Manage your marketplace posting allowance and monthly plan.</p>
            </div>
        </div>

        <?php if (session('status')): ?><div class="subscription-message success" role="status"><?= e(session('status')) ?></div><?php endif; ?>
        <?php if ($errors->any()): ?><div class="subscription-message error" role="alert"><?= e($errors->first()) ?></div><?php endif; ?>

        <section class="subscription-panel" aria-labelledby="current-plan-title">
            <div class="subscription-panel-heading">
                <div>
                    <p class="subscription-eyebrow">Current plan</p>
                    <h2 id="current-plan-title"><?= e($subscription->plan->name) ?></h2>
                </div>
                <span class="subscription-status">Active</span>
            </div>
            <div class="subscription-summary">
                <div><small>Monthly price</small><strong>RM <?= number_format((float) $subscription->plan->monthly_price, 2) ?></strong></div>
                <div><small>Postings used</small><strong><?= number_format($subscription->used_postings) ?><?= $limit === null ? '' : ' / '.number_format($limit) ?></strong></div>
                <div><small>Remaining</small><strong><?= $remaining === null ? 'Unlimited' : number_format($remaining) ?></strong></div>
                <div><small>Plan started</small><strong><?= e($inMalaysia($subscription->started_at)) ?></strong></div>
                <div><small>Plan expiry</small><strong><?= $subscription->expires_at ? e($inMalaysia($subscription->expires_at)) : 'No expiry' ?></strong></div>
                <div><small>Posting cycle resets</small><strong><?= e($inMalaysia($subscription->cycle_ends_at)) ?></strong></div>
            </div>
            <?php if ($remaining === 0): ?>
                <p class="subscription-limit" role="status">Your posting allowance is used for this cycle. Existing listings remain visible. Choose a higher plan below to publish another material.</p>
            <?php endif; ?>
            <p class="subscription-note">Only a reusable material’s first successful marketplace publication uses one posting. Inventory entries, scans, edits, and republishing the same material do not use another posting.</p>
        </section>

        <section aria-labelledby="plans-title">
            <h2 id="plans-title" class="subscription-section-title">Available plans</h2>
            <div class="subscription-plans">
                <?php foreach ($plans as $plan): ?>
                    <article class="subscription-plan <?= $plan->code === $subscription->plan_code ? 'is-current' : '' ?>">
                        <h3><?= e($plan->name) ?></h3>
                        <p class="subscription-price">RM <?= number_format((float) $plan->monthly_price, 2) ?><span> / month</span></p>
                        <p><?= $plan->monthly_post_limit === null ? 'Unlimited' : number_format($plan->monthly_post_limit) ?> marketplace postings per cycle</p>
                        <?php if ($plan->code === 'free'): ?>
                            <span class="subscription-plan-label"><?= $subscription->plan_code === 'free' ? 'Current plan' : 'Available after paid plan expires' ?></span>
                        <?php elseif (($plan->code === 'plus' && $subscription->plan_code === 'premium')): ?>
                            <span class="subscription-plan-label">Available after Premium expires</span>
                        <?php else: ?>
                            <form action="<?= e(route('business.subscription.checkout', $plan)) ?>" method="post" class="subscription-checkout-form" data-plan-name="<?= e($plan->name) ?>" data-plan-price="<?= e(number_format((float) $plan->monthly_price, 2)) ?>" data-plan-action="<?= $plan->code === $subscription->plan_code ? 'renew' : 'choose' ?>">
                                <?= csrf_field() ?>
                                <button class="subscription-button" type="submit"><?= $plan->code === $subscription->plan_code ? 'Renew for one month' : 'Choose '.e($plan->name) ?></button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="subscription-note">Payments are manual through Stripe. Renewing early extends your paid period without resetting current posting usage. Upgrading carries your current usage into the new plan.</p>
        </section>

        <section class="subscription-panel" aria-labelledby="payment-history-title">
            <h2 id="payment-history-title" class="subscription-section-title">Payment history</h2>
            <div class="subscription-table-scroll">
                <table class="subscription-table">
                    <thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Status</th><th>Billing period</th><th>Receipt</th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?= e($inMalaysia($payment->created_at)) ?></td>
                            <td><?= e($payment->plan?->name ?? ucfirst($payment->plan_code)) ?></td>
                            <td>RM <?= number_format((float) $payment->amount, 2) ?></td>
                            <td><?= e(ucfirst($payment->status)) ?></td>
                            <td><?= $payment->billing_starts_at ? e($inMalaysia($payment->billing_starts_at)).' – '.e($inMalaysia($payment->billing_ends_at)) : '—' ?></td>
                            <td><?php if ($payment->status === 'paid'): ?><a href="<?= e(route('business.subscription.receipt', $payment)) ?>" target="_blank" rel="noopener">View</a> · <a href="<?= e(route('business.subscription.receipt', [$payment, 'download' => 1])) ?>">Download</a><?php else: ?>—<?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($payments->isEmpty()): ?><tr><td colspan="6">No subscription payments yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?= $payments->links() ?>
        </section>
    </main>
</div>
<script>
document.querySelectorAll('.subscription-checkout-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const action = form.dataset.planAction === 'renew' ? 'renew' : 'choose';
        const message = `Please confirm that you want to ${action} the ${form.dataset.planName} plan for RM ${form.dataset.planPrice} for one month. Continue to Stripe Checkout?`;
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
});
</script>
</body>
</html>
