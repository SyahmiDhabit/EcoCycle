<?php
/** @var \App\Models\User $business */
/** @var \App\Models\MaterialExchange $exchange */
/** @var bool $isSeller */
/** @var bool $isBuyer */
/** @var string $sellerAddress */
/** @var string $pickupAddress */
/** @var array<int, string> $allowedSellerStatuses */
/** @var bool $canBuyerConfirmDelivery */
/** @var bool $canSellerMarkReturned */
$errors = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag());
$activeNav = $isSeller ? 'sales' : 'purchases';
$itemTitle = $exchange->item_name ?: ($exchange->item?->name ?: ($exchange->item?->title ?: 'Material #'.$exchange->item_id));
$sellerName = $exchange->seller_business_name ?: ($exchange->provider?->business_name ?: 'Seller Business');
$buyerName = $exchange->buyer_business_name ?: ($exchange->requester?->business_name ?: 'Buyer Business');
$qtyFormatted = rtrim(rtrim(number_format((float) $exchange->quantity, 2, '.', ''), '0'), '.').' '.$exchange->unit;
$isNoPay = in_array($exchange->resolvedListingType(), ['free', 'lend'], true);
$isFreeClaim = $exchange->resolvedListingType() === 'free';
$unitPriceDisplay = $isNoPay ? 'RM 0.00' : ('RM '.number_format((float) $exchange->unit_price, 2).' / '.$exchange->unit);
$totalDisplay = 'RM '.number_format($isNoPay ? 0.00 : (($isBuyer && $exchange->payment) ? (float) $exchange->payment->amount : (float) $exchange->total_price), 2);
$itemPhoto = $exchange->item?->getPrimaryImage();
?>
<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order <?= e($exchange->resolvedOrderReference()) ?> &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .od-wrap { max-width: 1180px; margin-inline: auto; }
        .od-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr); gap: 20px; align-items: start; }
        .od-card { background: #ffffff; border: 1px solid var(--card-border); box-shadow: 0 5px 12px rgba(20, 83, 45, .05); border-radius: 0; margin-bottom: 18px; }
        .od-card-head { padding: 13px 18px; background: #eef5eb; border-bottom: 1px solid var(--card-border); display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .od-card-head h3 { margin: 0; font-size: 14px; font-weight: 700; color: #143825; }
        .od-card-body { padding: 18px; }
        .od-table { width: 100%; border-collapse: collapse; border: 1px solid #cbd5e1; }
        .od-table th { width: 38%; text-align: left; padding: 10px 12px; background: #f8faf8; border: 1px solid #cbd5e1; font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; }
        .od-table td { padding: 10px 12px; border: 1px solid #cbd5e1; font-size: 13px; color: #0f172a; }
        .od-timeline { list-style: none; margin: 0; padding: 0; }
        .od-timeline-item { position: relative; padding: 0 0 16px 20px; border-left: 2px solid #cbd5e1; }
        .od-timeline-item:last-child { border-left-color: transparent; padding-bottom: 0; }
        .od-timeline-dot { position: absolute; left: -6px; top: 3px; width: 10px; height: 10px; background: var(--timeline-color, #143825); border: 2px solid #ffffff; outline: 1px solid var(--timeline-color, #143825); }
        .od-timeline-dot[data-status="payment_pending"] { --timeline-color: #b45309; }
        .od-timeline-dot[data-status="confirmed"] { --timeline-color: #1d4ed8; }
        .od-timeline-dot[data-status="preparing"] { --timeline-color: #7e22ce; }
        .od-timeline-dot[data-status="ready_for_collection"],
        .od-timeline-dot[data-status="in_transit"] { --timeline-color: #0e7490; }
        .od-timeline-dot[data-status="delivered"],
        .od-timeline-dot[data-status="completed"] { --timeline-color: #15803d; }
        .od-timeline-dot[data-status="returned"] { --timeline-color: #475569; }
        .od-timeline-dot[data-status="cancelled"] { --timeline-color: #b91c1c; }
        .od-btn-primary { padding: 9px 18px; background: #143825; border: 1px solid #143825; color: #ffffff; font-size: 12.5px; font-weight: 700; border-radius: 0; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .od-btn-secondary { padding: 8px 14px; background: #ffffff; border: 1px solid #cbd5e1; color: #334155; font-size: 12.5px; font-weight: 600; border-radius: 0; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .od-input { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 0; font-size: 13px; box-sizing: border-box; background: #ffffff; color: #0f172a; }
        @media (max-width: 860px) { .od-grid { grid-template-columns: 1fr; } }
        .order-workspace {
            padding-inline: clamp(20px, 4vw, 48px);
        }
        .od-title {
            margin: 4px 0 6px;
            color: #18583c;
            font-family: var(--font-display);
            font-size: clamp(24px, 3vw, 38px);
            line-height: 1.25;
            overflow-wrap: anywhere;
        }
        .order-workspace :is(.od-btn-primary, .od-btn-secondary) {
            min-height: 40px;
            justify-content: center;
            border-radius: 6px !important;
        }
        .od-btn-primary { background: #176b40; border-color: #176b40; }
        .od-btn-primary:hover { filter: brightness(.92); }
        .od-btn-secondary { color: #143825; border-color: #a3bfa6; }
        .od-btn-secondary:hover { background: #eef5eb; }
        .order-workspace :is(a, button):focus-visible {
            outline: 2px solid #176b40;
            outline-offset: 2px;
        }
        .od-table td, .od-timeline-item { overflow-wrap: anywhere; }
        .order-workspace { padding-block: clamp(24px, 3vw, 38px) 52px; }
        body.business-dashboard-page:has(.order-workspace) { background:#eaf1f5; }
        body.business-dashboard-page .order-workspace { background:#eaf1f5; }
        .order-workspace .od-wrap { width: 100%; max-width: 1180px; }
        .order-page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            margin-bottom: 22px;
            padding-bottom: 18px;
            border-bottom: 1px solid #dbe5d8;
        }
        .order-page-heading { min-width: 0; }
        .order-back-button { margin-bottom: 10px; }
        .order-meta { margin: 0; color: #68796d; font-size: 13px; }
        .order-meta strong { color: #382B23; }
        .order-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .order-workspace .order-notice {
            margin-bottom: 16px;
            padding: 13px 16px;
            border: 1px solid #c8dccb;
            border-inline-start: 4px solid #18583C;
            border-radius: 12px !important;
            background: #edf3e9;
            color: #173d2a;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.5;
        }
        .order-notice-error {
            border-color: #e8c7c4;
            border-inline-start-color: #a52832;
            background: #fff5f2;
            color: #8e2930;
        }
        .od-grid { gap: 20px; }
        .order-workspace .od-card {
            overflow: hidden;
            border: 1px solid #dbe5d8 !important;
            border-radius: 18px !important;
            background: #fff !important;
            box-shadow: 0 12px 30px rgba(31, 69, 39, .08);
        }
        .od-card-head {
            padding: 14px 18px;
            border-bottom: 1px solid #dbe5d8 !important;
            background: #edf3e9 !important;
        }
        .od-card-head h3 { color: #18583C !important; font-size: 14px; }
        .od-card-body { padding: clamp(16px, 2.5vw, 22px); background: #fff; }
        .order-workspace .od-kind-badge {
            padding: 4px 10px;
            border: 1px solid #d9c9aa;
            border-radius: 999px !important;
            background: #f3ead6;
            color: #604638;
            font-size: 11.5px;
            font-weight: 700;
        }
        .od-item-preview {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 14px;
            padding: 0 0 14px;
            border-bottom: 1px solid #e3dbc8;
        }
        .order-workspace .od-item-photo {
            width: 76px;
            height: 76px;
            flex: 0 0 76px;
            border: 1px solid #d9c9aa !important;
            border-radius: 12px !important;
            background: #f3f0e8;
            object-fit: cover;
        }
        .od-item-name { display: block; color: #18583C; font-size: 15px; font-weight: 700; }
        .od-item-meta { color: #68796d; font-size: 12.5px; }
        .od-order-reference { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; }
        .order-workspace .od-table {
            border: 1px solid #dbe5d8 !important;
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            border-radius: 12px !important;
        }
        .od-table th {
            width: 38%;
            padding: 11px 13px;
            border: 0 !important;
            border-bottom: 1px solid #dbe5d8 !important;
            background: #edf3e9 !important;
            color: #18583C !important;
        }
        .od-table td {
            padding: 11px 13px;
            border: 0 !important;
            border-bottom: 1px solid #e6e8df !important;
            background: #fff !important;
            color: #382B23 !important;
        }
        .od-table tr:last-child :is(th, td) { border-bottom: 0 !important; }
        .od-table .od-total-row :is(th, td) {
            border-top: 2px solid #C5A66B !important;
            background: #f3ead6 !important;
        }
        .od-table .od-total-row td { color: #18583C !important; font-size: 16px; font-weight: 800; }
        .order-workspace .od-status-chip {
            display: inline-flex;
            align-items: center;
            min-height: 27px;
            padding: 4px 10px;
            border: 1px solid #d9c9aa;
            border-radius: 999px !important;
            background: #f3ead6;
            color: #604638;
            font-size: 11.5px;
            font-weight: 700;
        }
        .od-status-chip--delivery { border-color: #bcd4c3; background: #e8f3e6; color: #18583C; }
        .od-party-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .order-workspace .od-party-card {
            min-width: 0;
            padding: 14px;
            border: 1px solid #e3dbc8 !important;
            border-radius: 12px !important;
            background: #f8f5ed !important;
        }
        .od-party-card--buyer { background: #fff !important; }
        .od-party-label { display: block; margin-bottom: 5px; color: #766b5d; font-size: 10px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
        .od-party-name { display: block; color: #18583C; font-size: 13.5px; }
        .od-party-detail { margin-top: 4px; color: #68796d; font-size: 12px; line-height: 1.45; overflow-wrap: anywhere; }
        .od-action-card { border-inline-start: 4px solid #C5A66B !important; }
        .od-action-card--delivery { border-inline-start-color: #18583C !important; }
        .od-action-card--review { border-inline-start-color: #C5A66B !important; }
        .od-form-field { margin-bottom: 12px; }
        .od-form-field label { display: block; margin-bottom: 5px; color: #18583C; font-size: 12px; font-weight: 700; }
        .order-workspace .od-input { border: 1px solid #cbd9c9 !important; border-radius: 10px !important; background: #fff !important; color: #382B23 !important; }
        .od-input:focus { border-color: #C5A66B !important; outline: 0; box-shadow: 0 0 0 3px rgba(197, 166, 107, .18); }
        .order-workspace .od-btn-primary,
        .order-workspace .od-btn-secondary {
            min-height: 40px;
            justify-content: center;
            border-radius: 999px !important;
            transition: background-color .16s ease, border-color .16s ease, color .16s ease, transform .16s ease;
        }
        .order-workspace .od-btn-primary { border-color: #18583C !important; background: #18583C !important; color: #fff !important; }
        .order-workspace .od-btn-primary:hover { border-color: #382B23 !important; background: #382B23 !important; transform: translateY(-1px); }
        .order-workspace .od-btn-secondary { border-color: #a3bfa6 !important; background: #fff !important; color: #18583c !important; }
        .order-workspace .od-btn-secondary:hover { background: #edf3e9 !important; }
        .order-workspace .order-back-button {
            background:#18583c !important; border-color:#18583c !important; color:#fff !important;
        }
        .order-workspace .order-back-button:hover {
            background:#12452f !important; border-color:#12452f !important;
        }
        .order-workspace .od-table .od-total-row :is(th, td) {
            background:#e5f0df !important; border-top:1px solid #c8ddc4 !important;
        }
        .order-workspace .od-kind-badge--free {
            background:#e5f0df; border-color:#b9d6c2; color:#18583c;
        }
        html[data-theme="dark"] body.business-dashboard-page .order-workspace { background:#252d32 !important; }
        html[data-theme="dark"] .order-workspace :is(.od-card,.od-card-body,.od-table td) { background:#303b40 !important; color:#dce9e0 !important; }
        html[data-theme="dark"] .order-workspace :is(.od-card-head,.od-table th,.od-total-row :is(th,td)) { background:#394b42 !important; color:#dce9e0 !important; }
        html[data-theme="dark"] .order-workspace :is(.od-title,.od-card-head h3,.od-item-name,.order-meta strong,.od-party-name) { color:#dce9e0 !important; }
        .order-workspace .od-history-body {
            background:radial-gradient(circle, rgb(45 107 69 / 10%) 1px, transparent 1.8px) 0 0 / 22px 22px, #fff;
        }
        .order-workspace .od-action-card--review .od-card-body {
            background:radial-gradient(circle, rgb(45 107 69 / 10%) 1px, transparent 1.8px) 0 0 / 22px 22px, #fff;
        }
        .od-rating-field { border:0; padding:0; margin:0 0 12px; min-width:0; }
        .od-rating-field legend { margin-bottom:5px; color:#18583c; font-size:12px; font-weight:700; }
        .od-rating-stars { display:inline-flex; flex-direction:row-reverse; gap:3px; }
        .od-rating-stars input { position:absolute; width:1px; height:1px; opacity:0; }
        .od-rating-stars label { cursor:pointer; color:#aab8ae; font-size:30px; line-height:1.2; }
        .od-rating-stars input:checked ~ label,
        .od-rating-stars label:hover,
        .od-rating-stars label:hover ~ label { color:#e5a719; }
        .od-rating-stars input:focus-visible + label { outline:2px solid #176b40; outline-offset:2px; border-radius:4px; }
        html[data-theme="dark"] .order-workspace .od-action-card--review .od-card-body {
            background:radial-gradient(circle, rgb(255 255 255 / 12%) 1px, transparent 1.8px) 0 0 / 22px 22px, #303b40 !important;
        }
        html[data-theme="dark"] .od-rating-field legend { color:#dce9e0; }
        html[data-theme="dark"] .order-workspace .od-history-body {
            background:radial-gradient(circle, rgb(255 255 255 / 12%) 1px, transparent 1.8px) 0 0 / 22px 22px, #303b40 !important;
        }
        .order-workspace :is(a, button):focus-visible { outline: 2px solid #C5A66B; outline-offset: 3px; }
        .od-timeline-item { border-left-color: #d9c9aa; }
        .order-workspace .od-timeline-dot { border-radius: 50% !important; border-color: #fffdf8; }
        .od-review-rating { margin-bottom: 5px; color: #18583C; font-size: 13px; font-weight: 700; }
        .od-review-copy { margin: 0; color: #68796d; font-size: 12.5px; line-height: 1.5; }
        .od-review-date, .od-event-count { color: #68796d; font-size: 11.5px; }
        @media (max-width: 640px) {
            .order-page-header { align-items: stretch; }
            .order-actions { width: 100%; }
            .order-actions > a { flex: 1 1 100%; }
            .od-party-grid { grid-template-columns: minmax(0, 1fr); }
            .od-table, .od-table tbody, .od-table tr { display: block; }
            .od-table tr { border-bottom: 1px solid #e6e8df; }
            .od-table tr:last-child { border-bottom: 0; }
            .od-table th, .od-table td { display: block; width: 100%; padding: 8px 12px; }
            .od-table td { padding-top: 0; }
            .od-table .od-total-row td { padding-top: 4px; }
        }
    </style>
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page">
    <?php include resource_path('views/business/partials/topbar.php'); ?>

    <div class="dashboard-layout">
        <?php include resource_path('views/business/partials/sidebar.php'); ?>

        <main class="dashboard-main-content order-workspace">
            <div class="od-wrap">
                <div class="order-page-header">
                    <div class="order-page-heading">
                        <a href="<?= route('business.orders.index', ['tab' => $isSeller ? 'sales' : 'purchases']) ?>" class="od-btn-secondary order-back-button">
                            Back
                        </a>
                        <h1 class="od-title"><?= $isFreeClaim ? 'Free Claim' : 'Order' ?> <?= e($exchange->resolvedOrderReference()) ?></h1>
                        <p class="order-meta">
                            Role: <strong><?= $isSeller ? 'Seller (Fulfillment)' : 'Buyer' ?></strong> &middot; Current Delivery Status: <strong><?= e($exchange->deliveryStatusLabel()) ?></strong>
                        </p>
                    </div>
                    <div class="order-actions">
                        <?php if ($isBuyer && ! $isNoPay && $exchange->requiresStripePayment() && ! in_array($exchange->normalizedPaymentStatus(), ['paid', 'refunded'], true)): ?>
                            <a href="<?= route('business.orders.checkout', $exchange) ?>" class="od-btn-primary">Proceed to Stripe Checkout</a>
                        <?php endif; ?>
                        <?php if ($exchange->invoice): ?>
                            <a href="<?= route('business.invoices.show', $exchange->invoice) ?>" class="od-btn-primary">View Receipt</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (session('status')): ?>
                    <div class="order-notice" role="status">
                        <?= e(session('status')) ?>
                    </div>
                <?php endif; ?>

                <?php if ($errors->any()): ?>
                    <div class="order-notice order-notice-error" role="alert">
                        <?= e($errors->first()) ?>
                    </div>
                <?php endif; ?>

                <div class="od-grid">
                    <!-- Left Column: Order Summary & Parties -->
                    <div>
                        <div class="od-card">
                            <div class="od-card-head">
                                <h3><?= $isFreeClaim ? 'Claim Summary' : 'Order Summary' ?></h3>
                                <span class="od-kind-badge <?= $isFreeClaim ? 'od-kind-badge--free' : '' ?>">
                                    <?= e($exchange->listingTypeLabel()) ?>
                                </span>
                            </div>
                            <div class="od-card-body">
                                <?php if ($itemPhoto): ?>
                                    <div class="od-item-preview">
                                        <img class="od-item-photo" src="<?= e($itemPhoto) ?>" alt="<?= e($itemTitle) ?>">
                                        <div>
                                            <strong class="od-item-name"><?= e($itemTitle) ?></strong>
                                            <span class="od-item-meta"><?= e($qtyFormatted) ?> &middot; <?= e($unitPriceDisplay) ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <table class="od-table">
                                    <tbody>
                                        <tr><th>Order Reference</th><td class="od-order-reference"><?= e($exchange->resolvedOrderReference()) ?></td></tr>
                                        <tr><th>Item Name</th><td><strong><?= e($itemTitle) ?></strong></td></tr>
                                        <tr><th>Quantity &amp; Unit</th><td><?= e($qtyFormatted) ?></td></tr>
                                        <tr><th>Price per Unit</th><td><?= $isFreeClaim ? 'Free (RM 0.00)' : e($unitPriceDisplay) ?></td></tr>
                                        <tr class="od-total-row"><th>Total Amount (RM)</th><td><?= e($totalDisplay) ?></td></tr>
                                        <tr><th>Payment Status</th><td><span class="od-status-chip <?= $isFreeClaim ? 'od-status-chip--delivery' : '' ?>"><?= $isFreeClaim ? 'No payment required' : e($exchange->paymentStatusLabel()) ?></span></td></tr>
                                        <tr><th>Delivery Status</th><td><span class="od-status-chip od-status-chip--delivery"><?= e($exchange->deliveryStatusLabel()) ?></span></td></tr>
                                        <tr><th>Fulfillment Method</th><td><?= e(ucfirst($exchange->fulfillment_method ?: 'collection')) ?></td></tr>
                                        <tr><th>Collection / Delivery Address</th><td><?= e($pickupAddress) ?></td></tr>
                                        <tr><th>Order Date</th><td><?= e(\App\Services\MalaysiaTimeFormatter::dateTime($exchange->created_at)) ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="od-card">
                            <div class="od-card-head">
                                <h3>Seller &amp; Buyer Details</h3>
                            </div>
                            <div class="od-card-body od-party-grid">
                                <div class="od-party-card">
                                    <span class="od-party-label">Seller</span>
                                    <strong class="od-party-name"><?= e($sellerName) ?></strong>
                                    <div class="od-party-detail"><?= e($sellerAddress) ?></div>
                                    <?php if ($exchange->provider?->business_phone): ?>
                                        <div class="od-party-detail">Tel: <?= e($exchange->provider->business_phone) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="od-party-card od-party-card--buyer">
                                    <span class="od-party-label">Buyer</span>
                                    <strong class="od-party-name"><?= e($buyerName) ?></strong>
                                    <?php if ($exchange->requester?->business_phone): ?>
                                        <div class="od-party-detail">Tel: <?= e($exchange->requester->business_phone) ?></div>
                                    <?php endif; ?>
                                    <?php if ($exchange->requester?->email): ?>
                                        <div class="od-party-detail"><?= e($exchange->requester->email) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Status Actions & Timeline -->
                    <div>
                        <?php if ($isSeller && ! empty($allowedSellerStatuses)): ?>
                            <div class="od-card od-action-card od-action-card--delivery">
                                <div class="od-card-head">
                                    <h3>Update Delivery / Collection Status</h3>
                                </div>
                                <div class="od-card-body">
                                    <form method="POST" action="<?= route('business.orders.status', $exchange) ?>">
                                        <?= csrf_field() ?>
                                        <div class="od-form-field">
                                            <label for="delivery_status">Next Status</label>
                                            <select id="delivery_status" name="delivery_status" class="od-input" required>
                                                <?php foreach ($allowedSellerStatuses as $stKey): ?>
                                                    <option value="<?= e($stKey) ?>"><?= e(\App\Models\MaterialExchange::formatDeliveryStatus($stKey)) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="od-form-field">
                                            <label for="status_note">Tracking Note (Optional)</label>
                                            <textarea id="status_note" name="note" rows="2" class="od-input" placeholder="e.g. Ready at Loading Bay 2, or courier tracking details"></textarea>
                                        </div>
                                        <button type="submit" class="od-btn-primary" style="width:100%;justify-content:center;">
                                            Update Delivery Status
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($canBuyerConfirmDelivery): ?>
                            <div class="od-card od-action-card od-action-card--delivery">
                                <div class="od-card-head">
                                    <h3>Confirm Delivery / Collection</h3>
                                </div>
                                <div class="od-card-body">
                                    <p style="margin:0 0 12px;font-size:12.5px;color:#475569;line-height:1.5;">
                                        Have you collected or received this material from <?= e($sellerName) ?>? Confirming completion lets you leave a verified review.
                                    </p>
                                    <form method="POST" action="<?= route('business.orders.status', $exchange) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="delivery_status" value="completed">
                                        <input type="hidden" name="note" value="Buyer confirmed material received / collected.">
                                        <button type="submit" class="od-btn-primary" style="width:100%;justify-content:center;">
                                            Confirm Material Received
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($canSellerMarkReturned): ?>
                            <div class="od-card od-action-card od-action-card--delivery">
                                <div class="od-card-head">
                                    <h3>Lend Return Confirmation</h3>
                                </div>
                                <div class="od-card-body">
                                    <p style="margin:0 0 12px;font-size:12.5px;color:#475569;line-height:1.5;">
                                        Once <?= e($buyerName) ?> returns the borrowed <?= e($qtyFormatted) ?>, click below to restore the reserved stock back to your available inventory.
                                    </p>
                                    <form method="POST" action="<?= route('business.orders.return', $exchange) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="od-btn-primary" style="width:100%;justify-content:center;background:#1d4ed8;border-color:#1d4ed8;">
                                            Confirm Borrowed Item Returned &amp; Restore Stock
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (($isSeller && $exchange->review) || ($isBuyer && $exchange->isReviewable())): ?>
                            <div class="od-card od-action-card od-action-card--review">
                                <div class="od-card-head">
                                    <h3>Verified Buyer Review</h3>
                                </div>
                                <div class="od-card-body">
                                    <?php if ($exchange->review): ?>
                                        <div class="od-review-rating">
                                            Rating: <?= (int) $exchange->review->rating ?> / 5 Stars
                                        </div>
                                        <p class="od-review-copy">
                                            <?= e($exchange->review->comment) ?>
                                        </p>
                                        <div class="od-review-date">
                                            Submitted on <?= e(\App\Services\MalaysiaTimeFormatter::date($exchange->review->created_at)) ?>
                                        </div>
                                    <?php else: ?>
                                        <form method="POST" action="<?= route('business.orders.review', $exchange) ?>">
                                            <?= csrf_field() ?>
                                            <fieldset class="od-rating-field">
                                                <legend>Rating (1 to 5 Stars)</legend>
                                                <div class="od-rating-stars">
                                                    <?php foreach ([5 => 'Excellent', 4 => 'Good', 3 => 'Satisfactory', 2 => 'Fair', 1 => 'Poor'] as $rating => $description): ?>
                                                        <input type="radio" id="order-rating-<?= $rating ?>" name="rating" value="<?= $rating ?>" <?= $rating === 5 ? 'checked' : '' ?> required>
                                                        <label for="order-rating-<?= $rating ?>" title="<?= $rating ?> — <?= e($description) ?>" aria-label="<?= $rating ?> stars — <?= e($description) ?>">★</label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </fieldset>
                                            <div class="od-form-field">
                                                <label for="order_review_comment">Review Comment *</label>
                                                <textarea id="order_review_comment" name="comment" rows="3" class="od-input" required minlength="3" maxlength="1000" placeholder="Share your feedback on material quality, accuracy, and seller communication..."></textarea>
                                            </div>
                                            <button type="submit" class="od-btn-primary" style="width:100%;justify-content:center;">
                                                Submit Review
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Delivery Status History Timeline -->
                        <div class="od-card">
                            <div class="od-card-head">
                                <h3>Delivery Status History</h3>
                                <span class="od-event-count"><?= $exchange->statusHistory->count() ?> events</span>
                            </div>
                            <div class="od-card-body od-history-body">
                                <?php if ($exchange->statusHistory->isNotEmpty()): ?>
                                    <ul class="od-timeline">
                                        <?php foreach ($exchange->statusHistory as $event): ?>
                                            <li class="od-timeline-item">
                                                <span class="od-timeline-dot" data-status="<?= e(strtolower(trim((string) $event->status))) ?>" aria-hidden="true"></span>
                                                <div style="font-size:13px;font-weight:700;color:#143825;">
                                                    <?= e(\App\Models\MaterialExchange::formatDeliveryStatus($event->status)) ?>
                                                </div>
                                                <?php if ($event->note): ?>
                                                    <div style="font-size:12.5px;color:#334155;margin-top:2px;line-height:1.45;">
                                                        <?= e($event->note) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div style="font-size:11px;color:#64748b;margin-top:3px;">
                                                    <?= e(\App\Services\MalaysiaTimeFormatter::dateTime($event->created_at)) ?>
                                                    <?php if ($event->updatedBy): ?>
                                                        &middot; Updated by <?= e($event->updatedBy->business_name ?: $event->updatedBy->name) ?>
                                                    <?php endif; ?>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p style="margin:0;font-size:12.5px;color:#64748b;">
                                        Current status: <strong><?= e($exchange->deliveryStatusLabel()) ?></strong>. Status updates will appear here with timestamps.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
