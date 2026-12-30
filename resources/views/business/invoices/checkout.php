<?php

use App\Services\InvoiceService;
use Illuminate\Support\ViewErrorBag;

$errors = $errors ?? session('errors', new ViewErrorBag);
$item = $exchange->item;
$listingType = $exchange->resolvedListingType();
$isFree = in_array($listingType, ['free', 'lend'], true) || (float) $exchange->total_price <= 0;
$typeLabel = $exchange->listingTypeLabel();
$qtyFormatted = rtrim(rtrim(number_format((float) $exchange->quantity, 2, '.', ''), '0'), '.').' '.$exchange->unit;
$itemName = $exchange->item_name ?: ($exchange->invoice?->item_name ?: ($item?->name ?: ($item?->title ?: 'Material')));
$itemPhoto = $item ? $item->getPrimaryImage() : null;
$sellerName = trim((string) ($exchange->seller_business_name ?: ($exchange->provider?->business_name ?: ($exchange->provider?->name ?? 'Seller Business'))));
$sellerAddressDisplay = trim((string) ($sellerAddress ?? '')) ?: app(InvoiceService::class)->resolveSellerAddress($exchange);
$unitPriceDisplay = 'RM '.number_format($isFree ? 0.00 : (float) $unitPrice, 2).' / '.$exchange->unit;

$rawStatus = $exchange->normalizedPaymentStatus();
$statusLabel = $exchange->paymentStatusLabel();
$statusClass = match ($rawStatus) {
    'paid' => 'status-paid',
    'free' => 'status-free',
    'failed' => 'status-failed',
    'cancelled' => 'status-cancelled',
    'refunded' => 'status-refunded',
    default => 'status-pending',
};
$totalDisplay = 'RM '.number_format($isFree ? 0.00 : (float) $feeQuote['total'], 2);
?>
<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Information &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .checkout-workspace {
            padding-block: clamp(24px, 3vw, 38px) 52px;
        }
        .checkout-workspace > :is(.page-header, .pay-notice, .pay-card) {
            width: 100%;
            max-width: 1080px;
            margin-inline: auto;
        }
        .checkout-workspace .page-header {
            margin-bottom: 20px;
            padding: 0 0 18px;
            border-bottom: 1px solid #dbe5d8;
        }
        .checkout-workspace .page-header h1 {
            color: #18583C;
            font-size: clamp(27px, 3vw, 38px);
            letter-spacing: -.035em;
        }
        .checkout-workspace .page-header p {
            margin: 7px 0 0;
            color: #68796d;
        }
        .checkout-workspace .pay-notice {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 18px;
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
        .pay-notice-error {
            border-color: #e8c7c4;
            border-inline-start-color: #a52832;
            background: #fff5f2;
            color: #8e2930;
        }
        .checkout-workspace .pay-card {
            overflow: hidden;
            border: 1px solid #dbe5d8;
            border-radius: 18px !important;
            background: #fff;
            box-shadow: 0 12px 30px rgba(31, 69, 39, .08);
        }
        .pay-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px 16px;
            padding: 16px clamp(16px, 3vw, 26px);
            border-bottom: 1px solid #c9d8c8;
            background: #143825;
            color: #fff;
        }
        .pay-card-title {
            font-size: 15px;
            font-weight: 700;
        }
        .checkout-order-reference {
            color: #d8e6d6;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .03em;
        }
        .pay-card-body {
            padding: clamp(16px, 3vw, 28px);
            background: #fffdf8;
        }
        .checkout-workspace .checkout-seller-card {
            margin-bottom: 16px;
            padding: 15px 17px;
            border: 1px solid #e3dbc8;
            border-inline-start: 4px solid #C5A66B;
            border-radius: 12px !important;
            background: #f8f5ed;
        }
        .checkout-seller-label {
            margin-bottom: 5px;
            color: #766b5d;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .checkout-seller-name {
            margin-bottom: 3px;
            color: #18583C;
            font-size: 15px;
            font-weight: 800;
        }
        .checkout-seller-address {
            color: #68796d;
            font-size: 12.5px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }
        .checkout-workspace .checkout-item-preview {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 18px;
            padding: 13px 15px;
            border: 1px solid #dbe5d8;
            border-radius: 12px !important;
            background: #fff;
        }
        .checkout-workspace .checkout-item-photo {
            width: 82px;
            height: 82px;
            flex: 0 0 82px;
            border: 1px solid #e3dbc8;
            border-radius: 10px !important;
            background: #f3f0e8;
            object-fit: cover;
        }
        .checkout-item-name {
            color: #173d2a;
            font-size: 15px;
            font-weight: 700;
        }
        .checkout-item-meta {
            margin-top: 4px;
            color: #68796d;
            font-size: 12.5px;
        }
        .checkout-workspace .pay-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 22px;
            overflow: hidden;
            border: 1px solid #dbe5d8;
            border-radius: 12px !important;
        }
        .pay-table th {
            width: 36%;
            text-align: left;
            padding: 13px 16px;
            border-bottom: 1px solid #dbe5d8;
            background: #edf3e9;
            font-size: 12px;
            font-weight: 700;
            color: #18583C;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .pay-table td {
            padding: 13px 16px;
            border-bottom: 1px solid #e6e8df;
            background: #fff;
            font-size: 14px;
            font-weight: 600;
            color: #382B23;
            overflow-wrap: anywhere;
        }
        .pay-table tr:last-child :is(th, td) {
            border-bottom: 0;
        }
        .pay-table .checkout-total-row :is(th, td) {
            border-top: 2px solid #C5A66B;
            background: #f3ead6;
            color: #382B23;
        }
        .pay-table .checkout-total-row td {
            color: #18583C;
            font-size: 18px;
            font-weight: 800;
        }
        .checkout-workspace .status-tag {
            display: inline-flex;
            align-items: center;
            min-height: 28px;
            padding: 4px 11px;
            border-radius: 999px !important;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-paid { background: #e8f3e6; color: #18583C; border: 1px solid #bcd4c3; }
        .status-free { background: #f3ead6; color: #604638; border: 1px solid #d9c9aa; }
        .status-pending { background: #f7f0e1; color: #6c5127; border: 1px solid #DECDA8; }
        .status-failed { background: #fff5f2; color: #8e2930; border: 1px solid #e8c7c4; }
        .status-cancelled { background: #f1f0eb; color: #62564a; border: 1px solid #d8ccba; }
        .status-refunded { background: #f3ead6; color: #604638; border: 1px solid #d9c9aa; }
        .pay-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .checkout-payment-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkout-workspace .btn-pay-primary {
            padding: 11px 24px;
            background: #18583C;
            border: 1px solid #18583C;
            color: #fff;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border-radius: 999px !important;
            transition: background-color .16s ease, border-color .16s ease, transform .16s ease;
        }
        .btn-pay-primary:hover {
            border-color: #382B23;
            background: #382B23;
            transform: translateY(-1px);
        }
        .checkout-workspace .btn-pay-secondary {
            padding: 10px 18px;
            background: #fffdf8;
            border: 1px solid #C5A66B;
            color: #382B23;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border-radius: 999px !important;
            transition: background-color .16s ease, border-color .16s ease, color .16s ease;
        }
        .btn-pay-secondary:hover {
            background: #f3ead6;
            border-color: #ad8c58;
            color: #382B23;
        }
        .checkout-workspace :is(.btn-pay-primary, .btn-pay-secondary) {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            white-space: nowrap;
        }
        .checkout-workspace :is(a, button):focus-visible {
            outline: 2px solid #C5A66B;
            outline-offset: 3px;
        }
        body.business-dashboard-page .checkout-workspace {
            background:#eaf1f5 !important;
            color:#183c30;
        }
        .checkout-workspace .pay-notice {
            border:1px solid #c8dccb;
            border-radius:16px !important;
            background:#e5f0df;
            color:#183c30;
        }
        .checkout-workspace .pay-notice-error {
            background:#fff5f2; border-color:#e8c7c4; color:#8e2930;
        }
        .checkout-workspace .pay-card {
            border:1px solid #dce9e1;
            border-radius:24px !important;
            box-shadow:0 14px 34px rgb(30 76 57 / 8%);
        }
        .checkout-workspace .pay-card-header {
            background:radial-gradient(ellipse at 100% 0%, #39795b, transparent 65%), #075039;
            padding:19px clamp(18px, 3vw, 28px);
            border-bottom:1px solid #65bb91;
        }
        .checkout-workspace .pay-card-title { font-size:18px; font-weight:800; }
        .checkout-workspace .pay-card-body {
            background:#fffdf5;
            padding:clamp(16px, 3vw, 28px);
        }
        .checkout-workspace .checkout-seller-card {
            background:linear-gradient(120deg,#fff5dc,#e5f0df);
            border:1px solid #c8ddc4;
            border-radius:16px !important;
            padding:16px 18px;
        }
        .checkout-workspace .checkout-seller-label { font-size:11px; color:#53695a; }
        .checkout-workspace .checkout-item-preview {
            border:1px solid #dce9e1;
            border-radius:16px !important;
            padding:16px;
            box-shadow:0 5px 16px rgb(38 79 48 / 6%);
        }
        .checkout-workspace .checkout-item-photo { border-radius:12px !important; }
        .checkout-workspace .pay-table {
            border-color:#dce9e1;
            border-radius:16px !important;
        }
        .checkout-workspace .pay-table th {
            background:#e5f0df; color:#075039; border-color:#dce9e1;
        }
        .checkout-workspace .pay-table td {
            color:#183c30; border-color:#dce9e1;
        }
        .checkout-workspace .pay-table .checkout-total-row :is(th,td) {
            border-top:1px solid #c8ddc4; background:#e5f0df; color:#075039;
        }
        .checkout-workspace .pay-table .checkout-total-row td {
            background:#fff;
        }
        .checkout-workspace .btn-pay-secondary {
            border-color:#cbded4; background:#fff; color:#183c30;
        }
        .checkout-workspace .btn-pay-primary { background:#075039; border-color:#075039; }
        .checkout-workspace .btn-pay-primary:hover { background:#286a50; border-color:#286a50; }
        html[data-theme="dark"] body.business-dashboard-page .checkout-workspace {
            background:#252d32 !important; color:#dce9e0;
        }
        html[data-theme="dark"] .checkout-workspace :is(.pay-card,.pay-card-body,.checkout-item-preview,.pay-table td) {
            background:#303b40; color:#dce9e0; border-color:#53615d;
        }
        html[data-theme="dark"] .checkout-workspace :is(.checkout-seller-card,.pay-table th,.pay-table .checkout-total-row td,.pay-notice:not(.pay-notice-error)) {
            background:#394b42; color:#dce9e0; border-color:#53615d;
        }
        html[data-theme="dark"] .checkout-workspace :is(.checkout-seller-name,.checkout-seller-label,.checkout-seller-address,.checkout-item-name,.checkout-item-meta) {
            color:#dce9e0;
        }
        @media (max-width: 640px) {
            .pay-card-body { padding: 16px; }
            .pay-table,
            .pay-table tbody,
            .pay-table tr { display: block; }
            .pay-table tr { border-bottom: 1px solid #e6e8df; }
            .pay-table tr:last-child { border-bottom: 0; }
            .pay-table th,
            .pay-table td {
                display: block;
                width: 100%;
                padding: 9px 12px;
                border: 0;
            }
            .pay-table td { padding-top: 0; }
            .pay-table .checkout-total-row td { padding-top: 4px; }
            .pay-actions { align-items: stretch; }
            .pay-actions > *,
            .checkout-payment-actions,
            .checkout-payment-actions > *,
            .checkout-payment-actions form { width: 100%; }
            .checkout-payment-actions { flex-direction: column; }
            .checkout-workspace :is(.btn-pay-primary, .btn-pay-secondary) { width: 100%; }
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

        <main class="dashboard-main-content checkout-workspace">
            <header class="page-header">
                <div class="section-header-title">
                    <h1>Payment Information</h1>
                    <p>Review your order summary and complete payment.</p>
                </div>
            </header>

            <?php if (session('status')) { ?>
                <div class="pay-notice" role="status">
                    <?= e(session('status')) ?>
                </div>
            <?php } ?>

            <?php if ($errors->any()) { ?>
                <div class="pay-notice pay-notice-error" role="alert">
                    <?= e($errors->first()) ?>
                </div>
            <?php } ?>

            <div class="pay-card">
                <div class="pay-card-header">
                    <strong class="pay-card-title">Order Checkout Summary</strong>
                    <span class="checkout-order-reference"><?= e($exchange->resolvedOrderReference()) ?></span>
                </div>

                <div class="pay-card-body">
                    <!-- Seller Information displayed clearly at the top -->
                    <div class="checkout-seller-card">
                        <div class="checkout-seller-label">Seller Information</div>
                        <div class="checkout-seller-name"><?= e($sellerName) ?></div>
                        <div class="checkout-seller-address"><?= e($sellerAddressDisplay) ?></div>
                    </div>

                    <?php if ($itemPhoto) { ?>
                        <div class="checkout-item-preview">
                            <img class="checkout-item-photo" src="<?= e($itemPhoto) ?>" alt="<?= e($itemName) ?>" loading="lazy">
                            <div>
                                <div class="checkout-item-name"><?= e($itemName) ?></div>
                                <div class="checkout-item-meta">Quantity Selected: <strong><?= e($qtyFormatted) ?></strong> &middot; <?= e($unitPriceDisplay) ?></div>
                            </div>
                        </div>
                    <?php } ?>

                    <table class="pay-table">
                        <tbody>
                            <tr>
                                <th>Item Name</th>
                                <td><?= e($itemName) ?></td>
                            </tr>
                            <tr>
                                <th>Quantity Selected</th>
                                <td><?= e($qtyFormatted) ?></td>
                            </tr>
                            <tr>
                                <th>Listing Type</th>
                                <td><?= e($typeLabel) ?></td>
                            </tr>
                            <tr>
                                <th>Price per Unit (RM)</th>
                                <td><?= e($unitPriceDisplay) ?></td>
                            </tr>
                            <tr>
                                <th>Material Subtotal (RM)</th>
                                <td>RM <?= number_format((float) $feeQuote['subtotal'], 2) ?></td>
                            </tr>
                            <tr class="checkout-fee-row">
                                <th>Platform Fee</th>
                                <td>RM <?= number_format((float) $feeQuote['fee'], 2) ?></td>
                            </tr>
                            <tr class="checkout-total-row">
                                <th>Total Amount (RM)</th>
                                <td><?= e($totalDisplay) ?></td>
                            </tr>
                            <tr class="checkout-status-row">
                                <th>Payment Status</th>
                                <td><span class="status-tag <?= $statusClass ?>"><?= e($statusLabel) ?></span></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="pay-actions">
                        <a href="<?= route('business.orders.show', $exchange) ?>" class="btn-pay-secondary">
                            &larr; Order Details
                        </a>

                        <div class="checkout-payment-actions">
                            <?php if (! $isFree && $exchange->requiresStripePayment() && ! in_array($rawStatus, ['paid', 'refunded'], true)) { ?>
                                <form method="POST" action="<?= route('business.payments.stripe.checkout', $exchange) ?>" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <?php if (config('demo.enabled')) { ?>
                                        <p class="pay-notice">LOCAL DEMO: Simulate this payment locally. No card details, Stripe charge or external email.</p>
                                    <?php } ?>
                                    <button type="submit" class="btn-pay-primary">
                                        <?= config('demo.enabled') ? 'Simulate payment (Local Demo)' : 'Continue' ?>
                                    </button>
                                </form>
                            <?php } elseif ($exchange->invoice) { ?>
                                <a href="<?= route('business.invoices.show', $exchange->invoice) ?>" class="btn-pay-secondary">
                                    View Receipt
                                </a>
                                <a href="<?= route('business.invoices.pdf', $exchange->invoice) ?>" class="btn-pay-primary">
                                    Download PDF
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
