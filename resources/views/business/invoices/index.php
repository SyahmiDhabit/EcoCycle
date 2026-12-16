<?php
$errors = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag());
?>
<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History &amp; Receipts &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .history-table-wrap {
            background: #ffffff;
            border: 1px solid #dbe5d8;
            border-radius: 18px;
            overflow-x: auto;
            box-shadow: 0 8px 24px rgba(31, 69, 39, .05);
        }
        .status-tag {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .status-paid { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .status-free { background: #f4ead6; color: #382b23; border: 1px solid #c5a66b; }
        .status-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .status-failed { background: #f7e9e5; color: #8b4633; border: 1px solid #d9a596; }
        .status-cancelled { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .status-refunded { background: #e8f0e7; color: #18583c; border: 1px solid #a9c3a9; }
        .type-tag {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #a9c3a9;
            background: #e8f0e7;
            color: #18583c;
        }
        .type-tag-free {
            border-color: #c5a66b;
            background: #f4ead6;
            color: #382b23;
        }
        .btn-rect-primary {
            display: inline-flex;
            align-items: center;
            padding: 0 15px;
            min-height: 38px;
            background: #18583c;
            border: 1px solid #18583c;
            color: #ffffff;
            text-decoration: none;
            font-size: 11.5px;
            font-weight: 700;
            border-radius: 999px;
            cursor: pointer;
            white-space: nowrap;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
        }
        .btn-rect-primary:hover {
            background: #12452f;
            border-color: #12452f;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(24, 88, 60, .18);
        }
        .btn-rect-outline {
            display: inline-flex;
            align-items: center;
            padding: 0 14px;
            min-height: 38px;
            background: #ffffff;
            border: 1px solid #a9c3a9;
            color: #18583c;
            text-decoration: none;
            font-size: 11.5px;
            font-weight: 600;
            border-radius: 999px;
            cursor: pointer;
            white-space: nowrap;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
        }
        .btn-rect-outline:hover {
            background: #e8f0e7;
            border-color: #18583c;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(24, 88, 60, .1);
        }
        .receipts-workspace .receipt-action-verify,
        .receipts-workspace .receipt-action-view {
            background: #f4ead6 !important;
            border-color: #c5a66b !important;
            color: #382b23 !important;
        }
        .receipts-workspace .receipt-action-verify:hover,
        .receipts-workspace .receipt-action-view:hover {
            background: #ecdfc2 !important;
            border-color: #a98b55 !important;
        }
        .receipts-workspace {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
        }
        .receipts-workspace .page-header {
            margin-bottom: 22px;
            padding: 0 0 18px;
            border: 0;
            border-bottom: 1px solid #dbe5d8;
        }
        .receipts-workspace .page-header h1 {
            color: #18583c;
            font-size: clamp(26px, 3vw, 40px);
            letter-spacing: -.04em;
        }
        .receipts-workspace .page-header p {
            max-width: 860px;
            color: #756b60;
            line-height: 1.55;
        }
        .history-table-wrap {
            box-shadow: 0 8px 24px rgba(31, 69, 39, .05);
        }
        .receipts-workspace .history-table-wrap .directory-table {
            min-width: 720px;
        }
        .history-table-wrap .directory-table th {
            background: #eef5eb;
            color: #516556;
        }
        .receipts-workspace :is(.btn-rect-primary, .btn-rect-outline) {
            justify-content: center;
            border-radius: 999px !important;
        }
        .receipts-workspace .btn-rect-outline {
            border-color: #a9c3a9;
            color: #18583c;
        }
        .receipts-workspace .btn-rect-outline:hover {
            background: #e8f0e7;
            border-color: #18583c;
        }
        .receipts-workspace :is(a, .history-table-wrap):focus-visible {
            outline: 2px solid #c5a66b;
            outline-offset: 2px;
        }
        .receipt-history-section + .receipt-history-section {
            margin-top: 26px;
        }
        .receipt-history-section h2 {
            margin: 0 0 12px;
            color: #18583c;
            font: 700 19px var(--font-display);
        }
        .receipts-workspace .receipt-flash-message,
        .receipts-workspace .receipt-error-message {
            border-radius: 14px !important;
        }
        .receipt-action-group {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }
        .receipt-empty-state {
            padding: 48px 24px;
            text-align: center;
        }
        @media (max-width: 640px) {
            .receipts-workspace .page-header {
                margin-bottom: 18px;
            }
            .receipt-action-group {
                gap: 6px;
            }
            .receipt-action-group :is(a, button) {
                padding-inline: 12px;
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
            $activeNav = 'invoices';
            include resource_path('views/business/partials/sidebar.php');
        ?>

        <main class="dashboard-main-content receipts-workspace">
            <header class="page-header">
                <div class="section-header-title">
                    <h1>Transaction History &amp; Receipts</h1>
                    <p>View your Marketplace Sell and Free transactions, complete pending payments, and download PDF receipts.</p>
                </div>
            </header>

            <?php if (session('status')): ?>
                <div class="receipt-flash-message" style="background:#eef6ed;border:1px solid #b9dec0;border-left:3px solid #176b40;color:#143825;padding:12px 18px;border-radius:0;font-size:13px;margin-bottom:20px;font-weight:600;">
                    <?= e(session('status')) ?>
                </div>
            <?php endif; ?>

            <?php if ($errors->any()): ?>
                <div class="receipt-error-message" style="background:#fff5f4;border:1px solid #fed7d2;border-left:3px solid #b91c1c;color:#b91c1c;padding:12px 18px;border-radius:0;font-size:13px;margin-bottom:20px;font-weight:600;">
                    <?= e($errors->first()) ?>
                </div>
            <?php endif; ?>

            <?php foreach ([
                ['purchase-receipts', 'Purchases & Free Claims', $purchaseOrders, 'No purchases or claims yet', 'Your payments and receipts as a buyer will appear here.'],
                ['sales-receipts', 'Sales', $salesOrders, 'No sales yet', 'Your Marketplace orders and receipts as a seller will appear here.'],
            ] as [$headingId, $heading, $orders, $emptyTitle, $emptyMessage]): ?>
                <section class="receipt-history-section" aria-labelledby="<?= $headingId ?>">
                    <h2 id="<?= $headingId ?>"><?= e($heading) ?></h2>
                    <div class="history-table-wrap" role="region" aria-labelledby="<?= $headingId ?>" tabindex="0">
                        <?php if ($orders->isNotEmpty()): ?>
                            <table class="directory-table" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Type</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th style="text-align:right;">Receipt / Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order):
                                        $isBuyer = ($order->requester_business_id === $business->id);
                                        $isFree = ($order->resolvedListingType() === 'free') || (float) $order->total_price <= 0;
                                        $typeLabel = $isFree ? 'Free' : 'Sell';
                                        $qtyFormatted = rtrim(rtrim(number_format((float) $order->quantity, 2, '.', ''), '0'), '.');
                                        $itemTitle = $order->invoice?->item_name ?: ($order->item?->name ?: ($order->item?->title ?: 'Material #' . $order->item_id));

                                        $rawStatus = $order->normalizedPaymentStatus();
                                        $statusLabel = $order->paymentStatusLabel();
                                        $statusClass = match ($rawStatus) {
                                            'free' => 'status-free',
                                            'paid' => 'status-paid',
                                            'failed' => 'status-failed',
                                            'cancelled' => 'status-cancelled',
                                            'refunded' => 'status-refunded',
                                            default => 'status-pending',
                                        };
                                        $totalDisplay = 'RM '.number_format($isFree ? 0.00 : (($isBuyer && $order->payment) ? (float) $order->payment->amount : (float) $order->total_price), 2);
                                        $dateDisplay = $order->created_at ? \App\Services\MalaysiaTimeFormatter::date($order->created_at) : '';
                                    ?>
                                        <tr>
                                            <td>
                                                <strong style="color:#143825;font-size:13.5px;"><?= e($itemTitle) ?></strong>
                                                <span style="display:block;font-size:11.5px;color:var(--text-muted);"><?= e($qtyFormatted) ?> <?= e($order->unit) ?></span>
                                            </td>
                                            <td>
                                                <span class="type-tag <?= $isFree ? 'type-tag-free' : '' ?>"><?= e($typeLabel) ?></span>
                                            </td>
                                            <td style="font-weight:700;color:#113624;white-space:nowrap;">
                                                <?= e($totalDisplay) ?>
                                            </td>
                                            <td>
                                                <span class="status-tag <?= $statusClass ?>"><?= e($statusLabel) ?></span>
                                            </td>
                                            <td style="font-size:12.5px;color:#334155;white-space:nowrap;">
                                                <?= e($dateDisplay) ?>
                                            </td>
                                            <td style="text-align:right;">
                                                <div class="receipt-action-group">
                                                    <?php if ($isBuyer && ! $isFree && $order->requiresStripePayment() && ! in_array($rawStatus, ['paid', 'refunded'], true)): ?>
                                                        <a href="<?= route('business.orders.checkout', $order) ?>" class="btn-rect-primary">
                                                            Pay Now
                                                        </a>
                                                        <?php if ($order->latestPayment?->stripe_checkout_session_id): ?>
                                                            <a href="<?= route('business.orders.verify-payment', $order) ?>" class="btn-rect-outline receipt-action-verify" style="background:#f0fdf4;border-color:#86efac;color:#15803d;font-weight:700;" title="Check payment status with Stripe">
                                                                Verify Payment
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endif; ?>

                                                    <?php if ($order->invoice): ?>
                                                        <a href="<?= route('business.invoices.show', $order->invoice) ?>" class="btn-rect-outline receipt-action-view">
                                                            View Receipt
                                                        </a>
                                                        <a href="<?= route('business.invoices.pdf', $order->invoice) ?>" class="btn-rect-primary">
                                                            Download PDF
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div style="padding:16px 20px;">
                                <?= $orders->links()?->toHtml() ?>
                            </div>
                        <?php else: ?>
                            <div class="receipt-empty-state">
                                <h4 style="margin:0 0 6px;color:#143825;font-size:16px;"><?= e($emptyTitle) ?></h4>
                                <p style="margin:0 0 18px;color:var(--text-secondary);font-size:13px;"><?= e($emptyMessage) ?></p>
                                <a href="<?= route('business.marketplace') ?>" class="btn-rect-primary">Browse Marketplace</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </main>
    </div>
</body>
</html>
