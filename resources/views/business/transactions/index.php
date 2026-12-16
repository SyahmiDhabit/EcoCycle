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
        .transactions-workspace .page-header {
            align-items: center;
            flex-wrap: wrap;
            gap: 12px 20px;
            margin-bottom: 22px;
            padding: 0 0 18px;
            border: 0;
            border-bottom: 1px solid #dbe5d8;
        }
        .transactions-workspace .page-header h1 {
            color: #18583c;
            font-size: clamp(26px, 3vw, 40px);
            letter-spacing: -.04em;
        }
        .transactions-workspace .page-header p {
            max-width: 860px;
            color: #756b60;
            line-height: 1.55;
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
        .transactions-workspace .trx-action-pdf {
            background: #e8f0e7 !important;
            border-color: #a9c3a9 !important;
            color: #18583c !important;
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
            <div class="trx-kpi-card" style="border-left:3px solid #0f766e;"><span class="trx-kpi-title" style="color:#0f766e;">Waste Facility Payments</span><span class="trx-kpi-value" style="color:#0f766e;">RM <?= number_format($totalFacilityPayments, 2) ?></span><span class="trx-kpi-sub">Recorded payments to waste facilities</span></div>
                <?php if ($currentTab !== 'purchases'): ?>
<div class="trx-kpi-card" style="border-left:3px solid #176b40;">
                        <span class="trx-kpi-title" style="color:#15803d;">Total Sales</span>
                        <span class="trx-kpi-value" style="color:#15803d;">RM <?= number_format((float) $totalRevenueRm, 2) ?></span>
                        <span class="trx-kpi-sub">Total received from material sales</span>
                    </div>
                <?php endif; ?>
                <?php if ($currentTab !== 'sales'): ?>
<div class="trx-kpi-card" style="border-left:3px solid #dc2626;">
                        <span class="trx-kpi-title" style="color:#b91c1c;">Total Purchases</span>
                        <span class="trx-kpi-value" style="color:#b91c1c;">RM <?= number_format((float) $totalPurchasesRm, 2) ?></span>
                        <span class="trx-kpi-sub">Total spent acquiring secondary surplus materials</span>
                    </div>
                <?php endif; ?>
                <div class="trx-kpi-card" style="border-left:3px solid #a16207;">
                    <span class="trx-kpi-title" style="color:#a16207;">Pending Payment Action</span>
                    <span class="trx-kpi-value" style="color:#a16207;"><?= $pendingPaymentsCount ?></span>
                    <span class="trx-kpi-sub">Orders awaiting invoice payment / verification</span>
                </div>
            </div>

            <?php if ($currentTab === 'all'): ?>
                <div class="trx-tabs">
                    <a href="/business/transactions?tab=all" class="trx-tab-btn <?= $currentTab === 'all' ? 'active' : '' ?>">
                        All Transactions
                    </a>
                    <a href="/business/transactions?tab=sales" class="trx-tab-btn <?= $currentTab === 'sales' ? 'active' : '' ?>">
                        Sales
                    </a>
                    <a href="/business/transactions?tab=purchases" class="trx-tab-btn <?= $currentTab === 'purchases' ? 'active' : '' ?>">
                        Purchases &amp; Free Claims
                    </a>
                </div>
            <?php endif; ?>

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
                                                <a href="<?= route('business.invoices.pdf', $exchange->invoice) ?>" class="btn-action-sm trx-action-pdf" style="background:#f0fdf4;border:1px solid #86efac;color:#15803d;text-decoration:none;">
                                                    PDF
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="padding:16px 20px;">
                        <?= $exchanges->links()?->toHtml() ?>
                    </div>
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
</body>
</html>
