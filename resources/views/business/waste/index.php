<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wastage Monitoring &amp; Recovery &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .waste-workspace {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
        }
        .waste-workspace .page-header {
            align-items: center;
            flex-wrap: wrap;
            gap: 12px 20px;
            padding: 0;
            border: 0;
        }
        .waste-workspace .page-header h1 {
            color: #14532d;
            font-size: clamp(26px, 3vw, 40px);
        }
        .business-dashboard-page.waste-page :is(.waste-workspace, #add-waste-modal, #update-status-modal) :is(button, .btn-update-status) {
            border-radius: 999px !important;
        }
        .waste-workspace :is(.btn-search, .btn-save) {
            background: #176b40;
            border-color: #176b40;
        }
        .waste-workspace :is(.btn-search, .btn-save):hover {
            background: #145331;
        }
        .waste-workspace .directory-table th {
            background: #eef5eb;
            color: #14532d;
        }
        .status-badge-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 0;
            font-size: 11px;
            font-weight: 700;
        }
        .status-in_storage { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .status-scheduled_pickup { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .status-sent_to_facility { background: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe; }
        .status-recycled { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .status-composted { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
        .btn-update-status {
            padding: 5px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 0;
            background: #ffffff;
            color: #334155;
            font: 600 11.5px var(--font-main);
            cursor: pointer;
        }
        .btn-update-status:hover {
            background: #f1f5f9;
        }
        .waste-row-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            white-space: nowrap;
        }
        .waste-row-actions form { margin: 0; }
        .waste-row-actions .btn-update-status {
            display: inline-flex;
            align-items: center;
            border-radius: 6px;
            text-decoration: none;
            line-height: 1.4;
        }
        .waste-row-actions .waste-delete {
            background: #fff5f5;
            border-color: #fecaca;
            color: #991b1b;
        }
        #add-waste-modal {
            --scrap-modal-inset: clamp(16px, 3vw, 28px);
        }
        body.business-dashboard-page.waste-page #add-waste-modal {
            background: rgb(20 44 32 / 55%) !important;
            backdrop-filter: blur(3px);
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-dialog {
            width: min(960px, calc(100vw - 32px)) !important;
            max-width: 960px !important;
            max-height: calc(100vh - 40px) !important;
            border: 1px solid #d5e5da !important;
            border-radius: 24px !important;
            background: #fffdf5 !important;
            box-shadow: 0 24px 65px rgb(24 60 48 / 22%) !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal :is(.modal-header, .modal-body, .modal-footer) {
            padding-inline: var(--scrap-modal-inset) !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-header {
            gap: 12px;
            padding-block: 18px !important;
            border-bottom: 1px solid #65bb91 !important;
            border-radius: 23px 23px 0 0 !important;
            background: radial-gradient(ellipse at 100% 0%, #39795b, transparent 65%), #075039 !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-header h3 {
            color: #fff !important;
            font-family: var(--font-display);
            font-size: 20px !important;
            letter-spacing: -.02em;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-close-btn {
            width: 38px !important;
            height: 38px !important;
            border: 1px solid rgb(255 255 255 / 35%) !important;
            border-radius: 50% !important;
            background: rgb(255 255 255 / 16%) !important;
            color: #fff !important;
            font-size: 17px !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-close-btn:hover {
            border-color: #65bb91 !important;
            background: #286a50 !important;
            color: #fff !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body {
            gap: 16px !important;
            background: #fffdf5 !important;
            color: #183c30 !important;
            scrollbar-color: #65bb91 #e5f0df !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body::-webkit-scrollbar-track {
            border-radius: 999px !important;
            background: #e5f0df !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body::-webkit-scrollbar-thumb {
            border-radius: 999px !important;
            background: #65bb91 !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body::-webkit-scrollbar-thumb:hover {
            background: #39795b !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body .form-group {
            gap: 7px;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body label {
            color: #183c30 !important;
            font-weight: 700;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .waste-inventory-autofill {
            padding: 14px 16px;
            border: 1px solid #dce9e1;
            border-radius: 16px !important;
            background: #e5f0df;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body :is(input, select, textarea) {
            min-height: 44px;
            border: 1px solid #cbded4 !important;
            border-radius: 12px !important;
            background: #f6faf7 !important;
            color: #183c30 !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body textarea {
            min-height: 78px;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body input[type="date"] {
            width: 100%;
            padding: 10px 12px;
            font: 13.5px var(--font-main);
            box-sizing: border-box;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-body :is(input, select, textarea):focus {
            border-color: #65bb91 !important;
            box-shadow: 0 0 0 3px rgb(101 187 145 / 20%) !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-footer {
            justify-content: flex-end !important;
            flex-wrap: wrap;
            gap: 10px !important;
            padding-block: 14px !important;
            border-top: 1px solid #d3e3cf !important;
            border-radius: 0 0 23px 23px !important;
            background: #e5f0df !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-footer :is(.btn-cancel, .btn-save) {
            min-height: 44px;
            padding: 10px 18px !important;
            border-radius: 999px !important;
            font-weight: 700;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-footer .btn-cancel {
            border: 1px solid #b5d1ba !important;
            background: #fff !important;
            color: #183c30 !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-footer .btn-cancel:hover {
            border-color: #65bb91 !important;
            background: #f2f7f3 !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-footer .btn-save {
            border: 1px solid #075039 !important;
            background: #075039 !important;
            color: #fff !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal .modal-footer .btn-save:hover {
            border-color: #286a50 !important;
            background: #286a50 !important;
        }
        body.business-dashboard-page.waste-page #add-waste-modal :is(button, input, select, textarea):focus-visible {
            outline: 2px solid #65bb91 !important;
            outline-offset: 2px;
        }
        @media (max-width: 600px) {
            body.business-dashboard-page.waste-page #add-waste-modal .modal-dialog {
                width: calc(100vw - 24px) !important;
                max-height: calc(100dvh - 24px) !important;
                border-radius: 17px !important;
            }
            body.business-dashboard-page.waste-page #add-waste-modal .modal-header {
                border-radius: 16px 16px 0 0 !important;
            }
            body.business-dashboard-page.waste-page #add-waste-modal .modal-footer {
                border-radius: 0 0 16px 16px !important;
            }
            body.business-dashboard-page.waste-page #add-waste-modal .modal-footer :is(.btn-cancel, .btn-save) {
                flex: 1 1 100%;
            }
        }
        body.business-dashboard-page.waste-page #update-status-modal {
            --scrap-modal-inset: clamp(16px, 3vw, 28px);
            background: rgb(20 44 32 / 55%) !important;
            backdrop-filter: blur(3px);
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-dialog {
            width: min(960px, calc(100vw - 32px)) !important;
            max-width: 960px !important;
            max-height: calc(100vh - 40px) !important;
            border: 1px solid #d5e5da !important;
            border-radius: 24px !important;
            background: #fffdf5 !important;
            box-shadow: 0 24px 65px rgb(24 60 48 / 22%) !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-header {
            gap: 12px;
            padding: 18px var(--scrap-modal-inset) !important;
            border-bottom: 1px solid #65bb91 !important;
            border-radius: 23px 23px 0 0 !important;
            background: radial-gradient(ellipse at 100% 0%, #39795b, transparent 65%), #075039 !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-header h3 {
            color: #fff !important;
            font-family: var(--font-display);
            font-size: 20px !important;
            letter-spacing: -.02em;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-close-btn {
            width: 38px !important;
            height: 38px !important;
            border: 1px solid rgb(255 255 255 / 35%) !important;
            border-radius: 50% !important;
            background: rgb(255 255 255 / 16%) !important;
            color: #fff !important;
            font-size: 17px !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-close-btn:hover {
            border-color: #65bb91 !important;
            background: #286a50 !important;
            color: #fff !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body {
            gap: 16px !important;
            background: #fffdf5 !important;
            color: #183c30 !important;
            scrollbar-color: #65bb91 #e5f0df !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body::-webkit-scrollbar-track {
            border-radius: 999px !important;
            background: #e5f0df !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body::-webkit-scrollbar-thumb {
            border-radius: 999px !important;
            background: #65bb91 !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body .form-group {
            gap: 7px;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body .form-group[hidden] {
            display: none !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body label {
            color: #183c30 !important;
            font-weight: 700;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body small {
            color: #687970;
            line-height: 1.5;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body :is(input, select, textarea) {
            min-height: 44px;
            border: 1px solid #cbded4 !important;
            border-radius: 12px !important;
            background: #f6faf7 !important;
            color: #183c30 !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body textarea {
            min-height: 78px;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-body :is(input, select, textarea):focus {
            border-color: #65bb91 !important;
            box-shadow: 0 0 0 3px rgb(101 187 145 / 20%) !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-footer {
            justify-content: flex-end !important;
            gap: 10px !important;
            padding: 14px var(--scrap-modal-inset) !important;
            border-top: 1px solid #d3e3cf !important;
            border-radius: 0 0 23px 23px !important;
            background: #e5f0df !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-footer :is(.btn-cancel, .btn-save) {
            min-height: 44px;
            padding: 10px 18px !important;
            border-radius: 999px !important;
            font-weight: 700;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-footer .btn-cancel {
            border: 1px solid #b5d1ba !important;
            background: #fff !important;
            color: #183c30 !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-footer .btn-cancel:hover {
            border-color: #65bb91 !important;
            background: #f2f7f3 !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-footer .btn-save {
            border: 1px solid #075039 !important;
            background: #075039 !important;
            color: #fff !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal .modal-footer .btn-save:hover {
            border-color: #286a50 !important;
            background: #286a50 !important;
        }
        body.business-dashboard-page.waste-page #update-status-modal :is(button, input, select, textarea):focus-visible {
            outline: 2px solid #65bb91 !important;
            outline-offset: 2px;
        }
        @media (max-width: 600px) {
            body.business-dashboard-page.waste-page #update-status-modal .modal-dialog {
                width: calc(100vw - 24px) !important;
                max-height: calc(100dvh - 24px) !important;
                border-radius: 17px !important;
            }
            body.business-dashboard-page.waste-page #update-status-modal .modal-header {
                border-radius: 16px 16px 0 0 !important;
            }
            body.business-dashboard-page.waste-page #update-status-modal .modal-footer {
                flex-wrap: wrap;
                border-radius: 0 0 16px 16px !important;
            }
            body.business-dashboard-page.waste-page #update-status-modal .modal-footer :is(.btn-cancel, .btn-save) {
                flex: 1 1 100%;
            }
        }
        .waste-workspace .page-header {
            margin-bottom: 22px;
            padding-bottom: 18px;
            border-bottom: 1px solid #dbe5d8;
        }
        .waste-workspace .page-header h1 {
            color: #18583C;
            font-size: clamp(28px, 3vw, 38px);
            letter-spacing: -.04em;
        }
        .waste-workspace .page-header p {
            max-width: 860px;
            color: #756b60;
            font-size: 14px;
            line-height: 1.55;
        }
        .waste-workspace .waste-primary-btn {
            min-height: 44px;
            padding: 0 20px;
            border-radius: 999px !important;
            font-weight: 700;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-success-message,
        body.business-dashboard-page.waste-page .waste-workspace .waste-error-message {
            margin: 0 0 18px;
            padding: 12px 16px;
            border-radius: 12px !important;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.5;
        }
        .waste-success-message {
            border: 1px solid #d8e3d5;
            border-left: 4px solid #18583C;
            background: #eef3e9;
            color: #18583C;
        }
        .waste-error-message {
            border: 1px solid #efcfcb;
            border-left: 4px solid #a52832;
            background: #fff5f2;
            color: #8e2930;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-filter-panel {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 20px;
            padding: 16px;
            border: 1px solid #dbe5d8;
            border-radius: 16px !important;
            background: #fff;
            box-shadow: 0 7px 20px rgba(31, 69, 39, .045);
        }
        .waste-filter-form {
            display: grid;
            flex: 1 1 auto;
            grid-template-columns: minmax(190px, 1.2fr) minmax(145px, .9fr) minmax(165px, .9fr) auto auto;
            align-items: center;
            gap: 10px;
            min-width: 0;
            margin: 0;
        }
        .waste-workspace .waste-filter-form :is(.waste-filter-search, .waste-filter-select) {
            box-sizing: border-box;
            width: 100%;
            min-width: 0;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #d4dfd2;
            border-radius: 9px !important;
            background: #fff;
            color: #382B23;
            font: 400 13px var(--font-main);
        }
        .waste-workspace .waste-filter-form :is(.waste-filter-search, .waste-filter-select):focus {
            border-color: #C5A66B;
            box-shadow: 0 0 0 3px rgba(197, 166, 107, .18);
            outline: 0;
        }
        .waste-workspace .waste-filter-submit {
            min-height: 42px;
            padding: 0 17px;
            border-radius: 999px !important;
            white-space: nowrap;
        }
        .waste-clear-link {
            color: #8e2930;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }
        .waste-clear-link:hover { text-decoration: underline; }
        body.business-dashboard-page.waste-page .waste-workspace .waste-result-count {
            flex: 0 0 auto;
            padding: 7px 11px;
            border: 1px solid #e2d8c3;
            border-radius: 999px !important;
            background: #f7f2e7;
            color: #59483A;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-table-card {
            overflow-x: auto;
            border: 1px solid #dbe5d8;
            border-radius: 16px !important;
            background: #fff;
            box-shadow: 0 8px 24px rgba(31, 69, 39, .05);
        }
        .waste-workspace .waste-table {
            min-width: 1020px;
            margin: 0;
        }
        .waste-workspace .waste-table th {
            padding: 13px 14px;
            border-top: 0;
            border-color: #e3eade;
            background: #f1f3eb;
            color: #516556;
        }
        .waste-workspace .waste-table td {
            padding: 15px 14px;
            border-color: #e6ebe2;
            color: #59483A;
        }
        .waste-workspace .waste-table tbody tr:hover td {
            background: #fbf9f4;
        }
        .waste-workspace .waste-table td:first-child strong {
            color: #18583C !important;
            font-size: 13.5px;
        }
        body.business-dashboard-page.waste-page .waste-workspace .status-badge-pill {
            padding: 5px 10px;
            border-radius: 999px !important;
            font-size: 10.5px;
            letter-spacing: .01em;
        }
        .status-in_storage { background: #f5efdf; color: #71531d; border-color: #e5d3a7; }
        .status-scheduled_pickup { background: #edf3e9; color: #18583C; border-color: #d5e1d0; }
        .status-sent_to_facility { background: #f7e9df; color: #79472f; border-color: #e8cdb9; }
        .status-recycled,
        .status-composted { background: #e9f3eb; color: #18583C; border-color: #c9dfce; }
        .waste-row-actions {
            gap: 7px;
        }
        .waste-row-actions .btn-update-status {
            min-height: 34px;
            justify-content: center;
            padding: 6px 12px;
            border-radius: 999px !important;
            font-size: 11px;
        }
        .waste-row-actions .waste-action-report {
            border-color: #C5A66B;
            background: #fbf8f1;
            color: #59483A;
            text-decoration: none;
        }
        .waste-row-actions .waste-action-report:hover {
            background: #f3eddf;
            color: #382B23;
        }
        .waste-row-actions .waste-action-update {
            border-color: #18583C;
            background: #18583C;
            color: #fff;
        }
        .waste-row-actions .waste-action-update:hover:not(:disabled) {
            border-color: #382B23;
            background: #382B23;
            color: #fff;
        }
        .waste-row-actions .waste-action-update:disabled {
            opacity: .5;
            cursor: not-allowed;
        }
        .waste-row-actions .waste-delete {
            border-color: #e8c7c4;
            border-radius: 999px !important;
            background: #fff5f2;
            color: #9b3438;
        }
        .waste-pagination {
            padding: 14px 18px;
            border-top: 1px solid #e6ebe2;
            background: #fbf9f4;
        }
        .waste-empty-state {
            display: flex;
            min-height: 290px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
            text-align: center;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-empty-icon {
            display: grid;
            width: 52px;
            height: 52px;
            place-items: center;
            margin-bottom: 14px;
            border-radius: 50% !important;
            background: #edf3e9;
            color: #18583C;
        }
        .waste-empty-icon svg { width: 25px; height: 25px; }
        .waste-empty-title {
            margin: 0 0 6px;
            color: #18583C;
            font-size: 16px;
        }
        .waste-empty-copy {
            max-width: 460px;
            margin: 0 0 18px;
            color: #756b60;
            font-size: 13px;
            line-height: 1.55;
        }
        @media (max-width: 1020px) {
            .waste-filter-panel {
                align-items: stretch;
                flex-direction: column;
            }
            .waste-result-count { align-self: flex-start; }
        }
        @media (max-width: 760px) {
            .waste-workspace .page-header { align-items: flex-start; }
            .waste-header-actions { width: 100%; }
            .waste-header-actions .waste-primary-btn { width: 100%; justify-content: center; }
            .waste-filter-form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .waste-filter-search { grid-column: 1 / -1; }
            .waste-filter-submit { grid-column: 1 / 2; }
            .waste-clear-link { grid-column: 2 / 3; justify-self: center; }
        }
        @media (max-width: 480px) {
            .waste-workspace .page-header h1 { font-size: 27px; }
            .waste-filter-panel { padding: 12px; }
            .waste-filter-form { grid-template-columns: minmax(0, 1fr); }
            .waste-filter-search,
            .waste-filter-submit,
            .waste-clear-link { grid-column: 1; }
            .waste-clear-link { justify-self: start; }
            .waste-filter-submit { width: 100%; }
        }
        body.business-dashboard-page.waste-page .waste-workspace {
            min-height:calc(100vh - var(--workspace-topbar-height, 82px));
            width:100%; max-width:none; box-sizing:border-box;
            --waste-ink:#183c30;
            --waste-muted:#687970;
            --waste-surface:#fff;
            --waste-border:#dce9e1;
            --waste-soft:#e5f0df;
            --waste-input:#f6faf7;
            background:#eaf1f5 !important;
            color:var(--waste-ink);
            font-family:Manrope, 'DM Sans', sans-serif;
        }
        body.business-dashboard-page.waste-page .waste-workspace :is(.waste-filter-panel,.waste-table-card,.waste-success-message) {
            border:1px solid var(--waste-border); border-radius:22px;
            background:var(--waste-surface); box-shadow:0 14px 34px rgb(30 76 57 / 7%);
        }
        body.business-dashboard-page.waste-page .waste-workspace :is(.waste-filter-search,.waste-filter-select) {
            min-height:44px; border:1px solid var(--waste-border); border-radius:12px;
            background:var(--waste-input); color:var(--waste-ink);
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-table th {
            background:var(--waste-soft); color:var(--waste-ink); font-size:11px; font-weight:800; letter-spacing:.08em;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-table td { border-color:var(--waste-border); color:var(--waste-ink); }
        body.business-dashboard-page.waste-page .waste-workspace .status-badge-pill {
            white-space:nowrap; width:max-content; flex-wrap:nowrap;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-table tbody tr:hover td { background:var(--waste-input); }
        body.business-dashboard-page.waste-page .waste-workspace :is(.waste-primary-btn,.waste-filter-submit,.waste-action-update) {
            background:#075039; color:#fff; border-color:#075039; border-radius:999px !important;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-action-report {
            background:var(--waste-input); color:var(--waste-ink); border-color:var(--waste-border);
        }
        body.business-dashboard-page.waste-page .waste-workspace :is(.waste-primary-btn,.waste-filter-submit,.waste-action-update):enabled:hover {
            background:#286a50; border-color:#286a50;
        }
        .waste-workspace .waste-pagination { background:var(--waste-input); }
        body.business-dashboard-page.waste-page .waste-workspace .waste-filter-panel {
            display:block; padding:24px; border-radius:24px !important;
        }
        .waste-workspace .waste-filter-form {
            display:grid; grid-template-columns:1.5fr repeat(2,minmax(0,1fr)); gap:14px; align-items:end;
        }
        .waste-workspace .waste-filter-field { display:grid; gap:8px; min-width:0; }
        .waste-workspace .waste-filter-field label { color:var(--waste-ink); font-size:13px; font-weight:700; }
        .waste-workspace .waste-filter-footer {
            grid-column:1 / -1; display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:12px;
            border-top:1px solid var(--waste-border); padding-top:14px;
        }
        body.business-dashboard-page.waste-page .waste-workspace .waste-result-count { background:var(--waste-soft); color:var(--waste-ink); border-color:var(--waste-border); }
        @media(max-width:760px) {
            .waste-workspace .waste-filter-form { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .waste-workspace .waste-filter-field:first-child { grid-column:1 / -1; }
        }
        @media(max-width:480px) {
            .waste-workspace .waste-filter-form { grid-template-columns:1fr; }
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page .waste-workspace {
            --waste-ink:#dce9e0; --waste-muted:#b7c7c0; --waste-surface:#303b40;
            --waste-border:#53615d; --waste-soft:#394b42; --waste-input:#39474a; background:#252d32 !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #add-waste-modal :is(.modal-dialog,.modal-body) {
            background:#303b40 !important; color:#dce9e0 !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #add-waste-modal :is(.modal-footer,.waste-inventory-autofill) {
            background:#394b42 !important; border-color:#53615d !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #add-waste-modal .modal-body :is(label,input,select,textarea) {
            color:#dce9e0 !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #add-waste-modal .modal-body :is(input,select,textarea) {
            background:#39474a !important; border-color:#53615d !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #update-status-modal :is(.modal-dialog,.modal-body) {
            background:#303b40 !important; color:#dce9e0 !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #update-status-modal .modal-footer {
            background:#394b42 !important; border-color:#53615d !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #update-status-modal .modal-body :is(label,small,input,select,textarea) {
            color:#dce9e0 !important;
        }
        html[data-theme="dark"] body.business-dashboard-page.waste-page #update-status-modal .modal-body :is(input,select,textarea) {
            background:#39474a !important; border-color:#53615d !important;
        }
    </style>
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page waste-page">
    <?php include resource_path('views/business/partials/topbar.php'); ?>

    <div class="dashboard-layout">
        <?php 
            $activeNav = 'waste';
            include resource_path('views/business/partials/sidebar.php'); 
        ?>

        <main class="dashboard-main-content waste-workspace">
            <header class="page-header">
                <div class="section-header-title">
                    <h1>Wastage Monitoring &amp; Scrap Recovery</h1>
                    <p>Track, manage, and divert industrial scrap and non-reusable byproducts away from landfills toward licensed Malaysian circular recyclers.</p>
                </div>
                <div class="waste-header-actions">
                    <button type="button" class="btn-search waste-primary-btn" onclick="openAddWasteModal()">
                        <span>Add Entry</span>
                    </button>
                </div>
            </header>

            <?php if (session('status')): ?>
                <div class="waste-success-message">
                    <?= session('status') ?>
                </div>
            <?php endif; ?>

            <?php foreach (['facility_payment_rm', 'inventory_item_id'] as $field): ?>
                <?php if ($errors->has($field)): ?>
                    <p class="waste-error-message" role="alert"><?= e($errors->first($field)) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>

            <!-- Filters -->
            <div class="waste-filter-panel">
                <form method="GET" action="/business/waste-monitoring" class="waste-filter-form">
                    <div class="waste-filter-field">
                    <label for="waste-search">Search</label>
                    <input id="waste-search" class="waste-filter-search" type="text" name="search" value="<?= e($search) ?>" placeholder="Search scrap or facility...">
                    </div>

                    <div class="waste-filter-field">
                    <label for="waste-status">Status</label>
                    <select id="waste-status" class="waste-filter-select" name="status">
                        <option value="">All Statuses</option>
                        <option value="in_storage" <?= $selectedStatus === 'in_storage' ? 'selected' : '' ?>>In Storage</option>
                        <option value="scheduled_pickup" <?= $selectedStatus === 'scheduled_pickup' ? 'selected' : '' ?>>Pickup Scheduled</option>
                        <option value="sent_to_facility" <?= $selectedStatus === 'sent_to_facility' ? 'selected' : '' ?>>Received by Facility</option>
                        <option value="recycled" <?= $selectedStatus === 'recycled' ? 'selected' : '' ?>>Recycled / Repurposed</option>
                        <option value="composted" <?= $selectedStatus === 'composted' ? 'selected' : '' ?>>Composted</option>
                    </select>
                    </div>

                    <div class="waste-filter-field">
                    <label for="waste-category">Category</label>
                    <select id="waste-category" class="waste-filter-select" name="waste_type">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $selectedCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                    </div>

                    <div class="waste-filter-footer">
                    <div class="waste-result-count">Showing <?= $records->total() ?> scrap logs</div>
                    <button type="submit" class="btn-search waste-filter-submit">
                        Filter
                    </button>
                    <?php if ($search || $selectedStatus || $selectedCategory): ?>
                        <a class="waste-clear-link" href="/business/waste-monitoring">Clear</a>
                    <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Wastage Table -->
            <div class="waste-table-card">
                <?php if ($records->isNotEmpty()): ?>
                    <table class="directory-table waste-table">
                        <thead>
                            <tr>
                                <th>Material / Scrap Name</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <th>Facility / Destination</th>
                                <th>Date</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): 
                                $statusLabels = [
                                    'in_storage' => 'In Storage',
                                    'scheduled_pickup' => 'Pickup Scheduled',
                                    'sent_to_facility' => 'Received by Facility',
                                    'recycled' => 'Recycled / Repurposed',
                                    'composted' => 'Composted',
                                ];
                                $label = $statusLabels[$record->status] ?? ucfirst(str_replace('_', ' ', $record->status));
                            ?>
                                <tr>
                                    <td>
                                        <strong style="color:#113624;display:block;"><?= e($record->material_name) ?></strong>
                                    </td>
                                    <td style="color:var(--text-secondary);"><?= e($record->waste_type) ?></td>
                                    <td style="font-weight:700;color:#123020;">
                                        <?= number_format((float) $record->quantity, 2) ?> <?= e($record->unit) ?>
                                    </td>
                                    <td>
                                        <span class="status-badge-pill status-<?= e($record->status) ?>">
                                            <?= e($label) ?>
                                        </span>
                                    </td>
                                    <td style="color:#2f4637;">
                                        <strong><?= e($record->facility_name ?: 'Internal Holding Facility') ?></strong>
                                        <?php if (!empty($record->facility_location)): ?>
                                            <span style="font-size:11.5px;color:var(--text-muted);display:block;"><?= e($record->facility_location) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:var(--text-muted);font-size:12px;">
                                        <?= e(\App\Services\MalaysiaTimeFormatter::date($record->recorded_at)) ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <div class="waste-row-actions">
                                            <a class="btn-update-status waste-action-report" href="<?= e(route('business.waste.report', $record)) ?>" aria-label="View Report">Report</a>
                                            <button type="button" class="btn-update-status waste-action-update" <?= $record->isFinalized() ? 'disabled' : '' ?> onclick='openUpdateStatusModal(<?= $record->id ?>, "<?= e($record->status) ?>", "<?= e(addslashes($record->facility_name ?? '')) ?>", "<?= e(addslashes($record->facility_location ?? '')) ?>", "<?= e($record->facility_payment_rm ?? '') ?>")'>
                                                Status
                                            </button>
                                            <?php if (! $record->isFinalized()): ?>
                                            <form method="POST" action="<?= route('business.waste.destroy', $record) ?>" onsubmit="return confirm('Delete this scrap monitoring entry?');">
                                                <?= csrf_field() ?>
                                                <?= method_field('DELETE') ?>
                                                <button type="submit" class="btn-update-status waste-delete" title="Delete">Delete</button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="waste-pagination">
                        <?= $records->links()?->toHtml() ?>
                    </div>
                <?php else: ?>
                    <div class="waste-empty-state">
                        <span class="waste-empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.5 3.5C12 3.8 5.4 6.7 5.4 13.1c0 3 2 5 4.8 5 6.5 0 8.8-6.8 10.3-14.6Z"/><path d="M3.5 21c2.4-5.2 6.6-8.7 12-11"/></svg>
                        </span>
                        <h4 class="waste-empty-title">No Wastage Records Found</h4>
                        <p class="waste-empty-copy">
                            Keep track of all non-reusable cutoffs and factory scrap. You can log manual entries or route scrap directly from your Inventory using EcoCycle Helper.
                        </p>
                        <button type="button" class="btn-search waste-primary-btn" onclick="openAddWasteModal()">
                            + Log First Scrap Entry
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add Wastage Modal -->
    <div class="modal-backdrop" id="add-waste-modal" style="display:none;" onclick="if(event.target===this)closeAddWasteModal()">
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="add-waste-heading">
            <div class="modal-header">
                <h3 id="add-waste-heading">Log Non-Reusable Scrap Entry</h3>
                <button type="button" class="modal-close-btn" onclick="closeAddWasteModal()" aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="<?= route('business.waste.store') ?>">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <!-- Quick Autofill from Inventory -->
                    <?php if (isset($notReusableInventory) && $notReusableInventory->isNotEmpty()): ?>
                        <div class="form-group waste-inventory-autofill">
                            <label for="w_inventory">
                                Select from Non-Reusable Inventory (Quick Autofill)
                            </label>
                            <select id="w_inventory" onchange="autofillWasteFromInventory(this)">
                                <option value="">-- Choose inventory scrap or type custom below --</option>
                                <?php foreach ($notReusableInventory as $inv): ?>
                                    <option value="<?= $inv->id ?>" <?= $loggedInventoryIds->has($inv->id) ? 'disabled' : '' ?>
                                        data-name="<?= e($inv->name) ?>"
                                        data-cat="<?= e($inv->category) ?>"
                                        data-qty="<?= (float) $inv->quantity ?>"
                                        data-unit="<?= e($inv->unit) ?>"
                                    >
                                        <?= e($inv->name) ?> (<?= (float) $inv->quantity ?> <?= e($inv->unit) ?>)<?= $loggedInventoryIds->has($inv->id) ? ' (Already logged)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="inventory_item_id" id="waste_inv_id" value="">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="w_name">Scrap / Material Name *</label>
                        <input type="text" id="w_name" name="material_name" required placeholder="e.g. Broken PVC Pipes &amp; Cutoffs">
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="w_type">Category *</label>
                            <select id="w_type" name="waste_type" required>
                                <option value="Plastics & rubber">Plastics &amp; rubber</option>
                                <option value="Metal & fabrication">Metal &amp; fabrication</option>
                                <option value="Furniture & wood products">Furniture &amp; wood products</option>
                                <option value="Textiles & apparel">Textiles &amp; apparel</option>
                                <option value="Electronics & electrical">Electronics &amp; electrical</option>
                                <option value="Chemicals & lubricants">Chemicals &amp; lubricants</option>
                                <option value="Food & beverage organic">Food &amp; beverage organic</option>
                                <option value="Packaging & paper">Packaging &amp; paper</option>
                                <option value="Other">Other industrial scrap</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="w_status">Current Status *</label>
                            <select id="w_status" name="status" onchange="updateFacilityPaymentRequirement(this)" required>
                                <option value="in_storage">In Storage</option>
                                <option value="scheduled_pickup">Pickup Scheduled</option>
                                <option value="sent_to_facility">Received by Facility</option>
                                <option value="recycled">Recycled / Repurposed</option>
                                <option value="composted">Composted</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="w_qty">Quantity *</label>
                            <input type="number" step="0.01" min="0.01" id="w_qty" name="quantity" required placeholder="e.g. 150">
                        </div>
                        <div class="form-group">
                            <label for="w_unit">Unit of Measure *</label>
                            <input type="text" id="w_unit" name="unit" required placeholder="kg, tons, units" value="kg">
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="w_facility">Destination Facility</label>
                            <input type="text" id="w_facility" name="facility_name" placeholder="e.g. Daikkin Recycling Center">
                        </div>
                        <div class="form-group">
                            <label for="w_location">Facility Location</label>
                            <input type="text" id="w_location" name="facility_location" placeholder="e.g. Shah Alam, Selangor">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="w_facility_payment">Facility Payment (RM)</label>
                        <input type="number" id="w_facility_payment" name="facility_payment_rm" step="0.01" min="0" max="99999999.99" aria-describedby="w_facility_payment_help">
                        <small id="w_facility_payment_help">Enter the total paid by the facility, or 0 if the facility paid nothing.</small>
                    </div>

                    <div class="form-group">
                        <label for="w_date">Date Recorded *</label>
                        <input type="date" id="w_date" name="recorded_at" value="<?= e(now(\App\Services\MalaysiaTimeFormatter::TIMEZONE)->toDateString()) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="w_notes">Notes / Observations (Optional)</label>
                        <textarea id="w_notes" name="notes" rows="2" placeholder="Storage area, batch ID, or recycling partner contact..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeAddWasteModal()">Cancel</button>
                    <button type="submit" class="btn-save">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal-backdrop" id="update-status-modal" style="display:none;" onclick="if(event.target===this)closeUpdateStatusModal()">
        <div class="modal-dialog" style="max-width:500px;">
            <div class="modal-header">
                <h3>Update Scrap Status</h3>
                <button type="button" class="modal-close-btn" onclick="closeUpdateStatusModal()" aria-label="Close">&times;</button>
            </div>
            <form id="update-status-form" method="POST" action="">
                <?= csrf_field() ?>
                <?= method_field('PUT') ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="up_status"><span>New Status <span style="color:#b91c1c;" aria-hidden="true">*</span></span></label>
                        <select id="up_status" name="status" onchange="updateFacilityPaymentRequirement(this)" required>
                            <option value="in_storage">In Storage</option>
                            <option value="scheduled_pickup">Pickup Scheduled</option>
                            <option value="sent_to_facility">Received by Facility</option>
                            <option value="recycled">Recycled / Repurposed</option>
                            <option value="composted">Composted</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="up_facility">Facility Name</label>
                        <input type="text" id="up_facility" name="facility_name" placeholder="e.g. Shan Poornam Recovery Center">
                    </div>
                    <div class="form-group">
                        <label for="up_location">Facility Location</label>
                        <input type="text" id="up_location" name="facility_location" placeholder="e.g. Penang">
                    </div>
                    <div class="form-group" id="up_facility_payment_group" hidden>
                        <label for="up_facility_payment_rm">Facility Payment (RM)</label>
                        <input type="number" id="up_facility_payment_rm" name="facility_payment_rm" step="0.01"
                               min="0" max="99999999.99" aria-describedby="up_facility_payment_rm_help" disabled>
                        <small id="up_facility_payment_rm_help">Enter the total the facility paid for this batch. Required for Received by Facility. Enter 0 if the facility paid nothing.</small>
                    </div>
                    <div class="form-group">
                        <label for="up_notes">Status Notes</label>
                        <textarea id="up_notes" name="notes" rows="2" placeholder="e.g. Collected by logistics truck, consignment note #123"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeUpdateStatusModal()">Cancel</button>
                    <button type="submit" class="btn-save">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openAddWasteModal() {
        var m = document.getElementById('add-waste-modal');
        m.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    function closeAddWasteModal() {
        document.getElementById('add-waste-modal').style.display = 'none';
        document.body.style.overflow = '';
    }
    function autofillWasteFromInventory(select) {
        var opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return;
        document.getElementById('waste_inv_id').value = opt.value;
        if (opt.dataset.name) document.getElementById('w_name').value = opt.dataset.name;
        if (opt.dataset.cat) document.getElementById('w_type').value = opt.dataset.cat;
        if (opt.dataset.qty) document.getElementById('w_qty').value = opt.dataset.qty;
        if (opt.dataset.unit) document.getElementById('w_unit').value = opt.dataset.unit;
    }

    function openUpdateStatusModal(id, currentStatus, currentFacility, currentLocation, currentFacilityPayment) {
        document.getElementById('update-status-form').action = '/business/waste-monitoring/' + id;
        document.getElementById('up_status').value = currentStatus;
        document.getElementById('up_facility').value = currentFacility || '';
        document.getElementById('up_location').value = currentLocation || '';
        document.getElementById('up_facility_payment_rm').value = currentFacilityPayment;
        updateFacilityPaymentRequirement(document.getElementById('up_status'));
        var m = document.getElementById('update-status-modal');
        m.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    function updateFacilityPaymentRequirement(statusSelect) {
        const showPayment = statusSelect.value === 'sent_to_facility';
        const payment = statusSelect.form.elements.facility_payment_rm;
        document.getElementById('up_facility_payment_group').hidden = !showPayment;
        payment.disabled = !showPayment;
        payment.required = showPayment;
    }
    function closeUpdateStatusModal() {
        document.getElementById('update-status-modal').style.display = 'none';
        document.body.style.overflow = '';
    }
    </script>
</body>
</html>
