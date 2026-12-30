<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions &amp; Invoicing &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .trx-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .trx-kpi-card {
            background: #ffffff;
            border: 1px solid #dbe5d8;
            border-radius: 18px;
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            box-shadow: 0 8px 24px rgba(31, 69, 39, .05);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .trx-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(31, 69, 39, .09);
        }
        .trx-kpi-title {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .trx-kpi-value {
            font-size: 26px;
            font-weight: 800;
            color: var(--text-primary);
            font-family: var(--font-display);
        }
        .trx-kpi-sub {
            font-size: 11.5px;
            color: var(--text-muted);
        }
        .trx-tabs {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
            width: fit-content;
            max-width: 100%;
            padding: 6px;
            border: 1px solid #dbe5d8;
            border-radius: 999px;
            background: #e8f0e7;
        }
        .trx-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border: 1px solid var(--card-border);
            border-radius: 999px;
            background: #ffffff;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 700;
            color: #3f5546;
            transition: background-color .18s ease, border-color .18s ease, color .18s ease, transform .18s ease;
        }
        .trx-tab-btn:hover {
            background: #eef6ec;
            border-color: var(--brand-green);
            transform: translateY(-1px);
        }
        .trx-tab-btn.active {
            background: var(--forest-bg);
            border-color: var(--forest-bg);
            color: #ffffff;
        }
        .pay-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }
        .pay-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .pay-requested { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .pay-paid { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .pay-free { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .pay-cancelled { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .pay-refunded { background: #f3e8ff; color: #6b21a8; border: 1px solid #d8b4fe; }
        .btn-action-sm {
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-height: 34px;
            padding-inline: 12px;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
        }
        .transactions-workspace {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
        }
        .trx-row-actions {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-width: max-content;
        }
        .transactions-workspace :is(.trx-tab-btn, .btn-action-sm, .btn-search) {
            justify-content: center;
            border-radius: 999px !important;
            white-space: nowrap;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
        }
        .transactions-workspace .trx-tab-btn {
            min-height: 40px;
            border-color: #a3bfa6;
        }
        .transactions-workspace .trx-tab-btn.active {
            background: #176b40;
            border-color: #176b40;
        }
        .transactions-workspace .trx-tabs {
            margin-top: 2px;
        }
        .trx-table-panel {
            overflow-x: auto;
            background: #fff;
            border: 1px solid #dbe5d8;
            border-radius: 18px;
            box-shadow: 0 8px 24px rgba(31, 69, 39, .05);
        }
        .transactions-workspace .trx-table-panel .directory-table {
            min-width: 1050px;
        }
        .transactions-workspace .trx-type-badge,
        .transactions-workspace .trx-delivery-badge {
            border-radius: 999px !important;
        }
        .transactions-workspace .trx-row-actions :is(a, button):hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(31, 69, 39, .1);
        }
        .transactions-workspace .pay-badge {
            border-radius: 999px !important;
        }
        .transactions-workspace .trx-action-track,
        .transactions-workspace .trx-action-pay {
            background: #18583c !important;
            border-color: #18583c !important;
            color: #ffffff !important;
        }
        .transactions-workspace .trx-action-verify,
        .transactions-workspace .trx-action-receipt {
            background: #f4ead6 !important;
            border-color: #c5a66b !important;
            color: #382b23 !important;
        }
        .transactions-workspace .trx-type-badge,
        .transactions-workspace .trx-delivery-badge {
            padding: 5px 10px !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            line-height: 1.35;
        }
        .transactions-workspace .trx-type-badge--sell,
        .transactions-workspace .trx-delivery-badge--confirmed,
        .transactions-workspace .trx-delivery-badge--preparing,
        .transactions-workspace .trx-delivery-badge--in-transit,
        .transactions-workspace .trx-delivery-badge--completed {
            background: #e8f0e7 !important;
            border-color: #a9c3a9 !important;
            color: #18583c !important;
        }
        .transactions-workspace .trx-type-badge--free,
        .transactions-workspace .trx-type-badge--lend,
        .transactions-workspace .trx-delivery-badge--ready,
        .transactions-workspace .trx-delivery-badge--returned {
            background: #f4ead6 !important;
            border-color: #c5a66b !important;
            color: #382b23 !important;
        }
        .transactions-workspace .trx-delivery-badge--pending {
            background: #fff3d6 !important;
            border-color: #e4c976 !important;
            color: #815900 !important;
        }
        .transactions-workspace .trx-delivery-badge--cancelled {
            background: #f7e9e5 !important;
            border-color: #d9a596 !important;
            color: #8b4633 !important;
        }
        .transactions-workspace .directory-table th {
            background: #eef5eb;
            color: #14532d;
        }
        .transactions-workspace :is(a, button, .trx-table-panel):focus-visible {
            outline: 2px solid #176b40;
            outline-offset: 2px;
        }
        .transactions-workspace .trx-flash-message {
            border-radius: 14px !important;
        }
        .transactions-workspace .trx-empty-state {
            padding: 48px 24px;
            text-align: center;
        }
        body.business-dashboard-page:has(.transactions-workspace) { background:#eaf1f5; }
        body.business-dashboard-page .transactions-workspace { background:#eaf1f5; padding-block:clamp(24px, 3vw, 38px) 52px; }
        .transactions-workspace :not(svg):not(svg *) { font-family:Manrope, 'DM Sans', sans-serif; }
        .transactions-workspace .trx-kpi-card {
            --card-gradient:linear-gradient(135deg,#fff,#e1effc);
            border:1px solid #dce9e1 !important; border-radius:24px; padding:22px;
            background:radial-gradient(circle,rgb(45 107 69 / 9%) 1.1px,transparent 1.9px) 0 0 / 22px 22px, var(--card-gradient);
            box-shadow:0 12px 32px rgb(30 76 57 / 7%);
        }
        .transactions-workspace .trx-kpi-card--sales { --card-gradient:linear-gradient(135deg,#075039,#256d50); }
        .transactions-workspace .trx-kpi-card--waste {
            --card-gradient:linear-gradient(135deg,#063c2c,#18583c 60%,#317b55);
            background-image:radial-gradient(circle,rgb(255 255 255 / 11%) 1.1px,transparent 1.9px), var(--card-gradient);
            border-radius:28px; box-shadow:0 14px 30px rgb(0 0 0 / 22%);
        }
        .transactions-workspace .trx-kpi-card--waste:hover { box-shadow:0 18px 36px rgb(0 0 0 / 27%); }
        .transactions-workspace .trx-kpi-card--waste :is(.trx-kpi-title,.trx-kpi-value,.trx-kpi-sub) { color:#fff !important; }
        .transactions-workspace .trx-kpi-card--purchases { --card-gradient:linear-gradient(135deg,#fffaf0,#fff5dc); }
        .transactions-workspace .trx-kpi-card--pending { --card-gradient:linear-gradient(135deg,#fff,#e5f0df); }
        .transactions-workspace .trx-kpi-card--sales {
            background-image:radial-gradient(circle,rgb(255 255 255 / 11%) 1.1px,transparent 1.9px), var(--card-gradient);
        }
        .transactions-workspace .trx-kpi-card--sales :is(.trx-kpi-title,.trx-kpi-value,.trx-kpi-sub) { color:#fff !important; }
        .transactions-workspace .trx-kpi-title { font-size:11px; font-weight:800; letter-spacing:.06em; }
        .transactions-workspace .trx-kpi-value { font-size:clamp(23px, 2.4vw, 32px); font-weight:800; }
        .transactions-workspace .trx-kpi-sub { font-size:12px; color:#687970; }
        .transactions-workspace .trx-kpi-card {
            min-height:210px; padding:24px; border-radius:28px; gap:8px;
            background-size:22px 22px, auto; color:#183c30;
            box-shadow:0 12px 30px rgb(30 76 57 / 12%);
        }
        .transactions-workspace :is(.trx-kpi-card--waste,.trx-kpi-card--sales) { color:#fff; box-shadow:0 14px 30px rgb(0 0 0 / 20%); }
        .transactions-workspace .trx-kpi-icon {
            display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px;
            border-radius:12px; background:rgb(45 107 69 / 10%); color:#18583c; margin-bottom:3px;
        }
        .transactions-workspace :is(.trx-kpi-card--waste,.trx-kpi-card--sales) .trx-kpi-icon { background:rgb(255 255 255 / 18%); color:#fff; }
        .trx-kpi-icon svg { width:24px; height:24px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
        .transactions-workspace .trx-kpi-title { text-transform:none; letter-spacing:0; font-size:13px; color:inherit; }
        .transactions-workspace .trx-kpi-value { color:inherit; line-height:1.2; }
        .transactions-workspace .trx-kpi-sub { margin-top:auto; padding-top:10px; }
        .transactions-workspace .trx-tabs { background:#e5f0df; border-color:#d5e5da; }
        .transactions-workspace .trx-table-panel { border-radius:24px; border-color:#dce9e1; box-shadow:0 12px 32px rgb(30 76 57 / 7%); }
        .transactions-workspace .directory-table th { background:#e5f0df; color:#315c46; font-size:11px; font-weight:800; letter-spacing:.05em; }
        .transactions-workspace .directory-table td { color:#183c30; font-size:13px; border-color:#dce9e1; }
        .transactions-workspace .directory-table tbody tr:nth-child(even) { background:#f2f7f3; }
        .transactions-workspace .directory-table tbody tr:hover { background:#eaf3e8; }
        .transactions-workspace .btn-action-sm { min-height:38px; padding-inline:15px; font-weight:700; }
        .transactions-workspace .trx-action-receipt { background:#e5f0df !important; border-color:#b9d6c2 !important; color:#18583c !important; }
        html[data-theme="dark"] body.business-dashboard-page .transactions-workspace { background:#252d32 !important; }
        html[data-theme="dark"] .transactions-workspace :is(.trx-kpi-card,.trx-table-panel,.directory-table tbody tr) { background-color:#303b40; color:#dce9e0; border-color:#53615d !important; }
        html[data-theme="dark"] .transactions-workspace .trx-kpi-card:not(.trx-kpi-card--sales) { --card-gradient:linear-gradient(135deg,#303b40,#39474a); }
        html[data-theme="dark"] .transactions-workspace :is(.trx-kpi-title,.trx-kpi-value,.trx-kpi-sub,.page-header h1,.page-header p) { color:#dce9e0 !important; }
        html[data-theme="dark"] .transactions-workspace :is(.directory-table th,.directory-table td) { background:#303b40; color:#dce9e0; border-color:#53615d; }
        html[data-theme="dark"] .transactions-workspace .directory-table th { background:#39474a; }
        body.business-dashboard-page .transactions-workspace .trx-kpi-card {
            border-radius:28px !important; overflow:hidden;
        }
        body.business-dashboard-page .transactions-workspace .trx-kpi-icon { border-radius:12px !important; }
        body.business-dashboard-page .transactions-workspace .trx-table-panel {
            border:1px solid #dce9e1; border-radius:22px !important;
            background:#fff; box-shadow:0 12px 32px rgb(30 76 57 / 9%);
        }
        body.business-dashboard-page .transactions-workspace .directory-table { width:100%; border-collapse:collapse; }
        body.business-dashboard-page .transactions-workspace .directory-table th {
            padding:17px 16px; background:#e5f0df; color:#315c46;
            font-size:11px; font-weight:800; letter-spacing:.07em; text-transform:uppercase;
        }
        body.business-dashboard-page .transactions-workspace .directory-table td {
            padding:17px 16px; font-size:13px; vertical-align:middle; border-bottom:1px solid #dce9e1;
        }
        body.business-dashboard-page .transactions-workspace .directory-table tbody tr { background:#fff; }
        body.business-dashboard-page .transactions-workspace .directory-table tbody tr:nth-child(even) { background:#f2f7f3; }
        body.business-dashboard-page .transactions-workspace .directory-table tbody tr:hover { background:#e5f0df; }
        body.business-dashboard-page .transactions-workspace .trx-tabs { border-radius:999px !important; }
        body.business-dashboard-page .transactions-workspace :is(.trx-tab-btn,.btn-action-sm,.pay-badge,.trx-type-badge,.trx-delivery-badge) { border-radius:999px !important; }
        .transactions-workspace .trx-table-panel[aria-busy="true"] { opacity:.65; }
        .transactions-workspace .trx-table-panel { transition:opacity .18s ease; }
        .transactions-workspace .orders-pagination { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; padding:16px 20px; color:var(--text-secondary); font-size:13px; }
        .transactions-workspace .orders-pagination-links { display:flex; align-items:center; flex-wrap:wrap; gap:6px; }
        .transactions-workspace .orders-page-link { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-width:36px; min-height:36px; padding:6px 10px; border:1px solid var(--card-border,#d4dfd2); border-radius:10px; color:var(--text-primary); background:var(--surface-white,#fff); text-decoration:none; }
        .transactions-workspace .orders-page-link[aria-current="page"] { background:var(--brand-green,#176b40); color:#fff; border-color:var(--brand-green,#176b40); }
        .transactions-workspace .orders-page-link[aria-disabled="true"] { opacity:.55; }
        .transactions-workspace .orders-page-link svg { width:16px; height:16px; flex:none; }
        .trx-filter-message:empty { display:none; }
        .trx-filter-message { color:#8b4633; font-size:13px; margin:0 0 12px; }
        html[data-theme="dark"] body.business-dashboard-page .transactions-workspace .directory-table th { background:#39474a; color:#dce9e0; }
        html[data-theme="dark"] body.business-dashboard-page .transactions-workspace .directory-table tbody tr { background:#303b40; }
        html[data-theme="dark"] body.business-dashboard-page .transactions-workspace .directory-table tbody tr:nth-child(even) { background:#39474a; }
        @media (max-width: 640px) {
            .transactions-workspace .page-header {
                margin-bottom: 18px;
            }
            .trx-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }
            .trx-kpi-card {
                padding: 15px;
            }
            .trx-kpi-value {
                font-size: 22px;
            }
            .trx-tabs {
                width: 100%;
                border-radius: 18px;
            }
            .trx-tab-btn {
                flex: 1 1 auto;
                justify-content: center;
            }
        }
        @media (max-width: 420px) {
            .trx-kpi-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page">
    <?php include resource_path('views/business/partials/topbar.php'); ?>

    <div class="dashboard-layout">
        <?php
            $activeNav = match ($currentTab) {
                'purchases' => 'purchases',
                'sales' => 'sales',
                default => 'transactions',
            };
            include resource_path('views/business/partials/sidebar.php');
        ?>

        <main class="dashboard-main-content transactions-workspace">
            <header class="page-header">
                <div class="section-header-title">
                    <h1><?= match ($currentTab) {
                        'purchases' => 'My Purchases &amp; Claims',
                        'sales' => 'My Sales History',
                        default => 'Transactions &amp; Payment History',
                    } ?></h1>
                    <p><?= match ($currentTab) {
                        'sales' => 'View payments, delivery status, and receipts for orders sold by your business.',
                        'purchases' => 'View payments, delivery status, and receipts for materials purchased or claimed by your business.',
                        default => 'View payment status, delivery progress, and receipts across your sales and purchases.',
                    } ?></p>
                </div>
            </header>

            <?php if (session('status')): ?>
                <div class="trx-flash-message" style="background:#eef6ed;border:1px solid #b9dec0;border-left:3px solid #176b40;color:#143825;padding:12px 18px;border-radius:0;font-size:13px;margin-bottom:20px;font-weight:600;">
                    <?= session('status') ?>
                </div>
            <?php endif; ?>

            <!-- KPI Metric Cards -->
            <div class="trx-kpi-grid">
                <div class="trx-kpi-card trx-kpi-card--waste">
                    <span class="trx-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m8 5 2-3 4 7m-4-2 4 2 1-5M19 10l3 5-3 4h-6m3-3-3 3 3 3M8 19H4l-2-4 4-7m-4 3 4-3 1 5"/></svg></span>
                    <span class="trx-kpi-title">Waste Facility Payments</span>
                    <span class="trx-kpi-value">RM <?= number_format($totalFacilityPayments, 2) ?></span>
                    <span class="trx-kpi-sub">Recorded payments to waste facilities</span>
                </div>
                <?php if ($currentTab !== 'purchases'): ?>
                    <div class="trx-kpi-card trx-kpi-card--sales">
                        <span class="trx-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 17 6-6 4 4 8-10M15 5h6v6"/></svg></span>
                        <span class="trx-kpi-title">Total Sales</span>
                        <span class="trx-kpi-value">RM <?= number_format((float) $totalRevenueRm, 2) ?></span>
                        <span class="trx-kpi-sub">Total received from material sales</span>
                    </div>
                <?php endif; ?>
                <?php if ($currentTab !== 'sales'): ?>
                    <div class="trx-kpi-card trx-kpi-card--purchases">
                        <span class="trx-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 7h18m-4-4 4 4-4 4M21 17H3m4-4-4 4 4 4"/></svg></span>
                        <span class="trx-kpi-title">Total Purchases</span>
                        <span class="trx-kpi-value">RM <?= number_format((float) $totalPurchasesRm, 2) ?></span>
                        <span class="trx-kpi-sub">Total spent acquiring secondary surplus materials</span>
                    </div>
                <?php endif; ?>
                <div class="trx-kpi-card trx-kpi-card--pending">
                    <span class="trx-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <span class="trx-kpi-title">Pending Payment Action</span>
                    <span class="trx-kpi-value"><?= $pendingPaymentsCount ?></span>
                    <span class="trx-kpi-sub">Orders awaiting invoice payment / verification</span>
                </div>
            </div>

                <div class="trx-tabs" role="group" aria-label="Transaction filters">
                    <button type="button" data-tab="all" class="trx-tab-btn <?= $currentTab === 'all' ? 'active' : '' ?>" aria-pressed="<?= $currentTab === 'all' ? 'true' : 'false' ?>">
                        All Transactions
                    </button>
                    <button type="button" data-tab="sales" class="trx-tab-btn <?= $currentTab === 'sales' ? 'active' : '' ?>" aria-pressed="<?= $currentTab === 'sales' ? 'true' : 'false' ?>">
                        Sales
                    </button>
                    <button type="button" data-tab="purchases" class="trx-tab-btn <?= $currentTab === 'purchases' ? 'active' : '' ?>" aria-pressed="<?= $currentTab === 'purchases' ? 'true' : 'false' ?>">
                        Purchases &amp; Free Claims
                    </button>
                </div>

            <p class="trx-filter-message" role="status"></p>
            <!-- Transactions Table -->
            <div class="trx-table-panel" role="region" aria-label="Transaction history" tabindex="0">
                <?php if ($exchanges->isNotEmpty()): ?>
                    <table class="directory-table" style="margin-bottom:0;">
                        <thead>
                            <tr>
                                <th>Order &amp; Item</th>
                                <th>Type</th>
                                <th>Qty &amp; Unit Price</th>
                                <th>Total (RM)</th>
                                <th>Payment</th>
                                <th>Delivery</th>
                                <th>Date</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exchanges as $exchange):
                                $isSeller = ($exchange->provider_business_id === $business->id);
                                $isBuyer = ! $isSeller;
                                $listingType = $exchange->resolvedListingType();
                                $isNoPay = in_array($listingType, ['free', 'lend'], true) || (float) $exchange->total_price <= 0;
                                $typeLabel = $exchange->listingTypeLabel();
                                $typeBadgeClass = match ($listingType) {
                                    'free' => 'trx-type-badge--free',
                                    'lend' => 'trx-type-badge--lend',
                                    default => 'trx-type-badge--sell',
                                };
                                $sellerName = $exchange->seller_business_name ?: ($exchange->provider?->business_name ?: ($exchange->provider?->name ?? 'Seller Business'));
                                $buyerName = $exchange->buyer_business_name ?: ($exchange->requester?->business_name ?: ($exchange->requester?->name ?? 'Buyer Business'));
                                $counterpartName = $isSeller ? $buyerName : $sellerName;
                                $qtyFormatted = rtrim(rtrim(number_format((float) $exchange->quantity, 2, '.', ''), '0'), '.');

                                $payStatus = $exchange->normalizedPaymentStatus();
                                $payClass = match ($payStatus) {
                                    'paid' => 'pay-paid',
                                    'free' => 'pay-free',
                                    'failed' => 'pay-requested',
                                    'cancelled' => 'pay-cancelled',
                                    'refunded' => 'pay-refunded',
                                    default => 'pay-pending',
                                };
                                $payLabel = $exchange->paymentStatusLabel();
                                $deliveryLabel = $exchange->deliveryStatusLabel();
                                $deliveryStatusKey = strtolower(trim((string) ($exchange->delivery_status ?: ($payStatus === 'pending' ? 'payment_pending' : 'confirmed'))));
                                $deliveryBadgeClass = match ($deliveryStatusKey) {
                                    'confirmed' => 'trx-delivery-badge--confirmed',
                                    'preparing' => 'trx-delivery-badge--preparing',
                                    'ready_for_collection' => 'trx-delivery-badge--ready',
                                    'in_transit' => 'trx-delivery-badge--in-transit',
                                    'delivered', 'completed' => 'trx-delivery-badge--completed',
                                    'returned' => 'trx-delivery-badge--returned',
                                    'cancelled' => 'trx-delivery-badge--cancelled',
                                    default => 'trx-delivery-badge--pending',
                                };
                                $itemTitle = $exchange->item_name ?: ($exchange->invoice?->item_name ?: ($exchange->listing?->title ?: 'Material #' . $exchange->item_id));
                                $unitPriceDisplay = $isNoPay ? 'RM 0.00' : ('RM '.number_format((float) $exchange->unit_price, 2).' / '.$exchange->unit);
                            ?>
                                <tr>
                                    <td>
                                        <strong style="color:#143825;"><?= e($itemTitle) ?></strong>
                                        <span style="font-size:11px;color:var(--text-secondary);display:block;"><?= e($exchange->resolvedOrderReference()) ?> &middot; <?= $isSeller ? 'Buyer: ' : 'Seller: ' ?><?= e($counterpartName) ?></span>
                                    </td>
                                    <td>
                                        <span class="trx-type-badge <?= $typeBadgeClass ?>" style="display:inline-block;padding:3px 8px;border:1px solid #cbd5e1;background:#f8fafc;color:#1e293b;font-size:11px;font-weight:700;"><?= e($typeLabel) ?></span>
                                    </td>
                                    <td style="font-size:12.5px;color:#334155;white-space:nowrap;">
                                        <strong><?= e($qtyFormatted) ?> <?= e($exchange->unit) ?></strong>
                                        <span style="display:block;font-size:11px;color:#64748b;"><?= e($unitPriceDisplay) ?></span>
                                    </td>
                                    <td style="font-weight:700;color:#113624;white-space:nowrap;">
                                        RM <?= number_format($isNoPay ? 0.00 : (float) $exchange->total_price, 2) ?>
                                    </td>
                                    <td>
                                        <span class="pay-badge <?= $payClass ?>"><?= e($payLabel) ?></span>
                                    </td>
                                    <td>
                                        <span class="trx-delivery-badge <?= $deliveryBadgeClass ?>" style="display:inline-block;padding:3px 8px;border:1px solid #cbd5e1;background:#ffffff;color:#1e293b;font-size:11px;font-weight:600;"><?= e($deliveryLabel) ?></span>
                                    </td>
                                    <td style="font-size:12px;color:#334155;white-space:nowrap;">
                                        <?= e(\App\Services\MalaysiaTimeFormatter::dateTime($exchange->created_at)) ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="trx-row-actions">
                                            <a href="<?= route('business.orders.show', $exchange) ?>" class="btn-action-sm trx-action-track" style="background:#ffffff;border:1px solid #143825;color:#143825;text-decoration:none;">
                                                Track Order
                                            </a>
                                            <?php if ($isBuyer && ! $isNoPay && $exchange->requiresStripePayment() && ! in_array($payStatus, ['paid', 'refunded'], true)): ?>
                                                <a href="<?= route('business.orders.checkout', $exchange) ?>" class="btn-action-sm trx-action-pay" style="background:#143825;border:1px solid #143825;color:#ffffff;text-decoration:none;">
                                                    Pay Now
                                                </a>
                                                <?php if ($exchange->latestPayment?->stripe_checkout_session_id): ?>
                                                    <a href="<?= route('business.orders.verify-payment', $exchange) ?>" class="btn-action-sm trx-action-verify" style="background:#f0fdf4;border:1px solid #86efac;color:#15803d;text-decoration:none;" title="Verify Stripe payment status">
                                                        Verify Payment
                                                    </a>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <?php if ($exchange->invoice): ?>
                                                <a href="<?= route('business.invoices.show', $exchange->invoice) ?>" class="btn-action-sm trx-action-receipt" style="background:#f8fafc;border:1px solid #cbd5e1;color:#334155;text-decoration:none;">
                                                    Receipt
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?= $exchanges->links('business.orders.pagination')?->toHtml() ?>
                <?php else: ?>
                    <div class="trx-empty-state">
                        <h4 style="margin:0 0 6px;color:#143825;font-size:16px;">No Transactions Yet</h4>
                        <p style="margin:0 0 18px;color:var(--text-secondary);font-size:13px;max-width:440px;margin-left:auto;margin-right:auto;">
                            When you purchase or supply surplus materials on the Marketplace, orders, invoices, and payment requests will appear here.
                        </p>
                        <a href="/business/marketplace" class="btn-search" style="text-decoration:none;">
                            Explore Marketplace
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
        (() => {
            const tabs = document.querySelector('.transactions-workspace .trx-tabs');
            const panel = document.querySelector('.transactions-workspace .trx-table-panel');
            const message = document.querySelector('.trx-filter-message');
            if (!tabs || !panel || !message) return;

            let pendingRequest;
            const updateTabs = (selectedTab) => {
                tabs.querySelectorAll('button[data-tab]').forEach((button) => {
                    const active = button.dataset.tab === selectedTab;
                    button.classList.toggle('active', active);
                    button.setAttribute('aria-pressed', String(active));
                });
            };

            const loadTransactions = async (url, selectedTab) => {
                pendingRequest?.abort();
                const request = new AbortController();
                pendingRequest = request;
                panel.setAttribute('aria-busy', 'true');
                message.textContent = '';
                try {
                    const response = await fetch(url, { signal: request.signal, headers: { Accept: 'text/html' } });
                    if (!response.ok) throw new Error('Unable to load transactions');
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const replacement = page.querySelector('.transactions-workspace .trx-table-panel');
                    if (!replacement) throw new Error('Transaction table unavailable');
                    panel.innerHTML = replacement.innerHTML;
                    updateTabs(selectedTab);
                } catch (error) {
                    if (error.name !== 'AbortError') message.textContent = 'Unable to load transactions. Please try again.';
                } finally {
                    if (pendingRequest === request) panel.removeAttribute('aria-busy');
                }
            };

            tabs.addEventListener('click', (event) => {
                const button = event.target.closest('button[data-tab]');
                if (!button) return;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', button.dataset.tab);
                url.searchParams.delete('page');
                loadTransactions(url.href, button.dataset.tab);
            });
            panel.addEventListener('click', (event) => {
                const link = event.target.closest('a[href]');
                if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                const url = new URL(link.href);
                if (url.origin !== window.location.origin || url.pathname !== window.location.pathname || !url.searchParams.has('page')) return;
                event.preventDefault();
                loadTransactions(link.href, url.searchParams.get('tab') || 'all');
            });
        })();
    </script>
</body>
</html>
