<?php

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** @var User $business */
/** @var string $businessAddress */
/** @var array{lat: float, lng: float} $businessCoords */
/** @var Collection<int, Item> $items */
/** @var Item|null $selectedItem */
/** @var array<string, mixed>|null $initialAnalysis */
/** @var array<string, float> $defaultCoords */
/** @var array<int, array<string, mixed>> $nearbyCentres */

$companyName = $business->business_name ?: ($business->name ?? 'EcoCycle Business');
$businessAddress = $businessAddress ?? trim(implode(', ', array_filter([
    $business->registered_address,
    $business->postcode,
    $business->city,
    $business->state,
]))) ?: 'Registered Company Premises';
$businessCoords = $businessCoords ?? ($defaultCoords ?? ['lat' => 3.0738, 'lng' => 101.5183]);
$defaultCoords = $businessCoords;
$activeNav = 'helper';
$hasSelected = $selectedItem !== null && is_array($initialAnalysis);
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EcoCycle Helper &amp; Facility Map &mdash; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <style>
        .helper-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            align-items: stretch;
        }
        @media (max-width: 1080px) {
            .helper-grid {
                grid-template-columns: 1fr;
            }
        }
        .helper-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .helper-card-header {
            padding: 15px 18px;
            background: var(--surface-subtle);
            border-bottom: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .helper-card-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }
        .item-select-bar {
            padding: 13px 18px;
            background: #f4f8f3;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .item-select-bar select {
            flex: 1;
            min-width: 220px;
            padding: 9px 12px;
            border-radius: 0;
            border: 1px solid var(--input-border);
            font-size: 13px;
            background: #ffffff;
            color: var(--text-primary);
            font-weight: 600;
            cursor: pointer;
        }
        .helper-workspace :is(.item-select-bar, [data-helper-action]) button[type="submit"] {
            cursor: pointer;
        }
        .helper-workspace :is(.item-select-bar, [data-helper-action]) button[type="submit"]:enabled:hover {
            background: #14533a;
            border-color: #14533a;
        }
        .helper-workspace :is(.item-select-bar, [data-helper-action]) button[type="submit"]:enabled:active {
            background: #0d3525;
            border-color: #0d3525;
            transform: translateY(1px);
        }
        .helper-workspace [data-helper-action] button:disabled {
            background: #456353;
            border-color: #456353;
            cursor: not-allowed;
        }
        .helper-workspace [data-helper-action] button[aria-busy="true"] {
            cursor: progress;
        }
        .helper-welcome-box {
            padding: 36px 24px;
            text-align: center;
            background: #fafcf9;
        }
        .helper-welcome-box h3 {
            margin: 0 0 8px;
            font-size: 16px;
            color: #143825;
        }
        .helper-welcome-box p {
            margin: 0 auto 18px;
            max-width: 480px;
            font-size: 13px;
            color: #526658;
            line-height: 1.55;
        }
        .selected-item-strip {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
        }
        .selected-item-thumb {
            display: block;
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: contain;
            border: 1px solid var(--card-border);
            flex-shrink: 0;
            background: #f1f5f2;
        }
        .selected-item-gallery {
            display: grid;
            justify-items: center;
            gap: 4px;
            flex: 0 0 48%;
            min-width: 0;
        }
        @media (max-width: 460px) {
            .selected-item-strip {
                flex-direction: column;
                align-items: stretch;
            }
            .selected-item-gallery {
                flex: none;
            }
        }
        .selected-item-gallery-controls:not([hidden]) {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            color: #143825;
        }
        .selected-item-gallery-controls button {
            min-width: 24px;
            min-height: 24px;
            padding: 0;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            background: #fff;
            color: inherit;
            cursor: pointer;
        }
        .metric-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 0;
            font-size: 10.5px;
            font-weight: 700;
        }
        .metric-badge.green { background: #e8f5e9; color: #1b5e20; border: 1px solid #c2dec0; }
        .metric-badge.amber { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .metric-badge.blue { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
        .metric-badge.red { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

        /* Guidance Content Sections (Clean structured display - No Chatbox) */
        .guidance-body {
            flex: 1;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            background: #fafdfa;
        }
        .guidance-section {
            background: #ffffff;
            border: 1px solid var(--card-border);
            padding: 14px 16px;
        }
        .guidance-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }
        .guidance-section-title {
            font-size: 13px;
            font-weight: 700;
            color: #143825;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin: 0;
        }
        .guidance-list {
            margin: 0;
            padding-left: 20px;
            font-size: 13px;
            color: #334155;
            line-height: 1.6;
        }
        .guidance-list li {
            margin-bottom: 6px;
        }
        .guidance-list li:last-child {
            margin-bottom: 0;
        }
        .impact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        @media (max-width: 600px) {
            .impact-grid {
                grid-template-columns: 1fr;
            }
        }
        .impact-card {
            padding: 11px 13px;
            font-size: 12px;
            line-height: 1.5;
        }
        .impact-card.green {
            background: #f4fbf5;
            border: 1px solid #c2dec0;
            color: #143825;
        }
        .impact-card.blue {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
        }
        .impact-card-title {
            display: block;
            font-size: 10.5px;
            text-transform: uppercase;
            font-weight: 800;
            letter-spacing: 0.04em;
            margin-bottom: 4px;
        }
        .risk-warning-card {
            padding: 12px 14px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 4px solid #b45309;
            color: #78350f;
            font-size: 12.5px;
            line-height: 1.55;
        }

        /* GPS Location & Map Controls */
        .gps-controls {
            padding: 12px 16px;
            background: var(--surface-subtle);
            border-bottom: 1px solid var(--card-border);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .reference-address-box {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 10px 12px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .reference-address-icon {
            color: #143825;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .reference-address-text {
            font-size: 12px;
            color: #1e293b;
            line-height: 1.45;
        }
        .btn-location-ref {
            background: #ffffff;
            color: #143825;
            border: 1px solid #143825;
            padding: 7px 13px;
            border-radius: 0;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
        }
        .btn-location-ref:hover {
            background: #f0f7f2;
        }
        .btn-location-ref.active {
            background: #143825;
            color: #ffffff;
            border-color: #143825;
        }
        .map-mode-btn {
            padding: 5px 10px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }
        .map-mode-btn.active {
            background: #143825;
            border-color: #143825;
            color: #ffffff;
        }
        #ecocycle-gps-map {
            width: 100%;
            height: 340px;
            background: #e5ece5;
            border-bottom: 1px solid var(--card-border);
            z-index: 1;
        }
        .facility-list {
            padding: 14px 16px;
            max-height: 480px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background: #fafafa;
        }
        .facility-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 0;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .facility-card:hover {
            border-color: var(--brand-green);
            background: #fafdfa;
        }
        .facility-card.highlighted {
            border-color: #15803d;
            background: #f4fbf5;
            box-shadow: 0 0 0 2px rgba(21, 128, 61, 0.25);
        }
        .facility-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
        }
        .facility-name {
            font-size: 13.5px;
            font-weight: 700;
            color: #123321;
            margin: 0 0 4px;
        }
        .distance-pill {
            background: #eef7ee;
            color: #1e6338;
            border: 1px solid #c4dfc0;
            padding: 2px 8px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .suitability-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 0;
        }
        .suitability-pill.most-suitable {
            background: #143825;
            color: #ffffff;
        }
        .suitability-pill.highly-suitable {
            background: #e8f5e9;
            color: #15803d;
            border: 1px solid #c2dec0;
        }
        .suitability-pill.alternative {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .facility-meta {
            font-size: 12px;
            color: var(--text-secondary);
            line-height: 1.45;
        }
        .suitability-reason-text {
            font-size: 11.5px;
            color: #15803d;
            font-weight: 600;
            background: #f0fdf4;
            padding: 4px 8px;
            border-left: 2px solid #16a34a;
        }
        .btn-directions {
            margin-top: 4px;
            background: var(--forest-bg);
            color: #ffffff;
            border: 1px solid var(--forest-bg);
            text-decoration: none;
            font-size: 11.5px;
            font-weight: 600;
            padding: 6px 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-directions:hover { background: #0d2b1b; }
        .leaflet-container {
            font-family: var(--font-main) !important;
        }

        .helper-workspace {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
        }
        .helper-workspace .helper-card {
            min-width: 0;
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(20, 56, 37, .06);
        }
        .helper-workspace .helper-card-title {
            font-size: 17px;
        }
        .helper-workspace .helper-card-header {
            background: #f1f6ef;
        }
        .helper-workspace :is(.btn-location-ref, .btn-directions) {
            border-radius: 6px !important;
        }
        .helper-workspace :is(.item-select-bar select, .facility-card, .guidance-section, .impact-card, .risk-warning-card, .reference-address-box, .selected-item-thumb) {
            border-radius: 6px;
        }
        .helper-workspace :is(select, button, a):focus-visible {
            outline: 2px solid #176b40;
            outline-offset: 2px;
        }
        .helper-workspace .item-select-bar select {
            min-width: min(220px, 100%);
            max-width: 100%;
            min-height: 40px;
            font: inherit;
        }
        .helper-workspace :is(.btn-location-ref.active, .btn-directions) {
            background: #176b40;
            border-color: #176b40;
        }
        .selected-item-details {
            margin: 4px 0;
            padding-left: 17px;
            font-size: 12.5px;
            line-height: 1.55;
            color: var(--text-secondary);
        }
        @media (min-width: 1081px) {
            .helper-workspace .facility-list {
                flex: 1 0 480px;
                max-height: none;
                contain: size;
            }
        }
        .helper-workspace .facility-list {
            gap: 12px;
            background: #f1f6ef;
        }
        .helper-workspace .facility-card {
            flex-shrink: 0;
            gap: 10px;
            padding: 16px;
            border-radius: 10px;
        }
        .facility-header {
            flex-wrap: wrap;
        }
        .facility-header > div {
            flex: 1 1 220px;
            min-width: 0;
        }
        .facility-name {
            font-size: 15px;
            line-height: 1.4;
        }
        .distance-pill, .suitability-pill {
            border-radius: 5px;
        }
        .suitability-pill.most-suitable {
            background: #e8f5e9;
            color: #14532d;
            border: 1px solid #c2dec0;
        }
        .suitability-reason-text {
            border-radius: 4px;
            padding: 8px 10px;
        }
        .facility-meta {
            line-height: 1.6;
        }
        .helper-workspace .btn-directions {
            min-height: 36px;
        }
        .helper-workspace .gps-controls {
            padding: 16px;
            gap: 12px;
            background: #f1f6ef;
        }
        .helper-workspace .reference-address-box {
            padding: 14px;
            border-color: var(--card-border);
            border-radius: 8px;
        }
        .reference-address-text {
            display: block;
            margin-top: 4px;
            color: var(--text-secondary);
        }
        .map-mode-group {
            display: inline-flex;
            gap: 3px;
            padding: 3px;
            background: #e4eee3;
            border: 1px solid var(--card-border);
            border-radius: 7px;
        }
        .map-mode-group .map-mode-btn {
            min-height: 32px;
            border: 0;
            border-radius: 4px;
            background: transparent;
            color: #143825;
        }
        .map-mode-group .map-mode-btn.active {
            background: #fff;
            box-shadow: 0 1px 3px rgba(20, 56, 37, .15);
        }
        .helper-workspace .btn-location-ref {
            min-height: 40px;
        }
        .waste-report-preview {
            padding: 0;
            border-left: 3px solid #176b40;
            background: #fff;
        }
        .waste-report-preview-header {
            padding: 14px 16px;
            background: #eef5eb;
            border-bottom: 1px solid var(--card-border);
        }
        .waste-report-preview-header h3 {
            font-size: 15px;
            color: #14532d;
        }
        .waste-report-preview-header p {
            margin: 5px 0 0;
            color: var(--text-secondary);
            font-size: 12px;
            overflow-wrap: anywhere;
        }
        .waste-report-preview-body {
            padding: 16px;
        }
        .waste-report-preview-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr));
            gap: 8px;
            margin: 8px 0 16px;
        }
        .waste-report-preview-fields div {
            padding: 8px 10px;
            background: #f4f8f3;
            border: 1px solid var(--card-border);
        }
        .waste-report-preview-fields dt {
            font-size: 12px;
            font-weight: 700;
            color: #14532d;
        }
        .waste-report-preview-fields dd {
            margin: 2px 0 0;
            overflow-wrap: anywhere;
        }
        .waste-report-preview-text {
            margin: 0;
            white-space: pre-line;
            overflow-wrap: anywhere;
            font-size: 13px;
            line-height: 1.6;
            color: var(--text-primary);
        }
        .waste-report-facility-form {
            display: grid;
            gap: 8px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--card-border);
        }
        .waste-report-facility-form label {
            color: #14532d;
            font-size: 13px;
            font-weight: 700;
        }
        .waste-report-facility-form select {
            width: 100%;
            min-width: 0;
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid var(--input-border);
            border-radius: 0;
            background: #fff;
            color: var(--text-primary);
            font: inherit;
            font-size: 13px;
        }
        .waste-report-facility-form select:focus-visible {
            outline: 2px solid #176b40;
            outline-offset: 2px;
        }
        .waste-report-facility-form button {
            justify-self: start;
        }
        .locator-notice {
            padding: 8px 11px;
            background: #fff;
            border-left: 3px solid #176b40;
            border-radius: 4px;
            color: var(--text-secondary);
            font-size: 12px;
            line-height: 1.5;
        }
        #helper-generate-waste-report:disabled { opacity: .55; cursor: not-allowed; }

        body.business-dashboard-page .helper-workspace {
            padding-top: 30px;
            padding-bottom: 48px;
        }
        body.business-dashboard-page .helper-workspace > [role="status"] {
            margin-bottom: 18px !important;
            padding: 13px 17px !important;
            border: 1px solid #cbdccf !important;
            border-left: 4px solid #18583C !important;
            border-radius: 12px !important;
            background: #edf5ef !important;
            color: #18583C !important;
            box-shadow: 0 6px 18px rgba(31, 69, 39, .045);
            line-height: 1.5;
        }
        body.business-dashboard-page .helper-workspace .helper-grid {
            gap: 20px;
            align-items: start;
        }
        body.business-dashboard-page .helper-workspace .helper-card {
            border: 1px solid #dbe5d8;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 8px 22px rgba(31, 69, 39, .055);
        }
        body.business-dashboard-page .helper-workspace .helper-card-header {
            min-height: 58px;
            padding: 15px 20px;
            border-bottom: 1px solid #e4ebe1;
            background: #f3f7f1;
        }
        body.business-dashboard-page .helper-workspace .helper-card-title {
            color: #18583C;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -.015em;
        }
        body.business-dashboard-page .helper-workspace .item-select-bar {
            padding: 14px 18px;
            border-bottom: 1px solid #e4ebe1;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .item-select-bar label {
            color: #382B23 !important;
        }
        body.business-dashboard-page .helper-workspace .item-select-bar select {
            min-height: 42px;
            border: 1px solid #d4dfd2;
            border-radius: 9px !important;
            background: #fff;
            color: #382B23;
        }
        body.business-dashboard-page .helper-workspace .item-select-bar select:focus {
            border-color: #C5A66B;
            outline: 0;
            box-shadow: 0 0 0 3px rgba(197, 166, 107, .18);
        }
        body.business-dashboard-page .helper-workspace .helper-welcome-box {
            padding: 44px 24px;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .helper-welcome-box h3 {
            color: #18583C;
            font-size: 18px;
        }
        body.business-dashboard-page .helper-workspace .helper-welcome-box p {
            color: #756b60;
        }
        body.business-dashboard-page .helper-workspace .selected-item-strip {
            align-items: flex-start;
            padding: 18px;
            border-bottom: 1px solid #e4ebe1;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .selected-item-thumb {
            border: 1px solid #dbe5d8;
            border-radius: 11px !important;
            background: #f4f7f1;
        }
        body.business-dashboard-page .helper-workspace .selected-item-details {
            color: #756b60;
        }
        body.business-dashboard-page .helper-workspace .guidance-body {
            gap: 12px;
            padding: 18px;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .guidance-section {
            padding: 15px 16px;
            border: 1px solid #e3e9e0;
            border-radius: 12px;
            background: #fafbf8;
        }
        body.business-dashboard-page .helper-workspace .guidance-section-title {
            color: #18583C;
        }
        body.business-dashboard-page .helper-workspace .guidance-list {
            color: #51483f;
        }
        body.business-dashboard-page .helper-workspace .impact-card {
            border: 0 !important;
            border-radius: 10px !important;
        }
        body.business-dashboard-page .helper-workspace .impact-card.green {
            background: #edf5ef;
            color: #18583C;
        }
        body.business-dashboard-page .helper-workspace .impact-card.blue {
            background: #f5f2e9;
            color: #382B23;
        }
        body.business-dashboard-page .helper-workspace .risk-warning-card {
            border-color: #e6d9b9;
            border-left-color: #C5A66B;
            border-radius: 11px;
            background: #faf6eb;
            color: #51483f;
        }
        body.business-dashboard-page .helper-workspace :is(.btn-directions, .btn-location-ref) {
            min-height: 40px;
            padding: 0 16px;
            border: 1px solid #18583C;
            border-radius: 999px !important;
            background: #18583C;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
        }
        body.business-dashboard-page .helper-workspace :is(.btn-directions, .btn-location-ref):hover {
            border-color: #382B23;
            background: #382B23;
            color: #fff;
        }
        body.business-dashboard-page .helper-workspace :is(.btn-directions, .btn-location-ref):disabled {
            border-color: #9ba99d;
            background: #9ba99d;
            color: #fff;
            cursor: not-allowed;
        }
        body.business-dashboard-page .helper-workspace .gps-controls {
            padding: 16px;
            gap: 12px;
            border-bottom: 1px solid #e4ebe1;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .reference-address-box {
            padding: 14px;
            border: 1px solid #dbe5d8;
            border-radius: 11px !important;
            background: #f7f9f5;
        }
        body.business-dashboard-page .helper-workspace .reference-address-icon {
            color: #18583C;
        }
        body.business-dashboard-page .helper-workspace .reference-address-text {
            color: #756b60;
        }
        body.business-dashboard-page .helper-workspace .map-mode-group {
            gap: 4px;
            padding: 4px;
            border: 0;
            border-radius: 999px;
            background: #edf3e9;
        }
        body.business-dashboard-page .helper-workspace .map-mode-group .map-mode-btn {
            min-height: 34px;
            padding: 0 13px;
            border-radius: 999px;
            color: #51483f;
        }
        body.business-dashboard-page .helper-workspace .map-mode-group .map-mode-btn.active {
            background: #18583C;
            color: #fff;
            box-shadow: none;
        }
        body.business-dashboard-page .helper-workspace .locator-notice {
            padding: 10px 13px;
            border-left: 3px solid #C5A66B;
            border-radius: 10px;
            background: #faf6eb;
            color: #51483f;
            line-height: 1.55;
        }
        body.business-dashboard-page .helper-workspace #ecocycle-gps-map {
            border-bottom: 1px solid #e4ebe1;
        }
        body.business-dashboard-page .helper-workspace .facility-list {
            gap: 10px;
            padding: 14px;
            background: #f7f9f5;
        }
        body.business-dashboard-page .helper-workspace .facility-card {
            padding: 15px;
            border: 1px solid #dfe7dc;
            border-radius: 12px !important;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .facility-card:hover {
            border-color: #C5A66B;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .facility-card.highlighted {
            border-color: #18583C;
            background: #f2f7f2;
            box-shadow: inset 3px 0 0 #18583C;
        }
        body.business-dashboard-page .helper-workspace .facility-name {
            color: #18583C;
        }
        body.business-dashboard-page .helper-workspace .distance-pill,
        body.business-dashboard-page .helper-workspace .suitability-pill {
            border-radius: 999px;
        }
        body.business-dashboard-page .helper-workspace .distance-pill {
            border-color: #e2d7c0;
            background: #f7f2e7;
            color: #382B23;
        }
        body.business-dashboard-page .helper-workspace .suitability-pill.most-suitable,
        body.business-dashboard-page .helper-workspace .suitability-pill.highly-suitable {
            border: 1px solid #bfd8c6;
            background: #e9f3eb;
            color: #18583C;
        }
        body.business-dashboard-page .helper-workspace .suitability-pill.alternative {
            border-color: #e2d7c0;
            background: #f7f2e7;
            color: #382B23;
        }
        body.business-dashboard-page .helper-workspace .suitability-reason-text {
            border-left: 3px solid #C5A66B;
            border-radius: 9px;
            background: #faf6eb;
            color: #51483f;
        }
        body.business-dashboard-page .helper-workspace .waste-report-preview {
            overflow: hidden;
            border: 1px solid #e2d7c0;
            border-left: 4px solid #C5A66B;
            border-radius: 12px;
            background: #fff;
        }
        body.business-dashboard-page .helper-workspace .waste-report-preview-header {
            background: #f7f2e7;
        }
        body.business-dashboard-page .helper-workspace .waste-report-preview-header h3 {
            color: #18583C;
        }
        body.business-dashboard-page .helper-workspace .waste-report-preview-fields div {
            border: 0;
            border-radius: 8px;
            background: #f3f6f0;
        }
        body.business-dashboard-page .helper-workspace .waste-report-preview-fields dt,
        body.business-dashboard-page .helper-workspace .waste-report-facility-form label {
            color: #18583C;
        }
        body.business-dashboard-page .helper-workspace .waste-report-facility-form select {
            border: 1px solid #d4dfd2;
            border-radius: 9px;
        }
        body.business-dashboard-page .helper-workspace :is(select, button, a):focus-visible,
        body.business-dashboard-page .helper-workspace .waste-report-facility-form select:focus-visible {
            outline: 2px solid #C5A66B;
            outline-offset: 3px;
        }
        @media (max-width: 1080px) {
            body.business-dashboard-page .helper-workspace .helper-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }
        @media (max-width: 600px) {
            body.business-dashboard-page .helper-workspace {
                padding-top: 22px;
            }
            body.business-dashboard-page .helper-workspace .helper-card-header,
            body.business-dashboard-page .helper-workspace .item-select-bar,
            body.business-dashboard-page .helper-workspace .selected-item-strip,
            body.business-dashboard-page .helper-workspace .guidance-body,
            body.business-dashboard-page .helper-workspace .gps-controls {
                padding-right: 14px;
                padding-left: 14px;
            }
            body.business-dashboard-page .helper-workspace .item-select-bar select {
                flex-basis: 100%;
                min-width: 0;
            }
            body.business-dashboard-page .helper-workspace #ecocycle-gps-map {
                height: 280px;
            }
        }
        body.business-dashboard-page .dashboard-main.helper-workspace {
            --helper-ink:#183c30;
            --helper-muted:#687970;
            --helper-surface:#fff;
            --helper-border:#dce9e1;
            --helper-soft:#e5f0df;
            --helper-blue:#e1effc;
            --helper-yellow:#fff5dc;
            --helper-input:#f6faf7;
            --helper-green:#075039;
            background:#eaf1f5 !important;
            color:var(--helper-ink);
            font-family:Manrope, 'DM Sans', sans-serif;
        }
        body.business-dashboard-page .helper-workspace .page-header {
            border-color:var(--helper-border);
            margin-bottom:22px;
            padding-bottom:0;
            border-bottom:0;
        }
        body.business-dashboard-page .helper-workspace .inventory-eyebrow {
            display:block;
            color:#387e5d;
            font:800 11px/1.4 Manrope, sans-serif;
            letter-spacing:.17em;
        }
        body.business-dashboard-page .helper-workspace .page-header h1 {
            font:800 clamp(28px,3vw,42px)/1.12 Manrope,sans-serif;
            letter-spacing:-.045em;
            margin:5px 0 6px;
            color:#18583C;
        }
        body.business-dashboard-page .helper-workspace .page-header p {
            color:var(--helper-muted);
            font-size:14px;
        }
        body.business-dashboard-page .helper-workspace .helper-card {
            min-width:0;
            border:1px solid var(--helper-border);
            border-radius:22px;
            background:var(--helper-surface);
            box-shadow:0 14px 34px rgb(30 76 57 / 7%);
            overflow:hidden;
        }
        body.business-dashboard-page .helper-workspace .helper-card-header {
            background:var(--helper-soft);
            border-bottom:1px solid var(--helper-border);
        }
        body.business-dashboard-page .helper-workspace :is(.helper-card-title,.guidance-section-title,.facility-name,.helper-welcome-box h3) {
            color:var(--helper-ink);
            font-weight:800;
            letter-spacing:-.025em;
        }
        body.business-dashboard-page .helper-workspace :is(.item-select-bar,.selected-item-strip,.guidance-body,.gps-controls,.helper-welcome-box) {
            background:var(--helper-surface);
            border-color:var(--helper-border);
            color:var(--helper-ink);
        }
        body.business-dashboard-page .helper-workspace :is(.item-select-bar select,.waste-report-facility-form select) {
            background:var(--helper-input);
            border:1px solid var(--helper-border);
            border-radius:12px !important;
            color:var(--helper-ink);
        }
        body.business-dashboard-page .helper-workspace :is(.btn-directions,.btn-location-ref.active,.map-mode-group .map-mode-btn.active) {
            background:var(--helper-green);
            border-color:var(--helper-green);
            color:#fff;
            border-radius:999px !important;
        }
        body.business-dashboard-page .helper-workspace :is(.btn-directions,.btn-location-ref):enabled:hover {
            background:#286a50;
            color:#fff;
            border-color:#286a50;
        }
        body.business-dashboard-page .helper-workspace :is(.guidance-section,.reference-address-box,.facility-card,.waste-report-preview-fields div) {
            background:var(--helper-input);
            border:1px solid var(--helper-border) !important;
            border-radius:14px !important;
            color:var(--helper-ink);
        }
        body.business-dashboard-page .helper-workspace :is(.risk-warning-card,.locator-notice,.suitability-reason-text,.waste-report-preview-header) {
            background:var(--helper-yellow);
            border:1px solid var(--helper-border);
            border-radius:14px;
            color:var(--helper-ink);
        }
        body.business-dashboard-page .helper-workspace .impact-card.blue { background:var(--helper-blue); color:var(--helper-ink); }
        body.business-dashboard-page .helper-workspace .impact-card.green { background:var(--helper-soft); color:var(--helper-ink); }
        body.business-dashboard-page .helper-workspace .facility-list { background:var(--helper-input); }
        body.business-dashboard-page .helper-workspace .facility-card { background:var(--helper-surface); }
        body.business-dashboard-page .helper-workspace .facility-card.highlighted { background:var(--helper-soft); box-shadow:none; }
        body.business-dashboard-page .helper-workspace :is(.selected-item-details,.reference-address-text,.guidance-list,.helper-welcome-box p) { color:var(--helper-muted); }
        body.business-dashboard-page .helper-workspace :is(select,button,a):focus-visible { outline:2px solid #65bb91; outline-offset:3px; }
        html[data-theme="dark"] body.business-dashboard-page .dashboard-main.helper-workspace {
            --helper-ink:#dce9e0;
            --helper-muted:#b7c7c0;
            --helper-surface:#303b40;
            --helper-border:#53615d;
            --helper-soft:#394b42;
            --helper-blue:#344956;
            --helper-yellow:#4b4535;
            --helper-input:#39474a;
            background:#252d32 !important;
        }
        html[data-theme="dark"] body.business-dashboard-page .helper-workspace :is(.guidance-list,.guidance-section-title,.helper-card-title,.facility-name,.reference-address-text) { color:var(--helper-ink); }
        html[data-theme="dark"] body.business-dashboard-page .helper-workspace .page-header h1 { color:var(--helper-ink); }
    </style>
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page">
    <?php include resource_path('views/business/partials/topbar.php'); ?>

    <div class="dashboard-layout">
        <?php include resource_path('views/business/partials/sidebar.php'); ?>

        <main class="dashboard-main helper-workspace">
            <?php if (session('status')): ?>
                <div role="status" style="margin-bottom:16px;padding:12px 16px;background:#eaf3e8;border:1px solid #c7dbc5;border-left:3px solid #176b40;color:#176b40;font-size:13px;font-weight:600;">
                    <?= e(session('status')) ?>
                </div>
            <?php endif; ?>

            <?php if ($errors->has('analysis')): ?>
                <p class="locator-notice" role="alert"><?= e($errors->first('analysis')) ?></p>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1>EcoCycle Helper</h1>
                    <p>This material has been classified as non-reusable. EcoCycle Helper provides recommendations on how to manage, recycle or dispose of the material properly.</p>
                </div>
            </div>

            <!-- Main Helper Grid: Left = Material Analysis & Guidance, Right = Facility Map & Suitable Places -->
            <div class="helper-grid">
                <!-- Left Column: Non-Reusable Item Selector + Carried-Forward AI Guidance (NO CHATBOX) -->
                <section class="helper-card">
                    <div class="helper-card-header">
                        <h2 class="helper-card-title">Material Analysis &amp; Disposal Guidance</h2>
                    </div>

                    <!-- Strictly Non-Reusable Inventory Selector -->
                    <form class="item-select-bar" onsubmit="onSelectItem(this.elements.item_id.value); return false;">
                        <label for="item-selector" style="font-size:12px;font-weight:700;color:var(--text-primary);white-space:nowrap;">Non-Reusable Item:</label>
                        <select id="item-selector" name="item_id" required <?= $items->isEmpty() ? 'disabled' : '' ?>>
                            <?php if ($items->isEmpty()): ?>
                                <option value="">No Non-Reusable items in your inventory yet</option>
                            <?php else: ?>
                                <option value="">-- Select a Non-Reusable item to view guidance --</option>
                                <?php foreach ($items as $it): ?>
                                    <option value="<?= $it->id ?>" data-description="<?= e(trim((string) $it->description)) ?>" <?= $selectedItem && $selectedItem->id === $it->id ? 'selected' : '' ?>>
                                        <?= e($it->name ?: $it->title) ?> (<?= (float) $it->quantity ?> <?= e($it->unit) ?> &middot; <?= e($it->category) ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <?php if ($items->isNotEmpty()): ?>
                            <button type="submit" class="btn-directions">Save</button>
                        <?php endif; ?>
                    </form>

                    <!-- Empty / No Selection State -->
                    <div id="helper-empty-state" class="helper-welcome-box" style="<?= $hasSelected ? 'display:none;' : '' ?>">
                        <h3>Select a Non-Reusable Item</h3>
                        <p>
                            EcoCycle Helper exclusively supports <strong>Non-Reusable</strong> materials. Select an item from your inventory above to review its material analysis, handling steps, and nearby certified recycling facilities.
                        </p>
                        <?php if ($items->isEmpty()): ?>
                            <div style="margin-bottom:16px;padding:12px 16px;background:#ffffff;border:1px solid #cbd5e1;font-size:12.5px;color:#475569;display:inline-block;">
                                No Non-Reusable items found in your inventory yet. Add non-reusable materials in <a href="/business/inventory?add=1" style="color:#143825;font-weight:700;">Inventory Items</a>.
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Selected Item Strip -->
                    <div id="selected-item-strip" class="selected-item-strip" style="<?= $hasSelected ? '' : 'display:none;' ?>">
                        <?php $itemPhotos = $hasSelected ? $selectedItem->getAllImages() : []; ?>
                        <div class="selected-item-gallery" role="group" aria-label="Material photos" id="strip-item-gallery" data-photos="<?= e(json_encode($itemPhotos, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
                            <img id="strip-item-img" src="<?= e($itemPhotos[0] ?? '/images/figma/ecocycle-leaf.svg') ?>" alt="Selected material" class="selected-item-thumb">
                            <div id="strip-item-gallery-controls" class="selected-item-gallery-controls" <?= count($itemPhotos) < 2 ? 'hidden' : '' ?>>
                                <button type="button" aria-label="Previous photo" onclick="slideHelperPhoto(-1)">&lsaquo;</button>
                                <span id="strip-item-photo-count" aria-live="polite">1 / <?= count($itemPhotos) ?></span>
                                <button type="button" aria-label="Next photo" onclick="slideHelperPhoto(1)">&rsaquo;</button>
                            </div>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <strong id="strip-item-name" style="font-size:15px;color:#123321;display:block;"><?= $hasSelected ? e($selectedItem->name ?: $selectedItem->title) : '' ?></strong>
                            <ul class="selected-item-details">
                                <li>Non-Reusable</li>
                                <li id="strip-item-category"><?= $hasSelected ? e($selectedItem->category) : '' ?></li>
                                <li id="strip-item-qty"><?= $hasSelected ? ((float) $selectedItem->quantity).' '.e($selectedItem->unit) : '' ?></li>
                                <li id="strip-item-condition"><?= $hasSelected ? e($selectedItem->condition) : '' ?></li>
                            </ul>
                            <?php $description = $hasSelected ? trim((string) $selectedItem->description) : ''; ?>
                            <p id="strip-item-description" style="margin:4px 0 0;font-size:13px;line-height:1.5;white-space:pre-line;overflow-wrap:anywhere;" <?= $description === '' ? 'hidden' : '' ?>><?= e($description) ?></p>
                        </div>
                    </div>

                    <!-- Carried-Forward Analysis & Guidance Details (Direct display, NO CHATBOT) -->
                    <div id="guidance-display-panel" class="guidance-body" style="<?= $hasSelected ? '' : 'display:none;' ?>">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <form method="POST" data-helper-action="<?= e(route('business.helper.waste-suggestion', ['item' => '__item__'])) ?>" action="<?= e(route('business.helper.waste-suggestion', ['item' => $selectedItem?->id ?? '__item__'])) ?>">
                                <?= csrf_field() ?>
                                <button id="helper-generate-waste-report" class="btn-directions" type="submit" data-pending-label="Preparing report…" <?= $hasWasteRecord ? 'disabled' : '' ?>>Generate Waste Report</button>
                            </form>
                        </div>
                        <p id="helper-waste-record-notice" <?= $hasWasteRecord ? '' : 'hidden' ?>>This item already has a record in Waste Monitoring.</p>
                        <?php $wasteSuggestion = session('waste_report_draft'); ?>
                        <?php if (! $hasWasteRecord && isset($wasteSuggestion['fields']) && $wasteSuggestion['item_id'] === $selectedItem?->id): ?>
                            <section class="guidance-section waste-report-preview" id="helper-waste-suggestion" aria-labelledby="waste-report-preview-title">
                                <header class="waste-report-preview-header">
                                    <h3 class="guidance-section-title" id="waste-report-preview-title">Waste Report Preview</h3>
                                    <p><?= e($selectedItem->name ?: $selectedItem->title) ?> · <?= e($selectedItem->category) ?> · <?= e($selectedItem->quantity) ?> <?= e($selectedItem->unit) ?></p>
                                </header>
                                <div class="waste-report-preview-body">
                                    <h4>1. Waste Record Details</h4>
                                    <dl class="waste-report-preview-fields">
                                        <?php foreach ($wasteSuggestion['fields'] as $label => $value): ?>
                                            <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                                        <?php endforeach; ?>
                                    </dl>
                                    <h4>2. Next Monitoring Step</h4>
                                    <p class="waste-report-preview-text"><?= e($wasteSuggestion['text']) ?></p>
                                    <?php if ($errors->any()): ?>
                                        <p role="alert"><?= e($errors->first()) ?></p>
                                    <?php endif; ?>
                                    <?php if ($wasteReportFacilities && (float) $selectedItem->quantity > 0): ?>
                                        <form class="waste-report-facility-form" method="POST" action="<?= e(route('business.helper.waste-report.save', $selectedItem)) ?>">
                                            <?= csrf_field() ?>
                                            <label for="waste-report-facility">3. Choose a planned facility</label>
                                            <select required name="facility_id" id="waste-report-facility">
                                                <option value="">Choose a location</option>
                                                <?php foreach ($wasteReportFacilities as $centre): ?>
                                                    <option value="<?= e($centre['id']) ?>"><?= e($centre['name']) ?> · <?= e($centre['distance_km']) ?> km</option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn-directions" type="submit">Save to Waste Monitoring</button>
                                        </form>
                                    <?php else: ?>
                                        <p>A saved quantity and an available facility are required to save this report.</p>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>
                        <!-- 1. Strategy & Recommended Handling -->
                        <div class="guidance-section" style="border-left:4px solid #143825;">
                            <div class="guidance-section-header">
                                <h3 class="guidance-section-title">Recommended Handling &amp; Strategy</h3>
                                <span id="guidance-value-badge" style="font-size:11px;font-weight:700;color:#15803d;background:#e8f5e9;padding:2px 7px;">
                                    <?= $hasSelected && !empty($initialAnalysis['estimated_value_myr']) ? e($initialAnalysis['estimated_value_myr']) : 'Industrial Waste Recovery' ?>
                                </span>
                            </div>
                            <p id="guidance-handling-text" style="margin:0;font-size:13.5px;color:#1e293b;font-weight:600;line-height:1.5;">
                                <?= $hasSelected ? e(($initialAnalysis['action_recommendation'] ?? '') . (!empty($initialAnalysis['strategy']) ? ' — ' . $initialAnalysis['strategy'] : '')) : '' ?>
                            </p>
                        </div>

                        <!-- 2. What Can the Business Owner Do? (Actionable steps) -->
                        <div class="guidance-section">
                            <div class="guidance-section-header">
                                <h3 class="guidance-section-title">What Can the Business Owner Do?</h3>
                            </div>
                            <ol class="guidance-list" id="guidance-owner-actions">
                                <?php if ($hasSelected): ?>
                                    <?php foreach (($initialAnalysis['owner_actions'] ?? $initialAnalysis['recycling_steps'] ?? []) as $step): ?>
                                        <li><?= e($step) ?></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ol>
                        </div>

                        <!-- 3. Alternative Recovery & Repurposing Options -->
                        <?php $recoveryOptions = ($initialAnalysis['repurpose_ideas'] ?? []) ?: ($initialAnalysis['repurposing_ideas'] ?? []); ?>
                        <div class="guidance-section" id="guidance-repurpose-box" style="<?= $hasSelected && $recoveryOptions !== [] ? '' : 'display:none;' ?>">
                            <div class="guidance-section-header">
                                <h3 class="guidance-section-title">Alternative Recovery &amp; Repurposing Options</h3>
                            </div>
                            <ul class="guidance-list" id="guidance-repurpose-ideas">
                                <?php if ($hasSelected): ?>
                                    <?php foreach ($recoveryOptions as $idea): ?>
                                        <li><?= e($idea) ?></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <!-- 4. Qualitative Environmental & Carbon Impact Guidance -->
                        <div class="impact-grid">
                            <div class="impact-card green">
                                <span class="impact-card-title" style="color:#1b5e20;">Environmental Impact (Qualitative)</span>
                                <span id="guidance-env-impact">
                                    <?= $hasSelected ? e($initialAnalysis['environmental_impact'] ?? 'Proper segregation and licensed recovery reduce landfill burden and prevent environmental pollution.') : 'Proper segregation and licensed recovery reduce landfill burden and prevent environmental pollution.' ?>
                                </span>
                            </div>
                            <div class="impact-card blue">
                                <span class="impact-card-title" style="color:#1d4ed8;">Carbon Impact Guidance (Qualitative)</span>
                                <span id="guidance-carbon-impact">
                                    <?= $hasSelected ? e($initialAnalysis['carbon_impact'] ?? $initialAnalysis['carbon_saving_estimate'] ?? 'Diverting non-reusable secondary material to verified recycling avoids landfill methane emissions and conserves energy.') : 'Diverting non-reusable secondary material to verified recycling avoids landfill methane emissions and conserves energy.' ?>
                                </span>
                            </div>
                        </div>

                        <!-- 5. Compliance & Disposal Risks Notice -->
                        <div class="risk-warning-card" id="guidance-risks-box">
                            <strong style="display:block;margin-bottom:4px;color:#92400e;">Compliance &amp; Disposal Risks:</strong>
                            <span id="guidance-risks-text">
                                <?= $hasSelected ? e($initialAnalysis['improper_disposal_risks'] ?? $initialAnalysis['disposal_warning'] ?? 'Unauthorized dumping or illegal burning violates Environmental Quality Act regulations.') : 'Unauthorized dumping or illegal burning violates Environmental Quality Act regulations.' ?>
                            </span>
                        </div>
                    </div>
                </section>

                <!-- Right Column: Interactive Facility Map & Suitable Disposal Facilities -->
                <section class="helper-card">
                    <div class="helper-card-header">
                        <h2 class="helper-card-title">Facility Map</h2>
                    </div>

                    <!-- GPS Controls & Main Registered SME Address Reference Box -->
                    <div class="gps-controls">
                        <!-- SME Company Address as Main Reference Point -->
                        <div class="reference-address-box">
                            <svg class="reference-address-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <div style="flex:1;min-width:0;">
                                <strong style="display:block;font-size:12px;color:#143825;margin-bottom:1px;">
                                    Registered Company Address
                                </strong>
                                <span class="reference-address-text" id="company-registered-address">
                                    <strong><?= e($companyName) ?></strong> &mdash; <?= e($businessAddress) ?>
                                </span>
                            </div>
                        </div>

                        <p class="locator-notice">Facility suggestions use your registered business area. The nearest material matches appear first.</p>

                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;color:#526658;flex-wrap:wrap;gap:6px;">
                            <span>Click any map marker to view place details &amp; Google Maps directions.</span>
                            <span id="map-marker-count" style="font-weight:700;color:#143825;"><?= count($nearbyCentres) ?> place(s) found</span>
                        </div>
                    </div>

                    <!-- Interactive facility map -->
                    <div id="ecocycle-gps-map" aria-label="Interactive map of recycling facilities"></div>

                    <!-- Suitable Places List (Filtered by material & prioritised by suitability) -->
                    <div class="facility-list" id="facility-list-container">
                        <?php if (empty($nearbyCentres)): ?>
                            <div style="padding:16px;background:#fffbeb;border:1px solid #fde68a;border-left:3px solid #b45309;color:#78350f;font-size:12.5px;line-height:1.55;">
                                <strong style="display:block;color:#92400e;margin-bottom:4px;">No Verified Facilities Found Nearby</strong>
                                No registered recovery centres in our directory explicitly match this material near your registered company location. Contact your local authority (PBT / SWCorp) or DOE Malaysia for approved handling.
                            </div>
                        <?php else: ?>
                            <?php foreach ($nearbyCentres as $idx => $centre): ?>
                                <?php
                                $tier = $centre['verified_acceptance'] ? $centre['suitability_tier'] : 'Alternative Facility';
                                $badgeClass = match ($tier) {
                                    'Most Suitable' => 'most-suitable',
                                    'Highly Suitable' => 'highly-suitable',
                                    default => 'alternative',
                                };
                                ?>
                                <article class="facility-card" id="facility-card-<?= $centre['id'] ?>" onclick="focusFacilityOnMap(<?= $idx ?>)">
                                    <div class="facility-header">
                                        <div>
                                            <h3 class="facility-name"><?= e($centre['name']) ?></h3>
                                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:3px;">
                                                <span class="suitability-pill <?= $badgeClass ?>">
                                                    <?= e($centre['verified_acceptance'] ? trim(str_replace('⭐', '', $centre['suitability_badge'])) : 'Contact to confirm') ?>
                                                </span>
                                                <span style="font-size:10.5px;background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:2px 6px;font-weight:700;">
                                                    <?= e($centre['license']) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <span class="distance-pill"><?= $centre['distance_km'] ?> km from My Address</span>
                                    </div>
                                    <?php if (!empty($centre['suitability_reason'])): ?>
                                        <div class="suitability-reason-text">
                                            <?= e($centre['suitability_reason']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="facility-meta">
                                        <div><strong>Address:</strong> <?= e($centre['address']) ?></div>
                                        <div style="margin-top:2px;"><strong>Phone:</strong> <?= e($centre['phone']) ?> &middot; <strong>Hours:</strong> <?= e($centre['operating_hours']) ?></div>
                                        <?php if (!empty($centre['subtypes'])): ?>
                                            <div style="margin-top:2px;color:#475569;"><strong>Specialized Subtypes:</strong> <?= e(implode(', ', $centre['subtypes'])) ?></div>
                                        <?php elseif (!empty($centre['accepted_materials'])): ?>
                                            <div style="margin-top:2px;color:#475569;"><strong>Accepts:</strong> <?= e(implode(', ', $centre['accepted_materials'])) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:4px;">
                                        <a href="<?= e($centre['directions_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn-directions" onclick="event.stopPropagation();">
                                            Get Directions on Google Maps
                                        </a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </main>
    </div>

<script>
var companyName = <?= json_encode($companyName) ?>;
var companyAddress = <?= json_encode($businessAddress) ?>;
var registeredLat = <?= (float) $businessCoords['lat'] ?>;
var registeredLng = <?= (float) $businessCoords['lng'] ?>;
var currentLat = registeredLat;
var currentLng = registeredLng;
var currentItemId = <?= $selectedItem ? (int) $selectedItem->id : 'null' ?>;
var currentCentres = <?= json_encode($nearbyCentres) ?>;


var lMap = null;
var lMarkers = [];
var lUserMarker = null;

function buildFacilityPopupHtml(c) {
    var accepted = Array.isArray(c.subtypes) && c.subtypes.length > 0
        ? c.subtypes.join(', ')
        : (Array.isArray(c.accepted_materials) ? c.accepted_materials.join(', ') : (c.category || 'Verified Facility'));
    var badgeLabel = c.verified_acceptance ? (c.suitability_badge || 'Verified Specialist').replace('⭐', '').trim() : 'Contact to confirm';
    var reasonHtml = c.suitability_reason
        ? '<div style="font-size:11px;color:#15803d;background:#f0fdf4;padding:3px 6px;margin-bottom:5px;border-left:2px solid #16a34a;">' + escapeHtml(c.suitability_reason) + '</div>'
        : '';

    return '<div style="min-width:230px;max-width:290px;font-family:DM Sans,sans-serif;line-height:1.45;color:#0f172a;">' +
        '<div style="font-size:13.5px;font-weight:700;color:#143825;margin-bottom:2px;">' + escapeHtml(c.name) + '</div>' +
        '<div style="display:flex;gap:5px;align-items:center;margin-bottom:4px;flex-wrap:wrap;">' +
            '<span style="font-size:10.5px;font-weight:700;background:#143825;color:#ffffff;padding:2px 6px;">' + escapeHtml(badgeLabel) + '</span>' +
            '<span style="font-size:10.5px;color:#475569;font-weight:700;">' + c.distance_km + ' km from My Address</span>' +
        '</div>' +
        reasonHtml +
        '<div style="font-size:11.5px;color:#334155;margin-bottom:3px;"><strong>Address:</strong> ' + escapeHtml(c.address || '') + '</div>' +
        '<div style="font-size:11.5px;color:#334155;margin-bottom:3px;"><strong>Phone:</strong> ' + escapeHtml(c.phone || 'N/A') + '</div>' +
        '<div style="font-size:11.5px;color:#334155;margin-bottom:3px;"><strong>Hours:</strong> ' + escapeHtml(c.operating_hours || 'N/A') + '</div>' +
        '<div style="font-size:11px;color:#475569;margin-bottom:8px;"><strong>Accepted Subtypes:</strong> ' + escapeHtml(accepted) + '</div>' +
        '<a href="' + escapeHtml(c.directions_url) + '" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:6px 11px;background:#143825;color:#ffffff;text-decoration:none;font-size:11.5px;font-weight:700;">Get Directions on Google Maps</a>' +
        '</div>';
}

function initInteractiveMap() {
    var mapEl = document.getElementById('ecocycle-gps-map');
    if (!mapEl) return;

    if (typeof window.L !== 'undefined') {
        lMap = L.map(mapEl).setView([currentLat, currentLng], 12);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(lMap);

        updateMapMarkers(currentCentres);
    }
}

function createPinSvg(fillColor, isHome) {
    if (isHome) {
        return '<svg width="28" height="36" viewBox="0 0 28 36" xmlns="http://www.w3.org/2000/svg">' +
            '<path d="M14 0C6.3 0 0 6.3 0 14c0 10.5 14 22 14 22s14-11.5 14-22C28 6.3 21.7 0 14 0z" fill="' + fillColor + '" stroke="#ffffff" stroke-width="2"/>' +
            '<circle cx="14" cy="14" r="5" fill="#ffffff"/>' +
            '</svg>';
    }
    return '<svg width="26" height="34" viewBox="0 0 26 34" xmlns="http://www.w3.org/2000/svg">' +
        '<path d="M13 0C5.8 0 0 5.8 0 13c0 9.4 13 21 13 21s13-11.6 13-21C26 5.8 20.2 0 13 0z" fill="' + fillColor + '" stroke="#ffffff" stroke-width="2"/>' +
        '<circle cx="13" cy="13" r="4.5" fill="#ffffff"/>' +
        '</svg>';
}

function highlightFacilityCard(centreId) {
    var cards = document.querySelectorAll('.facility-card');
    cards.forEach(function(card) { card.classList.remove('highlighted'); });
    var target = document.getElementById('facility-card-' + centreId);
    if (target) {
        target.classList.add('highlighted');
        target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function updateMapMarkers(centres) {
    currentCentres = Array.isArray(centres) ? centres : [];
    var countEl = document.getElementById('map-marker-count');
    if (countEl) {
        countEl.textContent = currentCentres.length + ' place(s) found';
    }

    if (lMap) {
        lMarkers.forEach(function(m) { lMap.removeLayer(m); });
        lMarkers = [];
        if (lUserMarker) lMap.removeLayer(lUserMarker);

        var userIcon = L.divIcon({
            className: 'ecocycle-map-pin',
            html: createPinSvg('#2563eb', true),
            iconSize: [28, 36],
            iconAnchor: [14, 36],
            popupAnchor: [0, -34]
        });

        lUserMarker = L.marker([currentLat, currentLng], { icon: userIcon })
            .addTo(lMap)
            .bindPopup('<strong>' + escapeHtml(companyName) + '</strong><br><span style="font-size:11.5px;color:#475569;">' + escapeHtml(companyAddress) + '</span><br><strong style="color:#2563eb;font-size:11px;">📍 My Address (Reference Point)</strong>');

        var latLngs = [[currentLat, currentLng]];

        currentCentres.forEach(function(c) {
            if (typeof c.lat !== 'number' || typeof c.lng !== 'number') return;
            var isTopMatch = (c.suitability_tier === 'Most Suitable');
            var pinColor = isTopMatch ? '#143825' : '#15803d';

            var facIcon = L.divIcon({
                className: 'ecocycle-map-pin',
                html: createPinSvg(pinColor, false),
                iconSize: [26, 34],
                iconAnchor: [13, 34],
                popupAnchor: [0, -32]
            });

            var m = L.marker([c.lat, c.lng], { icon: facIcon })
                .addTo(lMap)
                .bindPopup(buildFacilityPopupHtml(c));

            m.on('click', function() {
                highlightFacilityCard(c.id);
            });

            lMarkers.push(m);
            latLngs.push([c.lat, c.lng]);
        });

        if (latLngs.length > 1) {
            lMap.fitBounds(latLngs, { padding: [36, 36], maxZoom: 13 });
        } else {
            lMap.setView([currentLat, currentLng], 12);
        }
    }
}

function focusFacilityOnMap(index) {
    var c = currentCentres[index];
    if (!c) return;

    highlightFacilityCard(c.id);

    if (lMap && lMarkers[index]) {
        lMap.setView([c.lat, c.lng], 14, { animate: true });
        lMarkers[index].openPopup();
    }
}

// Apply the selected item and refresh its stored guidance and nearby facilities.
function onSelectItem(itemId) {
    if (!itemId) {
        var emptyBox = document.getElementById('helper-empty-state');
        var strip = document.getElementById('selected-item-strip');
        var panel = document.getElementById('guidance-display-panel');
        if (emptyBox) emptyBox.style.display = 'block';
        if (strip) strip.style.display = 'none';
        if (panel) panel.style.display = 'none';
        return;
    }

    currentItemId = parseInt(itemId, 10);

    fetch('/business/helper/analyze/' + currentItemId, {
        headers: { 'Accept': 'application/json' }
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (!data || !data.success) {
            alert((data && data.message) ? data.message : 'Unable to load material guidance.');
            return;
        }
        var selector = document.getElementById('item-selector');
        if (selector.value !== itemId) return;

        var description = selector.selectedOptions[0].dataset.description;
        var descriptionEl = document.getElementById('strip-item-description');
        descriptionEl.textContent = description;
        descriptionEl.hidden = description === '';

        renderSelectedItemGuidance(data.item, data.analysis, data.nearby_centres || []);
        if (data.item && data.item.category) {
            updateMapMarkers(data.nearby_centres || []);
        }
    })
    .catch(function(err) {
        console.error('Error fetching item guidance:', err);
    });
}

document.querySelectorAll('[data-helper-action]').forEach(function(form) {
    var button = form.querySelector('button[type="submit"]');
    var label = button.textContent;

    form.addEventListener('submit', function(event) {
        if (button.disabled) {
            event.preventDefault();
            return;
        }
        button.textContent = button.dataset.pendingLabel;
        button.setAttribute('aria-busy', 'true');
        button.disabled = true;
    });

    window.addEventListener('pageshow', function() {
        if (button.getAttribute('aria-busy') === 'true') {
            button.textContent = label;
            button.removeAttribute('aria-busy');
            button.disabled = false;
        }
    });
});

var helperPhotos = JSON.parse(document.getElementById('strip-item-gallery').dataset.photos);
var helperPhotoIndex = 0;

function slideHelperPhoto(direction) {
    if (helperPhotos.length > 0) {
        helperPhotoIndex = (helperPhotoIndex + direction + helperPhotos.length) % helperPhotos.length;
    }
    document.getElementById('strip-item-img').src = helperPhotos[helperPhotoIndex] || '/images/figma/ecocycle-leaf.svg';
    document.getElementById('strip-item-gallery-controls').hidden = helperPhotos.length < 2;
    document.getElementById('strip-item-photo-count').textContent = (helperPhotoIndex + 1) + ' / ' + helperPhotos.length;
}

function renderSelectedItemGuidance(item, a, centres) {
    var emptyBox = document.getElementById('helper-empty-state');
    if (emptyBox) emptyBox.style.display = 'none';

    var strip = document.getElementById('selected-item-strip');
    if (strip) strip.style.display = 'flex';

    var panel = document.getElementById('guidance-display-panel');
    panel.style.display = 'flex';
    panel.querySelectorAll('[data-helper-action]').forEach(function(form) {
        form.action = form.dataset.helperAction.replace('__item__', String(item.id));
    });
    document.getElementById('helper-generate-waste-report').disabled = item.has_waste_record;
    document.getElementById('helper-waste-record-notice').hidden = !item.has_waste_record;
    document.getElementById('helper-waste-suggestion')?.remove();

    helperPhotos = item.images || [];
    helperPhotoIndex = 0;
    slideHelperPhoto(0);

    var catEl = document.getElementById('strip-item-category');
    if (catEl) catEl.textContent = item.category || 'Non-Reusable';

    var qtyEl = document.getElementById('strip-item-qty');
    if (qtyEl) qtyEl.textContent = (item.quantity || 0) + ' ' + (item.unit || '');

    var condEl = document.getElementById('strip-item-condition');
    if (condEl) condEl.textContent = item.condition || '';

    var nameEl = document.getElementById('strip-item-name');
    if (nameEl) nameEl.textContent = item.name || 'Non-Reusable Material';

    // 1. Handling & Strategy
    var valBadge = document.getElementById('guidance-value-badge');
    if (valBadge) valBadge.textContent = a.estimated_value_myr || 'Industrial Waste Recovery';

    var handlingText = document.getElementById('guidance-handling-text');
    if (handlingText) {
        var str = (a.action_recommendation || '') + (a.strategy ? ' — ' + a.strategy : '');
        handlingText.textContent = str;
    }

    // 2. Action steps
    var actionsEl = document.getElementById('guidance-owner-actions');
    if (actionsEl) {
        var steps = (a.owner_actions && a.owner_actions.length) ? a.owner_actions : (a.recycling_steps || []);
        actionsEl.innerHTML = steps.map(function(s) {
            return '<li>' + escapeHtml(s) + '</li>';
        }).join('');
    }

    // 3. Alternative repurposing
    var repurposeBox = document.getElementById('guidance-repurpose-box');
    var repurposeEl = document.getElementById('guidance-repurpose-ideas');
    if (repurposeBox && repurposeEl) {
        var ideas = a.repurpose_ideas && a.repurpose_ideas.length ? a.repurpose_ideas : (a.repurposing_ideas || []);
        if (ideas.length > 0) {
            repurposeBox.style.display = 'block';
            repurposeEl.innerHTML = ideas.map(function(i) {
                return '<li>' + escapeHtml(i) + '</li>';
            }).join('');
        } else {
            repurposeBox.style.display = 'none';
        }
    }

    // 4. Qualitative environmental & carbon impact
    var envImpact = document.getElementById('guidance-env-impact');
    if (envImpact) envImpact.textContent = a.environmental_impact || 'Proper segregation and licensed recovery reduce landfill burden and prevent pollution.';

    var carbonImpact = document.getElementById('guidance-carbon-impact');
    if (carbonImpact) carbonImpact.textContent = a.carbon_impact || a.carbon_saving_estimate || 'Diverting non-reusable material to verified recycling avoids landfill emissions.';

    // 5. Risks
    var risksText = document.getElementById('guidance-risks-text');
    if (risksText) risksText.textContent = a.improper_disposal_risks || a.disposal_warning || 'Unauthorized dumping violates Environmental Quality Act regulations.';

    // Render suitable nearby facilities in right column list
    renderNearbyCentres(centres);
}

function renderNearbyCentres(centres, alternatives) {
    var container = document.getElementById('facility-list-container');
    if (!container) return;

    if (!centres || centres.length === 0) {
        var altList = (Array.isArray(alternatives) && alternatives.length > 0) ? alternatives : [
            'Contact your local council (PBT) or state solid waste authority (SWCorp / KDEB) for approved disposal points.',
            'Verify licensing under DOE Malaysia before transporting specialized or contaminated materials.',
            'Keep the material segregated, dry, and clearly labelled until an authorized facility confirms acceptance.'
        ];
        container.innerHTML = '<div style="padding:16px;background:#fffbeb;border:1px solid #fde68a;border-left:3px solid #b45309;color:#78350f;font-size:12.5px;line-height:1.55;">' +
            '<strong style="display:block;color:#92400e;margin-bottom:6px;">No Verified Facilities Found Nearby</strong>' +
            'No verified facilities in our directory confirm acceptance for this material category near your registered location:' +
            '<ul style="margin:6px 0 0;padding-left:18px;">' +
            altList.map(function(a) { return '<li>' + escapeHtml(a) + '</li>'; }).join('') +
            '</ul></div>';
        return;
    }

    container.innerHTML = centres.map(function(c, idx) {
        var badgeClass = 'alternative';
        if (c.verified_acceptance && c.suitability_tier === 'Most Suitable') {
            badgeClass = 'most-suitable';
        } else if (c.verified_acceptance && c.suitability_tier === 'Highly Suitable') {
            badgeClass = 'highly-suitable';
        }

        var reasonHtml = c.suitability_reason
            ? '<div class="suitability-reason-text">' + escapeHtml(c.suitability_reason) + '</div>'
            : '';

        var subtypesHtml = (c.subtypes && c.subtypes.length)
            ? '<div style="margin-top:2px;color:#475569;"><strong>Specialized Subtypes:</strong> ' + escapeHtml(c.subtypes.join(', ')) + '</div>'
            : ((c.accepted_materials && c.accepted_materials.length)
                ? '<div style="margin-top:2px;color:#475569;"><strong>Accepts:</strong> ' + escapeHtml(c.accepted_materials.join(', ')) + '</div>'
                : '');

        return '<article class="facility-card" id="facility-card-' + c.id + '" onclick="focusFacilityOnMap(' + idx + ')">' +
            '<div class="facility-header">' +
                '<div>' +
                    '<h3 class="facility-name">' + escapeHtml(c.name) + '</h3>' +
                    '<div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:3px;">' +
                        '<span class="suitability-pill ' + badgeClass + '">' + escapeHtml(c.verified_acceptance ? (c.suitability_badge || 'Verified Specialist').replace('⭐', '').trim() : 'Contact to confirm') + '</span>' +
                        '<span style="font-size:10.5px;background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:2px 6px;font-weight:700;">' + escapeHtml(c.license) + '</span>' +
                    '</div>' +
                '</div>' +
                '<span class="distance-pill">' + c.distance_km + ' km from My Address</span>' +
            '</div>' +
            reasonHtml +
            '<div class="facility-meta">' +
                '<div><strong>Address:</strong> ' + escapeHtml(c.address) + '</div>' +
                '<div style="margin-top:2px;"><strong>Phone:</strong> ' + escapeHtml(c.phone) + ' &middot; <strong>Hours:</strong> ' + escapeHtml(c.operating_hours) + '</div>' +
                subtypesHtml +
            '</div>' +
            '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:4px;">' +
                '<a href="' + escapeHtml(c.directions_url) + '" target="_blank" rel="noopener noreferrer" class="btn-directions" onclick="event.stopPropagation();">' +
                    'Get Directions on Google Maps' +
                '</a>' +
            '</div>' +
        '</article>';
    }).join('');
}

function escapeHtml(text) {
    var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

document.addEventListener('DOMContentLoaded', initInteractiveMap);
</script>
</body>
</html>
