<?php
$buyerName = trim((string) ($invoice->buyer_business_name ?: ($invoice->buyer?->business_name ?: ($invoice->buyer?->name ?? 'Buyer Business'))));
$sellerName = trim((string) ($invoice->seller_business_name ?: ($invoice->seller?->business_name ?: ($invoice->seller?->name ?? 'Seller Business'))));

$sellerAddress = trim((string) ($invoice->seller_address ?? ''));
if ($sellerAddress === '' && $invoice->exchange) {
    $sellerAddress = app(\App\Services\InvoiceService::class)->resolveSellerAddress($invoice->exchange);
}
$sellerContact = trim((string) ($invoice->seller_contact ?? ''));
if ($sellerContact === '' && $invoice->seller) {
    $sellerContact = trim(implode(' | ', array_filter([
        trim((string) ($invoice->seller->business_phone ?? '')),
        trim((string) ($invoice->seller->email ?? '')),
    ])));
}
$buyerContact = trim((string) ($invoice->buyer_contact ?? ''));
if ($buyerContact === '' && $invoice->buyer) {
    $buyerContact = trim(implode(' | ', array_filter([
        trim((string) ($invoice->buyer->business_phone ?? '')),
        trim((string) ($invoice->buyer->email ?? '')),
    ])));
}

$pickupAddress = trim((string) ($invoice->pickup_address ?? ''));
if ($pickupAddress === '' && $invoice->exchange) {
    $pickupAddress = app(\App\Services\InvoiceService::class)->resolvePickupAddress($invoice->exchange);
}
if ($pickupAddress === '') {
    $pickupAddress = 'To be confirmed with seller';
}

$statusLabel = $invoice->statusLabel();
$qtyFormatted = $invoice->formattedQuantity();
$purchaseDate = $invoice->payment?->paid_at ?? $invoice->issued_at;
$dateFormatted = $purchaseDate
    ? \App\Services\MalaysiaTimeFormatter::dateTime($purchaseDate)
    : \App\Services\MalaysiaTimeFormatter::date(now(\App\Services\MalaysiaTimeFormatter::TIMEZONE));
$unitPriceFormatted = $invoice->formattedUnitPrice();
$totalFormatted = $invoice->formattedTotal();
$paymentRef = trim((string) ($invoice->payment_reference ?: ($invoice->payment?->referenceDisplay() ?: ($invoice->exchange?->payment_reference ?: 'N/A'))));
?>
<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoCycle Receipt <?= e($invoice->invoice_number) ?></title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .receipt-workspace {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 980px) / 2));
        }
        .receipt-toolbar {
            max-width: 860px;
            margin: 0 auto 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .receipt-paper {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #dbe5d8;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(31, 69, 39, .07);
        }
        .receipt-header {
            background: #18583c;
            color: #ffffff;
            padding: 22px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            border-bottom: 4px solid #c5a66b;
        }
        .receipt-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .receipt-logo-box {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            background: #ffffff;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            box-sizing: border-box;
        }
        .receipt-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .receipt-body {
            padding: 26px 28px;
        }
        .receipt-parties {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .receipt-party-card {
            padding: 16px 18px;
            border: 1px solid #dbe5d8;
            border-radius: 14px;
            background: #f5f8f2;
        }
        .receipt-party-card--buyer {
            background: #fbf8f1;
        }
        .receipt-party-label {
            margin-bottom: 6px;
            color: #756b60;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .receipt-party-name {
            margin-bottom: 4px;
            color: #18583c;
            font-size: 14px;
            font-weight: 700;
        }
        .receipt-party-detail {
            color: #62594f;
            font-size: 12.5px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }
        .receipt-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            border: 1px solid #dbe5d8;
            border-radius: 14px;
        }
        .receipt-table th {
            width: 38%;
            text-align: left;
            padding: 12px 16px;
            background: #eef3e9;
            border-bottom: 1px solid #dbe5d8;
            font-size: 12px;
            font-weight: 700;
            color: #62594f;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            vertical-align: top;
        }
        .receipt-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #dbe5d8;
            border-left: 1px solid #dbe5d8;
            font-size: 13.5px;
            color: #382b23;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }
        .receipt-table tr:last-child :is(th, td) {
            border-bottom: 0;
        }
        .receipt-total-row th,
        .receipt-total-row td {
            background: #e8f0e7;
            color: #18583c;
            font-weight: 800;
            font-size: 15px;
        }
        .receipt-footer {
            margin-top: 18px;
            padding-top: 12px;
            border-top: 1px solid #dbe5d8;
            font-size: 11.5px;
            color: #756b60;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn-rcp-primary {
            min-height: 42px;
            padding: 0 18px;
            background: #18583c;
            border: 1px solid #18583c;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border-radius: 999px;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
        }
        .btn-rcp-secondary {
            min-height: 42px;
            padding: 0 17px;
            background: #ffffff;
            border: 1px solid #a9c3a9;
            color: #18583c;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border-radius: 999px;
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease;
        }
        .receipt-toolbar-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .receipt-toolbar :is(.btn-rcp-primary, .btn-rcp-secondary) {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            font-family: inherit;
            border-radius: 999px !important;
        }
        .receipt-toolbar .btn-rcp-primary {
            background: #18583c;
            border-color: #18583c;
        }
        .receipt-toolbar .btn-rcp-primary:hover {
            background: #12452f;
            border-color: #12452f;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(24, 88, 60, .18);
        }
        .receipt-toolbar .btn-rcp-secondary {
            border-color: #a9c3a9;
            color: #18583c;
        }
        .receipt-toolbar .btn-rcp-secondary:hover {
            background: #e8f0e7;
            border-color: #18583c;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(24, 88, 60, .1);
        }
        .receipt-toolbar .receipt-action-print {
            background: #f4ead6;
            border-color: #c5a66b;
            color: #382b23;
        }
        .receipt-toolbar .receipt-action-print:hover {
            background: #ecdfc2;
            border-color: #a98b55;
        }
        .receipt-status-pill {
            padding: 6px 13px !important;
            border: 1px solid #c5a66b !important;
            border-radius: 999px !important;
            background: #f4ead6 !important;
            color: #382b23 !important;
        }
        .receipt-workspace .receipt-flash {
            border-radius: 14px !important;
        }
        @media (max-width: 640px) {
            .receipt-workspace {
                padding-inline: 18px;
            }
            .receipt-toolbar {
                gap: 10px;
            }
            .receipt-toolbar-actions {
                width: 100%;
            }
            .receipt-toolbar-actions :is(a, button) {
                flex: 1 1 auto;
                padding-inline: 12px;
            }
            .receipt-paper {
                border-radius: 16px;
            }
            .receipt-body {
                padding: 18px 16px;
            }
            .receipt-header {
                padding: 18px 16px;
            }
            .receipt-parties {
                grid-template-columns: minmax(0, 1fr);
            }
            .receipt-table th,
            .receipt-table td {
                padding: 10px 11px;
                font-size: 12px;
            }
            .receipt-table th {
                width: 42%;
            }
        }
        .receipt-toolbar :is(a, button):focus-visible {
            outline: 2px solid #c5a66b;
            outline-offset: 2px;
        }
        @media print {
            .dashboard-topbar,
            .dashboard-sidebar,
            .sidebar-backdrop,
            .receipt-toolbar,
            .status-banner-screen {
                display: none !important;
            }
            .dashboard-layout,
            .dashboard-main-content {
                margin: 0 !important;
                padding: 0 !important;
            }
            .receipt-paper {
                border: none !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border-radius: 0 !important;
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

        <main class="dashboard-main-content receipt-workspace">
            <?php if (session('status')): ?>
                <div class="status-banner-screen receipt-flash" style="max-width:860px;margin:0 auto 16px;background:#eef6ed;border:1px solid #b9dec0;border-left:3px solid #176b40;color:#143825;padding:12px 16px;font-size:13px;font-weight:600;">
                    <?= e(session('status')) ?>
                </div>
            <?php endif; ?>

            <div class="receipt-toolbar">
                <div class="receipt-toolbar-actions">
                    <a href="<?= route('business.invoices.index') ?>" class="btn-rcp-secondary receipt-action-back">
                        Back to Receipts
                    </a>
                    <?php if ($invoice->exchange): ?>
                        <a href="<?= route('business.orders.show', $invoice->exchange) ?>" class="btn-rcp-primary receipt-action-track">
                            Track Order
                        </a>
                    <?php endif; ?>
                </div>
                <div class="receipt-toolbar-actions">
                    <a href="<?= route('business.invoices.pdf', ['invoice' => $invoice, 'inline' => 1]) ?>" class="btn-rcp-secondary receipt-action-print" target="_blank" rel="noopener" aria-label="Print Receipt (opens PDF in a new tab)">
                        Print Receipt
                    </a>
                    <a href="<?= route('business.invoices.pdf', $invoice) ?>" class="btn-rcp-primary receipt-action-download">
                        Download PDF
                    </a>
                </div>
            </div>

            <div class="receipt-paper">
                <div class="receipt-header">
                    <div class="receipt-brand">
                        <span class="receipt-logo-box">
                            <img src="/images/figma/ecocycle-leaf.svg" alt="EcoCycle Logo">
                        </span>
                        <div>
                            <div style="font-size:20px;font-weight:800;">EcoCycle Receipt</div>
                            <div style="font-size:12px;color:#cde0d3;">EcoCycle Malaysia Marketplace</div>
                        </div>
                    </div>
                    <span class="receipt-status-pill" style="padding:5px 12px;border:1px solid #86efac;background:#1d4d34;color:#ffffff;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;">
                        <?= e($statusLabel) ?>
                    </span>
                </div>

                <div class="receipt-body">
                    <!-- Seller & Buyer Information Grid -->
                    <div class="receipt-parties">
                        <div class="receipt-party-card">
                            <div class="receipt-party-label">Seller Information</div>
                            <div class="receipt-party-name"><?= e($sellerName) ?></div>
                            <?php if ($sellerAddress !== ''): ?>
                                <div class="receipt-party-detail" style="margin-bottom:4px;"><?= e($sellerAddress) ?></div>
                            <?php endif; ?>
                            <?php if ($sellerContact !== ''): ?>
                                <div class="receipt-party-detail" style="font-size:12px;"><?= e($sellerContact) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="receipt-party-card receipt-party-card--buyer">
                            <div class="receipt-party-label">Buyer Information</div>
                            <div class="receipt-party-name"><?= e($buyerName) ?></div>
                            <?php if ($buyerContact !== ''): ?>
                                <div class="receipt-party-detail" style="font-size:12px;"><?= e($buyerContact) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <table class="receipt-table">
                        <tbody>
                            <tr>
                                <th>Receipt ID</th>
                                <td style="font-family:monospace;font-weight:700;"><?= e($invoice->invoice_number) ?></td>
                            </tr>
                            <tr>
                                <th>Payment ID / Reference</th>
                                <td style="font-family:monospace;"><?= e($paymentRef) ?></td>
                            </tr>
                            <tr>
                                <th>Purchase Date</th>
                                <td><?= e($dateFormatted) ?></td>
                            </tr>
                            <tr>
                                <th>Item Name</th>
                                <td style="font-weight:700;"><?= e($invoice->item_name) ?></td>
                            </tr>
                            <tr>
                                <th>Quantity and Unit</th>
                                <td><?= e($qtyFormatted) ?></td>
                            </tr>
                            <tr>
                                <th>Price per Unit (RM)</th>
                                <td><?= e($unitPriceFormatted) ?></td>
                            </tr>
                            <tr class="receipt-total-row">
                                <th>Material Subtotal (RM)</th>
                                <td>RM <?= number_format((float) ($invoice->payment?->material_subtotal ?? ((float) $invoice->quantity * (float) $invoice->unit_price)), 2) ?></td>
                            </tr>
                            <tr>
                                <th>Platform transaction fee (<?= number_format((float) ($invoice->payment?->platform_fee_rate ?? 0), 2) ?>%)</th>
                                <td>RM <?= number_format((float) ($invoice->payment?->platform_fee_amount ?? 0), 2) ?></td>
                            </tr>
                            <tr>
                                <th>Total Amount (RM)</th>
                                <td><?= e($totalFormatted) ?></td>
                            </tr>
                            <tr>
                                <th>Collection / Pickup Address</th>
                                <td><?= e($pickupAddress) ?></td>
                            </tr>
                            <tr>
                                <th>Payment Status</th>
                                <td style="font-weight:700;color:#15803d;"><?= e($statusLabel) ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="receipt-footer">
                        <span>EcoCycle Malaysia &middot; Electronic Transaction Receipt</span>
                        <span>Currency: MYR</span>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
