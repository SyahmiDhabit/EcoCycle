<?php
/** @var array<string, mixed> $overview */
$inventoryTotal = $overview['inventory_count'];
$reusablePercent = $inventoryTotal > 0 ? round($overview['reusable_count'] / $inventoryTotal * 100) : 0;
$nonReusablePercent = $inventoryTotal > 0 ? round($overview['waste_count'] / $inventoryTotal * 100) : 0;
$chartMaximum = max(1, ...array_merge(array_column($overview['monthly_transactions'], 'sales'), array_column($overview['monthly_transactions'], 'purchases')));
$subscription = $overview['subscription'];
$postingLimit = $subscription?->plan?->monthly_post_limit;
$postingsUsed = $subscription?->used_postings;
$postingPercent = $postingLimit ? min(100, round($postingsUsed / $postingLimit * 100)) : 0;
$statusColours = [
    'completed' => 'green', 'confirmed' => 'blue', 'payment_pending' => 'amber',
    'pending' => 'amber', 'preparing' => 'purple', 'ready_for_collection' => 'teal',
    'in_transit' => 'indigo', 'delivered' => 'teal', 'returned' => 'orange', 'cancelled' => 'red',
];
?>
<section class="workspace-overview" aria-labelledby="workspace-heading">
    <header class="overview-heading">
        <div>
            <span class="overview-eyebrow">BUSINESS WORKSPACE</span>
            <h1 id="workspace-heading">Workspace Overview</h1>
            <p>Track your materials, completed transactions and business activity in one place.</p>
        </div>
        <div class="overview-date"><strong><?= e($companyName) ?></strong><span><?= e(now('Asia/Kuala_Lumpur')->format('d M Y')) ?></span></div>
    </header>

    <div class="overview-bento">
        <div class="overview-kpis">
            <article class="overview-card kpi-card kpi-sales">
                <span class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 17 6-6 4 4 8-10M15 5h6v6"/></svg></span><span class="kpi-label">Total Sales</span>
                <strong class="kpi-value">RM <span data-count="<?= e($overview['sales_rm']) ?>" data-decimals="2"><?= number_format($overview['sales_rm'], 2) ?></span></strong>
                <small>Paid sales</small>
            </article>
            <article class="overview-card kpi-card kpi-inventory">
                <span class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 8v9l9 5 9-5V8M12 13v9"/></svg></span><span class="kpi-label">Total Inventory</span>
                <strong class="kpi-value" data-count="<?= (int) $inventoryTotal ?>"><?= (int) $inventoryTotal ?></strong>
                <small>Material records</small>
            </article>
            <article class="overview-card kpi-card kpi-orders">
                <span class="kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 7h17m-4-4 4 4-4 4M21 17H4m4-4-4 4 4 4"/></svg></span><span class="kpi-label">Total Orders</span>
                <strong class="kpi-value" data-count="<?= (int) $overview['order_count'] ?>"><?= (int) $overview['order_count'] ?></strong>
                <small>Purchases, sales and claims</small>
            </article>
            <article class="overview-card kpi-card kpi-waste">
                <span class="kpi-icon recycle-icon" aria-hidden="true">&#x267B;&#xFE0E;</span><span class="kpi-label">Waste Records</span>
                <strong class="kpi-value" data-count="<?= (int) $overview['waste_count'] ?>"><?= (int) $overview['waste_count'] ?></strong>
                <small>Non-reusable materials</small>
            </article>
        </div>

        <section class="overview-card material-card" aria-labelledby="material-heading">
            <div class="overview-card-heading"><div><span class="overview-eyebrow">MATERIAL MIX</span><h2 id="material-heading">Material Statistics</h2></div><span class="overview-card-symbol" aria-hidden="true">◉</span></div>
            <div class="material-donut <?= $inventoryTotal === 0 ? 'is-empty' : '' ?>" role="img" aria-label="<?= (int) $overview['reusable_count'] ?> reusable materials and <?= (int) $overview['waste_count'] ?> non-reusable materials" style="--reusable-share:<?= $reusablePercent ?>%"><div><strong><?= (int) $inventoryTotal ?></strong><span>Total records</span></div></div>
            <div class="material-legend"><span><i class="legend-reusable"></i>Reusable <strong><?= (int) $overview['reusable_count'] ?> · <?= $reusablePercent ?>%</strong></span><span><i class="legend-waste"></i>Non-reusable <strong><?= (int) $overview['waste_count'] ?> · <?= $nonReusablePercent ?>%</strong></span></div>
        </section>

        <section class="overview-card transactions-card" aria-labelledby="transactions-heading">
            <div class="overview-card-heading"><div><span class="overview-eyebrow">LAST SIX MONTHS</span><h2 id="transactions-heading">Transaction Overview</h2></div><div class="chart-legend"><span><i class="legend-sales"></i>Sales</span><span><i class="legend-purchases"></i>Purchases</span></div></div>
            <div class="transaction-plot">
                <div class="transaction-axis" aria-hidden="true"><span>RM <?= number_format($chartMaximum, 0) ?></span><span>RM <?= number_format($chartMaximum * .75, 0) ?></span><span>RM <?= number_format($chartMaximum * .5, 0) ?></span><span>RM <?= number_format($chartMaximum * .25, 0) ?></span><span>RM 0</span></div>
            <div class="transaction-chart" role="group" aria-label="Monthly completed sales and purchase amounts in Malaysian ringgit">
                <?php foreach ($overview['monthly_transactions'] as $month) { ?>
                    <div class="chart-month">
                        <div class="chart-bars">
                            <?php foreach (['sales' => 'Sales', 'purchases' => 'Purchases'] as $key => $label) { ?>
                                <button type="button" class="chart-series" aria-pressed="false"
                                    aria-label="<?= e($month['label']) ?> · <?= $label ?> RM <?= number_format($month[$key], 2) ?>">
                                    <span class="chart-bar <?= $key ?>-bar" style="--bar-height:<?= round($month[$key] / $chartMaximum * 100) ?>%"></span>
                                </button>
                            <?php } ?>
                        </div>
                        <span class="chart-month-label"><?= e($month['label']) ?></span>
                    </div>
                <?php } ?>
            </div>
            </div>
            <div class="chart-detail" hidden aria-live="polite"></div>
        </section>

        <section class="overview-card order-card" aria-labelledby="orders-heading">
            <div class="overview-card-heading"><div><span class="overview-eyebrow">ORDER FLOW</span><h2 id="orders-heading">Order Status</h2></div></div>
            <?php if ($overview['order_count'] === 0) { ?><p class="overview-empty">No orders yet.</p><?php } else { ?>
                <div class="order-status-list">
                    <?php foreach ($overview['order_statuses'] as $status => $count) { ?>
                        <div class="order-status-row status-<?= $statusColours[$status] ?? 'neutral' ?>"><div><span><?= e(\App\Models\MaterialExchange::DELIVERY_STATUS_LABELS[$status] ?? ucwords(str_replace('_', ' ', $status))) ?></span><strong><?= (int) $count ?></strong></div><div class="status-track"><span style="width:<?= round($count / $overview['order_count'] * 100) ?>%"></span></div></div>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>

        <section class="overview-card subscription-card" aria-labelledby="subscription-heading">
            <div class="overview-card-heading"><div><span class="overview-eyebrow">CURRENT PLAN</span><h2 id="subscription-heading">Subscription Overview</h2></div></div>
            <?php if ($subscription && $subscription->plan) { ?>
                <strong class="plan-name"><?= e($subscription->plan->name) ?></strong>
                <div class="plan-facts"><span>Posting quota <strong><?= $postingLimit === null ? 'Unlimited' : (int) $postingLimit ?></strong></span><span>Postings used <strong><?= (int) $postingsUsed ?></strong></span><span>Remaining <strong><?= $postingLimit === null ? 'Unlimited' : max(0, $postingLimit - $postingsUsed) ?></strong></span></div>
                <?php if ($postingLimit !== null) { ?><div class="subscription-track" role="progressbar" aria-valuenow="<?= (int) $postingsUsed ?>" aria-valuemin="0" aria-valuemax="<?= (int) $postingLimit ?>"><span style="width:<?= $postingPercent ?>%"></span></div><?php } ?>
                <?php if ($subscription->expires_at) { ?><p class="overview-note">Expires <?= e($subscription->expires_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')) ?></p><?php } ?>
            <?php } else { ?><p class="overview-empty">Subscription information is unavailable.</p><?php } ?>
        </section>

        <section class="overview-card activities-card" aria-labelledby="activities-heading">
            <div class="overview-card-heading"><div><span class="overview-eyebrow">LATEST UPDATES</span><h2 id="activities-heading">Recent Activities</h2></div></div>
            <?php if ($overview['activities'] === []) { ?><p class="overview-empty">No recent activity yet.</p><?php } else { ?><ul class="activity-list"><?php foreach ($overview['activities'] as $activity) {
                $activityColour = isset($activity['status']) ? ($statusColours[$activity['status']] ?? 'neutral') : ([
                    'Inventory added' => 'green', 'Material published' => 'teal', 'Waste record updated' => 'orange',
                ][$activity['label']] ?? 'neutral');
                ?><li class="status-<?= $activityColour ?>"><span class="activity-dot" aria-hidden="true"></span><div><strong><?= e($activity['label']) ?></strong><small><?= e($activity['detail']) ?></small><?php if (isset($activity['status'])) { ?><small class="activity-status"><?= e(\App\Models\MaterialExchange::DELIVERY_STATUS_LABELS[$activity['status']] ?? ucwords(str_replace('_', ' ', $activity['status']))) ?></small><?php } ?></div><time datetime="<?= e($activity['at']->toIso8601String()) ?>"><?= e($activity['at']->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i')) ?></time></li><?php } ?></ul><?php } ?>
        </section>

    </div>
</section>
