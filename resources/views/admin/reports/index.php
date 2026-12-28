<?php

/** @var array<string, mixed> $metrics */
/** @var \Illuminate\Pagination\LengthAwarePaginator $orders */
$periodLabels = ['day' => 'Today', 'week' => 'This week', 'month' => 'This month', 'quarter' => 'Last 3 months', 'year' => 'This year', 'custom' => 'Custom dates'];
$formatQuantity = static fn (int $value): string => number_format($value / 100, 2);
$chartTitles = ['statuses' => 'Order status', 'categories' => 'Material categories', 'waste' => 'Waste record status'];
$hasTransactionActivity = array_sum($charts['trend']['orders']) > 0 || array_sum($charts['trend']['paid']) > 0;
$chartEmptyMessages = ['statuses' => 'No order activity for this period.', 'categories' => 'No material records for this period.', 'waste' => 'No waste records for this period.'];
$selectedCompany = empty($filters['business_id']) ? null : $businessOptions->firstWhere('id', (int) $filters['business_id']);
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme-scope="admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports &amp; Analytics - EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/admin/review.css?v=<?= filemtime(public_path('css/admin/review.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <link rel="stylesheet" href="/css/admin/reports.css?v=<?= filemtime(public_path('css/admin/reports.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
    <link rel="stylesheet" href="/css/admin/workspace-theme.css?v=<?= filemtime(public_path("css/admin/workspace-theme.css")) ?>">
</head>
<body class="admin-page">
<?php include resource_path('views/admin/workspace-header.php'); ?>
<main class="admin-content admin-workspace admin-reports">
    <header class="admin-title admin-page-heading">
        <div>
            <h1>Reports &amp; Analytics</h1>
            <p class="admin-muted">A clear view of business activity, material exchanges and waste records.</p>
        </div>
        <div class="reports-filter-actions">
            <a class="admin-primary inventory-link" href="<?= e(route('admin.reports.pdf', collect($filters)->except('page')->all())) ?>" target="_blank" rel="noopener">Download PDF</a>
            <button type="button" class="admin-outline reports-print" id="report-print">Print this page</button>
        </div>
    </header>

    <section class="reports-panel reports-filters-panel" aria-labelledby="report-filter-title">
        <div class="reports-section-heading">
            <h2 id="report-filter-title">Report filters</h2>
            <span class="reports-range"><?= e(\App\Services\MalaysiaTimeFormatter::date($start)) ?> – <?= e(\App\Services\MalaysiaTimeFormatter::date($end)) ?></span>
        </div>
        <?php if ($filterErrors->isNotEmpty()) { ?>
            <div class="admin-alert" role="alert">
                <strong>Filters were invalid. Showing this month for all companies.</strong>
                <ul><?php foreach ($filterErrors->all() as $error) { ?><li><?= e($error) ?></li><?php } ?></ul>
            </div>
        <?php } ?>
        <form method="GET" action="<?= e(route('admin.reports')) ?>" class="reports-filters">
            <label>Period
                <select name="period" id="report-period">
                    <?php foreach ($periodLabels as $key => $label) { ?><option value="<?= e($key) ?>"<?= $filters['period'] === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php } ?>
                </select>
            </label>
            <label>From
                <input type="date" name="from" id="report-from" value="<?= e($start->toDateString()) ?>" min="1900-01-01"<?= $filters['period'] !== 'custom' ? ' disabled' : '' ?> required>
            </label>
            <label>To
                <input type="date" name="to" id="report-to" value="<?= e($end->toDateString()) ?>" max="9998-12-31"<?= $filters['period'] !== 'custom' ? ' disabled' : '' ?> required>
            </label>
            <label>Company
                <select name="business_id">
                    <option value="">All companies</option>
                    <?php foreach ($businessOptions as $company) { ?><option value="<?= $company->id ?>"<?= (string) ($filters['business_id'] ?? '') === (string) $company->id ? ' selected' : '' ?>><?= e($company->business_name ?: $company->name) ?></option><?php } ?>
                </select>
            </label>
            <label>Order status
                <select name="order_status">
                    <option value="">All order statuses</option>
                    <?php foreach ($orderStatuses as $key => $label) { ?><option value="<?= e($key) ?>"<?= ($filters['order_status'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php } ?>
                </select>
            </label>
            <label>Payment status
                <select name="payment_status">
                    <option value="">All payment statuses</option>
                    <?php foreach ($paymentStatuses as $status) { ?><option value="<?= e($status) ?>"<?= ($filters['payment_status'] ?? '') === $status ? ' selected' : '' ?>><?= e(\App\Services\AdminReportDisplay::paymentFilterLabel($status)) ?></option><?php } ?>
                </select>
            </label>
            <div class="reports-filter-actions">
                <button type="submit" class="admin-primary">Apply filters</button>
                <a href="<?= e(route('admin.reports')) ?>" class="admin-outline">Reset</a>
            </div>
        </form>
        <p class="reports-help">Company includes both buyer and seller activity. Status filters apply to orders and payments only. Free / Borrow includes no-charge claims and borrowing. Dates use <?= e(config('app.timezone')) ?>.</p>
        <p class="reports-print-filters">Company: <?= e($selectedCompany ? ($selectedCompany->business_name ?: $selectedCompany->name) : 'All companies') ?> | Order status: <?= e(isset($filters['order_status']) ? \App\Models\MaterialExchange::formatDeliveryStatus($filters['order_status']) : 'All statuses') ?> | Payment status: <?= e(isset($filters['payment_status']) ? \App\Services\AdminReportDisplay::paymentFilterLabel($filters['payment_status']) : 'All statuses') ?></p>
    </section>

    <section class="reports-overview" aria-label="Overview">
        <article class="reports-metric">
            <span class="reports-metric-label">New companies</span><strong><?= number_format($metrics['businesses']) ?></strong>
            <p>Registered in this period</p>
            <div class="reports-metric-tags"><?php foreach ($businessStatuses as $status => $count) { ?><span class="reports-status" data-status="<?= e($status) ?>"><?= e(ucfirst($status)) ?> <?= (int) $count ?></span><?php } ?></div>
        </article>
        <article class="reports-metric">
            <span class="reports-metric-label">Orders created</span><strong><?= number_format($metrics['orders']) ?></strong>
            <p>Unique material exchanges</p>
        </article>
        <article class="reports-metric">
            <span class="reports-metric-label">Paid transactions</span><strong><?= number_format($metrics['paidTransactions']) ?></strong>
            <p>Payments recorded in this period</p>
        </article>
        <article class="reports-metric reports-metric-financial">
            <span class="reports-metric-label">Paid trading value</span>
            <?php if ($metrics['paidByCurrency'] === []) { ?><strong>RM 0.00</strong><p>No paid transactions in this period</p><?php } ?>
            <?php foreach ($metrics['paidByCurrency'] as $currency => $amount) { ?><strong><small><?= e(\App\Services\AdminReportDisplay::currencyLabel($currency)) ?></small> <?= $formatQuantity($amount) ?></strong><?php } ?>
            <p>Recorded payment value · not platform profit</p>
        </article>
        <article class="reports-metric">
            <span class="reports-metric-label">Material records</span><strong><?= number_format($metrics['items']) ?></strong>
            <p>Created in this period · counted once</p>
        </article>
    </section>
    <p class="reports-help reports-basis">Orders and materials use their creation date; payments use the payment's <code>paid_at</code>; waste uses <code>recorded_at</code>. Company statuses are current. Free, lending, cancelled and refunded orders are excluded from paid trading value. Each order is counted once; invoices are not added to payments.</p>
    <?php if ($metrics['missingPayments'] > 0) { ?><div class="reports-warning" role="status"><?= $metrics['missingPayments'] ?> order(s) marked paid have no usable paid payment record, payment date or currency and are excluded from trading value.</div><?php } ?>

    <section class="reports-charts" aria-label="Activity charts">
        <article class="reports-panel reports-trend">
            <div class="reports-section-heading"><h2>Transaction activity</h2><span class="reports-tag">By <?= e($trendInterval) ?></span></div>
            <p class="reports-help">Orders created and payments recorded in the selected period. A payment may relate to an earlier order.</p>
            <div class="reports-chart" hidden><canvas id="report-chart-trend" role="img" aria-label="Orders created and paid transactions over time"></canvas></div>
            <div class="reports-chart-fallback" data-fallback="trend">
                <?php if (! $hasTransactionActivity) { ?>
                    <p class="reports-empty" role="status">No transaction activity for this period</p>
                <?php } else { ?>
                <table class="reports-table" id="report-activity-data"><caption class="visually-hidden">Transaction activity by <?= e($trendInterval) ?></caption><thead><tr><th scope="col">Period</th><th scope="col">Orders created</th><th scope="col">Paid transactions</th></tr></thead><tbody>
                <?php foreach ($charts['trend']['labels'] as $index => $label) { ?>
                    <?php if ($charts['trend']['orders'][$index] === 0 && $charts['trend']['paid'][$index] === 0) { continue; } ?>
                    <tr><th scope="row"><?= e($label) ?></th><td><?= $charts['trend']['orders'][$index] ?></td><td><?= $charts['trend']['paid'][$index] ?></td></tr>
                <?php } ?>
                </tbody></table>
                <?php } ?>
            </div>
        </article>
        <?php foreach ($chartTitles as $key => $title) { ?>
            <article class="reports-panel">
                <div class="reports-section-heading"><h2><?= e($title) ?></h2><span class="reports-tag">Record count</span></div>
                <p class="reports-help"><?= $key === 'statuses' ? 'Current status of orders created in this period.' : ($key === 'categories' ? 'Material records created in this period, including inventory and listings.' : 'Current status of waste recorded in this period; quantities appear separately below.') ?></p>
                <div class="reports-chart" hidden><canvas id="report-chart-<?= e($key) ?>" role="img" aria-label="<?= e($title) ?> by record count"></canvas></div>
                <div class="reports-chart-fallback" data-fallback="<?= e($key) ?>">
                    <?php if (array_sum($charts[$key]) <= 0) { ?><p class="reports-empty" role="status"><?= e($chartEmptyMessages[$key]) ?></p><?php } else { ?>
                        <table class="reports-table"><caption class="visually-hidden"><?= e($title) ?></caption><thead><tr><th scope="col">Category</th><th scope="col">Records</th></tr></thead><tbody><?php foreach ($charts[$key] as $label => $count) { ?><tr><th scope="row"><?= e($label) ?></th><td><?= $count ?></td></tr><?php } ?></tbody></table>
                    <?php } ?>
                </div>
            </article>
        <?php } ?>
    </section>

    <section class="reports-panel" aria-labelledby="report-waste-title">
        <div class="reports-section-heading"><h2 id="report-waste-title">Waste quantities</h2><span class="reports-tag">Separated by unit</span></div>
        <p class="reports-help">Recycled / composted is based on the current recorded status. Units are preserved and never added together.</p>
        <div class="reports-table-scroll"><table class="reports-table reports-waste-table">
            <caption class="visually-hidden">Waste recorded during the selected period, grouped by unit</caption>
            <thead><tr><th scope="col">Unit</th><th scope="col">Records</th><th scope="col">Recorded quantity</th><th scope="col">Recycled / composted quantity</th></tr></thead>
            <tbody><?php foreach ($wasteByUnit as $unit => $totals) { ?><tr><th scope="row"><?= e($unit) ?></th><td><?= $totals['records'] ?></td><td><?= $formatQuantity($totals['quantity']) ?></td><td><?= $formatQuantity($totals['finalized']) ?></td></tr><?php } ?>
            <?php if ($wasteByUnit === []) { ?><tr><td colspan="4" class="reports-empty">No waste records match these filters.</td></tr><?php } ?></tbody>
        </table></div>
    </section>

    <section class="reports-panel reports-traded-panel" aria-labelledby="report-traded-title">
        <div class="reports-section-heading"><h2 id="report-traded-title">Most Traded Materials</h2><span class="reports-tag">Top 10 by completed exchanges</span></div>
        <p class="reports-help">Material listings from orders created in this period: fulfilled exchanges only. Purchases require a valid paid payment record; fulfilled free and lending exchanges are included. Quantities stay separate by unit.</p>
        <div class="reports-table-scroll"><table class="reports-table" id="report-traded-materials">
            <caption class="visually-hidden">Completed exchanges by material listing and unit</caption>
            <thead><tr><th scope="col">Material listing</th><th scope="col">Transactions</th><th scope="col">Quantity</th><th scope="col">Unit</th></tr></thead>
            <tbody><?php foreach ($mostTradedMaterials as $material) { ?>
                <tr><th scope="row"><?= e($material['material']) ?><?php if ($material['item_id']) { ?><small>Listing #<?= (int) $material['item_id'] ?></small><?php } ?></th>
                    <td><?= number_format($material['transactions']) ?></td><td><?= $formatQuantity($material['quantity']) ?></td><td><?= e($material['unit']) ?></td></tr>
            <?php } ?>
            <?php if ($mostTradedMaterials === []) { ?><tr><td colspan="4" class="reports-empty" role="status">No completed trades match this period and filters.</td></tr><?php } ?></tbody>
        </table></div>
    </section>

    <section class="reports-panel" aria-labelledby="report-orders-title">
        <div class="reports-section-heading"><h2 id="report-orders-title">Orders report</h2><span class="reports-tag"><?= number_format($orders->total()) ?> orders</span></div>
        <p class="reports-help">Orders created within the selected dates. Order totals below are not an additional financial total. Download PDF includes all <?= number_format($orders->total()) ?> matching orders.</p>
        <p class="reports-print-note">Orders table: page <?= $orders->currentPage() ?> of <?= $orders->lastPage() ?>; <?= $orders->count() ?> of <?= $orders->total() ?> matching orders. Summary totals cover all matching records.</p>
        <div class="reports-table-scroll"><table class="reports-table reports-orders-table">
            <caption class="visually-hidden">Material exchange orders matching the report filters</caption>
            <thead><tr><th scope="col">Order / created</th><th scope="col">Material</th><th scope="col">Seller / buyer</th><th scope="col">Quantity</th><th scope="col">Order total</th><th scope="col">Order status</th><th scope="col">Payment</th><th scope="col">Receipt</th></tr></thead>
            <tbody><?php foreach ($orders as $order) { ?>
                <tr>
                    <th scope="row"><?= e($order->resolvedOrderReference()) ?><small><?= e(\App\Services\MalaysiaTimeFormatter::dateTime($order->created_at)) ?></small></th>
                    <td><?= e($order->item_name ?: $order->item?->name ?: 'Unavailable material') ?><small><?= e($order->listingTypeLabel()) ?></small></td>
                    <td><?= e($order->seller_business_name ?: $order->provider?->business_name ?: 'Unavailable seller') ?><small>Buyer: <?= e($order->buyer_business_name ?: $order->requester?->business_name ?: 'Unavailable buyer') ?></small></td>
                    <td class="reports-nowrap"><?= e($order->quantity) ?> <?= e($order->unit) ?></td>
                    <td class="reports-nowrap"><?= e(\App\Services\AdminReportDisplay::orderTotal($order)) ?></td>
                    <td><span class="reports-status" data-status="<?= e(\App\Services\AdminReportDisplay::orderStatusKey($order)) ?>"><?= e($order->deliveryStatusLabel()) ?></span></td>
                    <td><span class="reports-status" data-status="<?= e($order->normalizedPaymentStatus()) ?>"><?= e($order->paymentStatusLabel()) ?></span><small><?= e(\App\Services\MalaysiaTimeFormatter::dateTime($order->payment?->paid_at)) ?></small></td>
                    <td>
                        <?php if ($receipt = $order->invoice) { ?>
                            <button type="button" class="reports-receipt-link" aria-haspopup="dialog" aria-label="View receipt <?= e($receipt->invoice_number) ?>" onclick="this.nextElementSibling.showModal()"><?= e($receipt->invoice_number) ?></button>
                            <dialog class="reports-receipt" aria-labelledby="receipt-title-<?= (int) $receipt->id ?>">
                                <h2 id="receipt-title-<?= (int) $receipt->id ?>">Receipt <?= e($receipt->invoice_number) ?></h2>
                                <p><?= e($order->resolvedOrderReference()) ?> · <?= e(\App\Services\MalaysiaTimeFormatter::dateTime($receipt->issued_at)) ?></p>
                                <dl>
                                    <?php foreach ([
                                        'Seller' => $receipt->seller_business_name,
                                        'Buyer' => $receipt->buyer_business_name,
                                        'Material' => $receipt->item_name,
                                        'Quantity' => $receipt->formattedQuantity(),
                                        'Unit price' => $receipt->formattedUnitPrice(),
                                        'Platform fee' => 'RM '.number_format((float) $receipt->platform_fee_amount, 2),
                                        'Total' => $receipt->formattedTotal(),
                                        'Payment status' => $receipt->statusLabel(),
                                        'Payment reference' => $receipt->payment_reference,
                                    ] as $label => $value) { ?>
                                        <dt><?= e($label) ?></dt><dd><?= e($value ?: '—') ?></dd>
                                    <?php } ?>
                                </dl>
                                <form method="dialog"><button type="submit" class="admin-primary">Close</button></form>
                            </dialog>
                        <?php } else { ?>—<?php } ?>
                    </td>
                </tr>
            <?php } ?>
            <?php if ($orders->isEmpty()) { ?><tr><td colspan="8" class="reports-empty">No orders match these filters. Try another period or company.</td></tr><?php } ?></tbody>
        </table></div>
        <?php if ($orders->hasPages()) { ?>
            <nav class="reports-pagination" aria-label="Orders report pages">
                <span>Page <?= $orders->currentPage() ?> of <?= $orders->lastPage() ?></span>
                <div><?php if ($orders->previousPageUrl()) { ?><a class="admin-outline" href="<?= e($orders->previousPageUrl()) ?>">Previous</a><?php } ?><?php if ($orders->nextPageUrl()) { ?><a class="admin-outline" href="<?= e($orders->nextPageUrl()) ?>">Next</a><?php } ?></div>
            </nav>
        <?php } ?>
    </section>
</main>
<script type="application/json" id="admin-report-data"><?= json_encode($charts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.js" defer></script>
<script src="/js/admin/reports.js?v=<?= filemtime(public_path('js/admin/reports.js')) ?>" defer></script>
</body>
</html>
