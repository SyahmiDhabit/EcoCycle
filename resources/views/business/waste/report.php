<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wastage Item Report &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .waste-report {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
            min-height:calc(100vh - var(--workspace-topbar-height, 82px));
            width:100%; max-width:none; box-sizing:border-box;
            background:#eaf1f5; color:#183c30; font-family:Manrope, 'DM Sans', sans-serif;
        }
        .waste-report .page-header {
            align-items: center;
            flex-wrap: wrap;
            gap: 12px 20px;
            margin-bottom: 22px;
            padding: 0 0 18px;
            border-bottom: 1px solid #dbe5d8;
        }
        .waste-report .page-header h1 {
            color:#183c30;
            font:800 clamp(28px, 3vw, 42px)/1.12 Manrope,sans-serif;
            letter-spacing:-.045em;
        }
        .waste-report .btn-search {
            min-height: 44px;
            padding: 0 20px;
            border: 1px solid #075039;
            border-radius: 999px !important;
            background: #075039;
            color: #fff;
            font-weight: 700;
            text-decoration: none;
        }
        .waste-report .btn-search:hover {
            border-color: #286a50;
            background: #286a50;
            color: #fff;
        }
        body.business-dashboard-page .waste-report .waste-report-panel {
            overflow: hidden;
            background: #fff;
            border: 1px solid #dce9e1;
            border-radius: 22px !important;
            box-shadow: 0 14px 34px rgb(30 76 57 / 7%);
        }
        .waste-report-panel h2 {
            margin: 0;
            padding: 12px clamp(16px, 2vw, 24px);
            border-bottom: 1px solid #dbe5d8;
            border-inline-start: 0;
            background: #e5f0df;
            color: #183c30;
            font-size: 17px;
        }
        .waste-report-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
            gap: 12px;
            margin: 0;
            padding: clamp(16px, 2vw, 24px);
        }
        body.business-dashboard-page .waste-report .waste-report-fields > div {
            min-width: 0;
            padding: 12px 14px;
            border: 1px solid #dce9e1;
            border-radius: 12px !important;
            background: #f6faf7;
        }
        .waste-report-fields dt {
            color: #687970;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .045em;
            text-transform: uppercase;
        }
        .waste-report-fields dd {
            margin: 5px 0 0;
            color: #183c30;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }
        .waste-tracking {
            list-style: none;
            margin: 0;
            padding: 20px clamp(16px, 2vw, 24px) 22px;
        }
        .waste-tracking-item {
            position: relative;
            padding: 0 0 18px 22px;
            border-left: 2px solid #dce9e1;
            overflow-wrap: anywhere;
        }
        .waste-tracking-item:last-child { border-left-color: transparent; padding-bottom: 0; }
        .waste-tracking-dot {
            position: absolute;
            left: -7px;
            top: 2px;
            width: 12px;
            height: 12px;
            border: 2px solid #fff;
            border-radius: 50% !important;
            background: var(--timeline-color, #18583C);
            outline: 1px solid var(--timeline-color, #18583C);
        }
        .waste-tracking-item[data-status="in_storage"] { --timeline-color: #b39854; }
        .waste-tracking-item[data-status="scheduled_pickup"] { --timeline-color: #5488a9; }
        .waste-tracking-item[data-status="sent_to_facility"] { --timeline-color: #18583C; }
        .waste-tracking-item:is([data-status="recycled"], [data-status="composted"]) { --timeline-color: #4f8062; }
        .waste-tracking strong { display: block; font-size: 13px; color: #18583C; }
        .waste-tracking-meta { margin-top: 4px; font-size: 12px; color: #687970; line-height: 1.5; }
        .waste-tracking-panel { margin-top: 16px; }
        html[data-theme="dark"] .waste-report { background:#252d32; color:#dce9e0; }
        html[data-theme="dark"] .waste-report :is(.waste-report-panel,.waste-report-fields > div,.waste-report-panel h2) {
            background:#303b40; border-color:#53615d; color:#dce9e0;
        }
        html[data-theme="dark"] .waste-report :is(.page-header h1,.waste-report-fields dd,.waste-tracking strong) { color:#dce9e0; }
        @media (max-width: 560px) {
            .waste-report .page-header { align-items: flex-start; }
            .waste-report .page-header > a { width: 100%; justify-content: center; }
            .waste-report-fields { grid-template-columns: minmax(0, 1fr); }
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
        $activeNav = 'waste';
        include resource_path('views/business/partials/sidebar.php');
        ?>
        <main class="dashboard-main-content waste-report">
            <header class="page-header">
                <div>
                    <h1>Wastage Item Report</h1>
                </div>
                <a class="btn-search" href="<?= e(route('business.waste.index')) ?>">Back</a>
            </header>
            <section class="waste-report-panel" aria-labelledby="waste-record-heading">
                <h2 id="waste-record-heading">Waste record</h2>
                <dl class="waste-report-fields">
                    <?php foreach ([
                        'Material' => $record->material_name,
                        'Category' => $record->waste_type,
                        'Quantity' => $record->quantity.' '.$record->unit,
                        'Status' => \App\Models\WasteRecord::statusLabel($record->status),
                        'Facility' => $record->facility_name,
                        'Facility location' => $record->facility_location,
                        'Recorded as diverted' => $record->is_diverted ? 'Yes' : 'No',
                        'Recorded date' => \App\Services\MalaysiaTimeFormatter::date($record->recorded_at),
                        'Facility payment' => $record->facility_payment_rm === null ? null : 'RM '.number_format((float) $record->facility_payment_rm, 2),
                        'Notes' => $record->notes,
                    ] as $label => $value): ?>
                        <div><dt><?= e($label) ?></dt><dd><?= e($value ?? '—') ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>
            <section class="waste-report-panel waste-tracking-panel" aria-labelledby="waste-tracking-heading">
                <h2 id="waste-tracking-heading">Tracking History</h2>
                <ol class="waste-tracking">
                    <?php foreach (array_reverse($record->tracking_history ?: [['status' => $record->status, 'at' => null, 'payment' => $record->facility_payment_rm]]) as $event): ?>
                        <li class="waste-tracking-item" data-status="<?= e($event['status']) ?>">
                            <span class="waste-tracking-dot" aria-hidden="true"></span>
                            <strong><?= e(\App\Models\WasteRecord::statusLabel($event['status'])) ?></strong>
                            <div class="waste-tracking-meta"><span><?= e($event['at'] ? \App\Services\MalaysiaTimeFormatter::dateTime($event['at']) : 'Previous status · date unavailable') ?></span>
                            <?php if ($event['status'] === 'sent_to_facility' && ($event['payment'] ?? null) !== null): ?>
                                <span>· Facility payment RM <?= e(number_format((float) $event['payment'], 2)) ?></span>
                            <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
        </main>
    </div>
</body>
</html>
