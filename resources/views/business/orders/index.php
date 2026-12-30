<?php

use App\Models\MaterialExchange;
use App\Models\User;
use App\Services\MalaysiaTimeFormatter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;

/** @var User $business */
/** @var LengthAwarePaginator $orders */
/** @var string $currentTab */
/** @var string $selectedDeliveryStatus */
$errors = $errors ?? session('errors', new ViewErrorBag);
$activeNav = $currentTab === 'all' ? 'orders' : $currentTab;
$pageTitle = match ($currentTab) {
    'sales' => 'My Sales',
    'purchases' => 'My Purchases',
    default => 'Order Tracking',
};
$pageDescription = match ($currentTab) {
    'sales' => 'Track orders for materials from your listings.',
    'purchases' => 'Track materials you bought, claimed or borrowed.',
    default => 'Track collection, delivery and returns.',
};
?>
<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .ord-toolbar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
            padding: 0;
            border: 0;
            background: transparent;
            box-shadow: none;
        }
        .ord-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 16px;
            border: 1px solid #a9c3a9;
            border-radius: 999px;
            background: #ffffff;
            color: #18583c;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease, color .18s ease;
        }
        .ord-tab:hover {
            background: #e8f0e7;
            border-color: #18583c;
            transform: translateY(-1px);
        }
        .ord-tab.active { background: #18583c; border-color: #18583c; color: #ffffff; }
        .ord-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 100%;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 700;
            border-radius: 999px;
            text-align: center;
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .ord-status-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .ord-status-progress { background: #e8f0e7; color: #18583c; border: 1px solid #a9c3a9; }
        .ord-status-done { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .ord-status-cancelled { background: #f7e9e5; color: #8b4633; border: 1px solid #d9a596; }
        .ord-status-refunded { background: #e8f0e7; color: #18583c; border: 1px solid #a9c3a9; }
        .ord-type-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border: 1px solid #a9c3a9;
            border-radius: 999px;
            background: #e8f0e7;
            color: #18583c;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .ord-type-badge--free,
        .ord-type-badge--lend {
            border-color: #c5a66b;
            background: #f4ead6;
            color: #382b23;
        }
        .ord-btn-sm {
            min-height: 36px;
            padding: 0 13px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
        }
        .orders-workspace {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
        }
        .orders-workspace .page-header {
            align-items: center;
            flex-wrap: wrap;
            gap: 12px 20px;
            margin-bottom: 22px;
            padding: 0 0 18px;
            border: 0;
            border-bottom: 1px solid #dbe5d8;
        }
        .orders-workspace .page-header h1 {
            color: #18583c;
            font-size: clamp(26px, 3vw, 40px);
            letter-spacing: -.04em;
        }
        .orders-workspace .page-header p {
            max-width: 860px;
            color: #756b60;
            line-height: 1.55;
        }
        .ord-toolbar {
            margin-top: 2px;
        }
        .ord-toolbar form {
            max-width: 100%;
        }
        .ord-toolbar select {
            min-height: 40px;
            padding: 0 36px 0 13px !important;
            border: 1px solid #cbdcc9 !important;
            border-radius: 12px !important;
            background: #f8fafc !important;
            color: #382b23 !important;
            font: 500 12.5px var(--font-main) !important;
            transition: border-color .18s ease, box-shadow .18s ease;
        }
        .ord-toolbar select:focus {
            border-color: #c5a66b !important;
            box-shadow: 0 0 0 3px rgba(197, 166, 107, .18);
            outline: 0;
        }
        .orders-workspace .ord-tab.active {
            background: #18583c;
            border-color: #18583c;
        }
        .orders-workspace :is(.ord-tab, .ord-btn-sm) {
            justify-content: center;
            border-radius: 999px !important;
        }
        .ord-results {
            background: #fff;
            border: 1px solid #dbe5d8;
            border-radius: 18px;
            overflow-x: auto;
        }
        .orders-workspace .ord-results {
            box-shadow: 0 8px 24px rgba(31, 69, 39, .05);
        }
        .orders-workspace .ord-results .directory-table {
            width: 100%;
            min-width: 0;
            table-layout: fixed;
        }
        .orders-workspace .ord-results .directory-table :is(th, td) {
            padding-inline: 10px;
            overflow-wrap: anywhere;
        }
        .orders-workspace .ord-results .directory-table :is(th, td):nth-child(1) { width: 21%; }
        .orders-workspace .ord-results .directory-table :is(th, td):nth-child(2) { width: 15%; }
        .orders-workspace .ord-results .directory-table :is(th, td):nth-child(3) { width: 12%; }
        .orders-workspace .ord-results .directory-table :is(th, td):nth-child(4) { width: 10%; }
        .orders-workspace .ord-results .directory-table :is(th, td):nth-child(5) { width: 10%; }
        .orders-workspace .ord-results .directory-table :is(th, td):nth-child(6) { width: 14%; }
        .orders-workspace .ord-results .directory-table :is(th, td):nth-child(7) { width: 18%; }
        .orders-workspace .ord-results .directory-table th:last-child {
            text-align: right;
        }
        .orders-workspace .ord-btn-sm {
            min-height: 34px;
            padding-inline: 10px;
            font-size: 11px;
        }
        .ord-results .directory-table th {
            background: #eef5eb;
            color: #516556;
        }
        .orders-workspace .ord-action-manage {
            background: #18583c !important;
            border-color: #18583c !important;
            color: #ffffff !important;
        }
        .orders-workspace .ord-action-review,
        .orders-workspace .ord-action-receipt {
            background: #f4ead6 !important;
            border-color: #c5a66b !important;
            color: #382b23 !important;
        }
        .orders-workspace .ord-action-review:hover,
        .orders-workspace .ord-action-receipt:hover {
            background: #ecdfc2 !important;
            border-color: #a98b55 !important;
        }
        .ord-action-group {
            display: inline-flex;
            flex-wrap: nowrap;
            white-space: nowrap;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }
        .orders-workspace .ord-action-group :is(a, button):hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(31, 69, 39, .12);
        }
        .orders-workspace :is(a, select, .ord-results):focus-visible {
            outline: 2px solid #c5a66b;
            outline-offset: 2px;
        }
        .orders-workspace .ord-flash-message,
        .orders-workspace .ord-error-message {
            border-radius: 14px !important;
        }
        .ord-empty-state {
            padding: 48px 24px;
            text-align: center;
        }
        body.business-dashboard-page:has(.orders-workspace),
        body.business-dashboard-page .orders-workspace { background:#eaf1f5; }
        body.business-dashboard-page .orders-workspace { padding-block:clamp(24px, 3vw, 38px) 52px; }
        .orders-workspace :not(svg):not(svg *) { font-family:Manrope, 'DM Sans', sans-serif; }
        body.business-dashboard-page .orders-workspace .ord-toolbar {
            padding:0; background:transparent; border:0;
            border-radius:0; box-shadow:none;
        }
        .orders-workspace .ord-toolbar select {
            min-height:44px; background:#f6faf7 !important; color:#183c30 !important;
            border-color:#cbded4 !important; font-weight:600 !important;
        }
        body.business-dashboard-page .orders-workspace .ord-results {
            border:1px solid #dce9e1; border-radius:24px !important;
            background:#fff; box-shadow:0 12px 32px rgb(30 76 57 / 9%);
        }
        body.business-dashboard-page .orders-workspace .ord-results .directory-table {
            min-width:900px; table-layout:auto; border-collapse:collapse;
        }
        body.business-dashboard-page .orders-workspace .ord-results .directory-table :is(th,td) {
            padding:16px; vertical-align:middle; border-bottom:1px solid #dce9e1;
        }
        body.business-dashboard-page .orders-workspace .ord-results .directory-table :is(th,td):last-child {
            width:1%; white-space:nowrap;
        }
        body.business-dashboard-page .orders-workspace .ord-results .directory-table th {
            background:#e5f0df; color:#315c46; font-size:11px; font-weight:800;
            text-transform:uppercase; letter-spacing:.06em;
        }
        body.business-dashboard-page .orders-workspace .ord-results .directory-table td { color:#183c30; font-size:13px; }
        body.business-dashboard-page .orders-workspace .ord-results tbody tr { background:#fff; }
        body.business-dashboard-page .orders-workspace .ord-results tbody tr:nth-child(even) { background:#f2f7f3; }
        body.business-dashboard-page .orders-workspace .ord-results tbody tr:hover { background:#e5f0df; }
        body.business-dashboard-page .orders-workspace :is(.ord-tab,.ord-btn-sm,.ord-badge,.ord-type-badge) { border-radius:999px !important; }
        .orders-workspace .ord-tab { min-height:42px; padding-inline:20px; }
        .orders-workspace .ord-btn-sm { min-height:38px; padding-inline:14px; font-size:12px; }
        .orders-workspace .ord-action-receipt { background:#e5f0df !important; border-color:#b9d6c2 !important; color:#18583c !important; }
        html[data-theme="dark"] body.business-dashboard-page .orders-workspace { background:#252d32 !important; }
        html[data-theme="dark"] body.business-dashboard-page .orders-workspace :is(.ord-toolbar,.ord-results,.ord-results tbody tr) { background:#303b40; border-color:#53615d; }
        html[data-theme="dark"] body.business-dashboard-page .orders-workspace .ord-results tbody tr:nth-child(even),
        html[data-theme="dark"] body.business-dashboard-page .orders-workspace .ord-results .directory-table th { background:#39474a; }
        html[data-theme="dark"] body.business-dashboard-page .orders-workspace .ord-results .directory-table :is(th,td) { color:#dce9e0; border-color:#53615d; }
        html[data-theme="dark"] body.business-dashboard-page .orders-workspace .ord-results .directory-table :is(td strong,td span) { color:#dce9e0 !important; }
        html[data-theme="dark"] body.business-dashboard-page .orders-workspace .page-header :is(h1,p) { color:#dce9e0; }
        @media (max-width: 640px) {
            .orders-workspace .page-header {
                margin-bottom: 18px;
            }
            .orders-workspace .page-header > div:last-child {
                width: 100%;
            }
            .orders-workspace .page-header > div:last-child .ord-tab {
                flex: 1 1 auto;
            }
            .ord-toolbar {
                justify-content: flex-start;
            }
            .ord-toolbar form,
            .ord-toolbar select {
                width: 100%;
            }
        }
        .orders-workspace .orders-pagination { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; padding:16px 20px; color:var(--text-secondary); font-size:13px; }
        .orders-workspace .orders-pagination-links { display:flex; align-items:center; flex-wrap:wrap; gap:6px; }
        .orders-workspace .orders-page-link { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-width:36px; min-height:36px; padding:6px 10px; border:1px solid var(--card-border,#d4dfd2); border-radius:10px; color:var(--text-primary); background:var(--surface-white,#fff); text-decoration:none; }
        .orders-workspace .orders-page-link[aria-current="page"] { background:var(--brand-green,#176b40); color:#fff; border-color:var(--brand-green,#176b40); }
        .orders-workspace .orders-page-link[aria-disabled="true"] { opacity:.55; }
        .orders-workspace .orders-page-link svg { width:16px; height:16px; flex:none; }
    </style>
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page">
    <?php include resource_path('views/business/partials/topbar.php'); ?>

    <div class="dashboard-layout">
        <?php include resource_path('views/business/partials/sidebar.php'); ?>

        <main class="dashboard-main-content orders-workspace">
            <header class="page-header">
                <div class="section-header-title">
                    <h1><?= e($pageTitle) ?></h1>
                    <p><?= e($pageDescription) ?></p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="<?= e(route('business.reviews.index', ['tab' => $currentTab === 'sales' ? 'received' : 'submitted'])) ?>" class="ord-tab"><?= $currentTab === 'sales' ? 'Received Reviews' : 'Given Reviews' ?></a>
                    <a href="<?= route('business.marketplace') ?>" class="ord-tab active">Browse Marketplace</a>
                </div>
            </header>

            <?php if (session('status')) { ?>
                <div class="ord-flash-message" style="background:#eef6ed;border:1px solid #b9dec0;border-left:3px solid #176b40;color:#143825;padding:12px 16px;font-size:13px;margin-bottom:18px;font-weight:600;">
                    <?= e(session('status')) ?>
                </div>
            <?php } ?>

            <?php if ($errors->any()) { ?>
                <div class="ord-error-message" style="background:#fff5f4;border:1px solid #fed7d2;border-left:3px solid #b91c1c;color:#b91c1c;padding:12px 16px;font-size:13px;margin-bottom:18px;font-weight:600;">
                    <?= e($errors->first()) ?>
                </div>
            <?php } ?>

            <div class="ord-toolbar">
                <form method="GET" action="<?= route('business.orders.index') ?>" style="display:flex;gap:8px;align-items:center;margin:0;">
                    <input type="hidden" name="tab" value="<?= e($currentTab) ?>">
                    <select aria-label="Delivery status" name="delivery_status" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:0;font-size:12.5px;background:#ffffff;color:#0f172a;">
                        <option value="">All Delivery Statuses</option>
                        <?php foreach (MaterialExchange::DELIVERY_STATUS_LABELS as $statusKey => $statusText) { ?>
                            <option value="<?= e($statusKey) ?>" <?= $selectedDeliveryStatus === $statusKey ? 'selected' : '' ?>><?= e($statusText) ?></option>
                        <?php } ?>
                    </select>
                </form>
            </div>

            <div class="ord-results" role="region" aria-label="Orders" tabindex="0">
                <?php if ($orders->isNotEmpty()) { ?>
                    <table class="directory-table" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th>Order Ref &amp; Item</th>
                                <th>Role &amp; Partner</th>
                                <th>Type &amp; Qty</th>
                                <th>Total (RM)</th>
                                <th>Payment</th>
                                <th>Delivery Status</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order) {
                                $isSeller = $order->provider_business_id === $business->id;
                                $itemTitle = $order->item_name ?: ($order->item?->name ?: ($order->item?->title ?: 'Material #'.$order->item_id));
                                $sellerName = $order->seller_business_name ?: ($order->provider?->business_name ?: 'Seller');
                                $buyerName = $order->buyer_business_name ?: ($order->requester?->business_name ?: 'Buyer');
                                $qtyFormatted = rtrim(rtrim(number_format((float) $order->quantity, 2, '.', ''), '0'), '.').' '.$order->unit;
                                $delStatus = $order->delivery_status ?: 'payment_pending';
                                $delBadgeClass = match ($delStatus) {
                                    'delivered', 'completed', 'returned' => 'ord-status-done',
                                    'confirmed', 'preparing', 'ready_for_collection', 'in_transit' => 'ord-status-progress',
                                    'cancelled' => 'ord-status-cancelled',
                                    default => 'ord-status-pending',
                                };
                                $paymentStatus = $order->normalizedPaymentStatus();
                                $paymentBadgeClass = match ($paymentStatus) {
                                    'paid' => 'ord-status-done',
                                    'free' => 'ord-status-progress',
                                    'failed', 'cancelled' => 'ord-status-cancelled',
                                    'refunded' => 'ord-status-refunded',
                                    default => 'ord-status-pending',
                                };
                                $typeBadgeClass = match ($order->resolvedListingType()) {
                                    'free' => 'ord-type-badge--free',
                                    'lend' => 'ord-type-badge--lend',
                                    default => 'ord-type-badge--sell',
                                };
                                $isNoPay = in_array($order->resolvedListingType(), ['free', 'lend'], true);
                                ?>
                                <tr>
                                    <td>
                                        <strong style="color:#143825;display:block;"><?= e($itemTitle) ?></strong>
                                        <span style="font-size:11px;color:#64748b;font-family:monospace;"><?= e($order->resolvedOrderReference()) ?> &middot; <?= $order->created_at ? e(MalaysiaTimeFormatter::date($order->created_at)) : '' ?></span>
                                    </td>
                                    <td style="font-size:12.5px;color:#334155;">
                                        <strong><?= $isSeller ? 'Seller' : 'Buyer' ?></strong>
                                        <span style="display:block;font-size:11.5px;color:#64748b;"><?= $isSeller ? 'Buyer: '.e($buyerName) : 'Seller: '.e($sellerName) ?></span>
                                    </td>
                                    <td style="font-size:12.5px;">
                                        <span class="ord-type-badge <?= $typeBadgeClass ?>"><?= e($order->listingTypeLabel()) ?></span>
                                        <span><?= e($qtyFormatted) ?></span>
                                    </td>
                                    <td style="font-weight:700;color:#143825;white-space:nowrap;">
                                        RM <?= number_format($isNoPay ? 0.00 : ((! $isSeller && $order->payment) ? (float) $order->payment->amount : (float) $order->total_price), 2) ?>
                                    </td>
                                    <td>
                                        <span class="ord-badge <?= $paymentBadgeClass ?>">
                                            <?= e($order->paymentStatusLabel()) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="ord-badge <?= $delBadgeClass ?>">
                                            <?= e($order->deliveryStatusLabel()) ?>
                                        </span>
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="ord-action-group">
                                            <a href="<?= route('business.orders.show', $order) ?>" class="ord-btn-sm ord-action-manage" style="background:#176b40;border:1px solid #176b40;color:#ffffff;">
                                                <?= $isSeller ? 'Manage Order' : 'Track Order' ?>
                                            </a>
                                            <?php if (! $isSeller && $order->isReviewable() && ! $order->review) { ?>
                                                <a href="<?= route('business.reviews.index', ['tab' => 'eligible']) ?>" class="ord-btn-sm ord-action-review" style="background:#fef3c7;border:1px solid #f59e0b;color:#92400e;">
                                                    Leave Review
                                                </a>
                                            <?php } ?>
                                            <?php if ($order->invoice) { ?>
                                                <a href="<?= route('business.invoices.show', $order->invoice) ?>" class="ord-btn-sm ord-action-receipt" style="background:#ffffff;border:1px solid #cbd5e1;color:#334155;">
                                                    Receipt
                                                </a>
                                            <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>

                    <div style="padding:14px 18px;">
                        <?= $orders->links('business.orders.pagination')?->toHtml() ?>
                    </div>
                <?php } else { ?>
                    <div class="ord-empty-state">
                        <h4 style="margin:0 0 6px;color:#143825;font-size:16px;">No Orders Found</h4>
                        <p style="margin:0 0 18px;color:#64748b;font-size:13px;">
                            Once you purchase, claim, borrow, or sell materials on the Marketplace, you can track fulfillment and delivery here.
                        </p>
                        <a href="<?= route('business.marketplace') ?>" class="ord-tab active">Browse Marketplace</a>
                    </div>
                <?php } ?>
            </div>
        </main>
    </div>
</body>
</html>
