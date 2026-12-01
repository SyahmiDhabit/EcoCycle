<?php

use App\Models\AdminNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\ViewErrorBag;

/** @var Collection<int, User> $businesses */
/** @var int $pendingCount */
/** @var int $approvedCount */
/** @var int $rejectedCount */
/** @var Collection<int, AdminNotification> $notifications */
/** @var int $unreadNotificationsCount */
/** @var ViewErrorBag $errors */
$notifications = $notifications ?? collect();
$unreadNotificationsCount = $unreadNotificationsCount ?? 0;
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme-scope="admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Business review - EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/admin/review.css?v=<?= filemtime(public_path('css/admin/review.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="admin-page">
<?php include resource_path('views/admin/workspace-header.php'); ?>
<main class="admin-content admin-workspace" id="admin-overview">


    <?php if (session('status')) { ?>
        <div class="admin-success" role="status"><?= e(session('status')) ?></div>
    <?php } ?>
    <?php if ($errors->any()) { ?>
        <div class="admin-alert" role="alert"><?= e($errors->first()) ?></div>
    <?php } ?>

    <div class="admin-dashboard-overview">
        <header class="admin-title admin-page-heading">
            <div>
                <h1>Welcome, Administrator</h1>
                <p class="admin-muted">Track business registrations and review applications that need your attention.</p>
            </div>
            <a class="admin-primary" href="#admin-applications">View all applications</a>
        </header>
        <section class="admin-stats" aria-label="Application totals">
            <article>
                <span>Awaiting review</span>
                <strong><?= $pendingCount ?></strong>
            </article>
            <article>
                <span>Approved businesses</span>
                <strong><?= $approvedCount ?></strong>
            </article>
            <article>
                <span>Changes requested</span>
                <strong><?= $rejectedCount ?></strong>
            </article>
        </section>

        <section class="admin-marketplace" aria-labelledby="admin-marketplace-title">
            <h2 id="admin-marketplace-title">Marketplace activity</h2>
            <p class="admin-muted">All-time totals and monthly activity based on payment date.</p>
            <div class="admin-marketplace-charts">
                <?php foreach ([
                    'amount' => ['Total paid by buyers', 'Confirmed payments in Malaysian ringgit.'],
                    'orders' => ['Paid purchase orders', 'Number of orders with a confirmed payment.'],
                ] as $metric => [$title, $description]) { ?>
                    <?php
                    $formatValue = $metric === 'amount'
                        ? fn (int $value): string => 'RM '.number_format($value / 100, 2)
                        : fn (int $value): string => number_format($value);
                    $maximum = max(1, max(array_column($marketplaceSummary['months'], $metric)));
                    ?>
                    <article class="admin-marketplace-chart admin-marketplace-chart--<?= e($metric) ?>">
                        <h3><?= e($title) ?></h3>
                        <strong><?= e($formatValue($marketplaceSummary[$metric])) ?></strong>
                        <p class="admin-muted"><?= e($description) ?></p>
                        <ul class="admin-marketplace-bars">
                            <?php foreach ($marketplaceSummary['months'] as $month => $values) { ?>
                                <li>
                                    <div class="admin-marketplace-column">
                                        <span><?= e($formatValue($values[$metric])) ?></span>
                                        <div aria-hidden="true" style="--bar-height: <?= $values[$metric] / $maximum * 100 ?>%"></div>
                                    </div>
                                    <span><?= e($month) ?></span>
                                </li>
                            <?php } ?>
                        </ul>
                    </article>
                <?php } ?>
            </div>
        </section>

        <section class="admin-pending-panel" aria-labelledby="admin-pending-title">
            <h2 id="admin-pending-title">Latest registrations awaiting review</h2>
            <?php $latestPending = $businesses->where('account_status', 'pending')->take(5); ?>
            <?php if ($latestPending->isEmpty()) { ?>
                <p class="admin-pending-empty">No registrations are awaiting review.</p>
            <?php } else { ?>
                <ul>
                    <?php foreach ($latestPending as $pendingBusiness) { ?>
                        <li>
                            <div>
                                <strong><?= e($pendingBusiness->business_name ?: $pendingBusiness->name) ?></strong>
                                <span><?= e($pendingBusiness->created_at?->timezone('Asia/Kuala_Lumpur')->format('j M Y, g:i A')) ?> MYT</span>
                            </div>
                            <a class="admin-outline" href="#business-card-<?= $pendingBusiness->id ?>">Review application</a>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>
    </div>

    <div id="admin-applications">
        <header class="admin-title admin-page-heading">
            <div>
                <h1>Business Management</h1>
                <p class="admin-muted">Review business profiles and SSM documents, then approve applications, request changes or reject them.</p>
            </div>
        </header>
        <section class="application-list">
            <h2>Submitted applications <span><?= $businesses->count() ?></span></h2>
            <?php if ($businesses->isEmpty()) { ?>
                <p class="admin-empty">No business applications have been submitted yet.</p>
            <?php } ?>

            <?php if ($businesses->isNotEmpty()) { ?>
                <div class="application-view-switch" role="group" aria-label="Application view">
                    <button type="button" class="admin-outline" data-application-view="table" aria-controls="application-table" aria-pressed="false">Table</button>
                    <button type="button" class="admin-outline" data-application-view="catalog" aria-controls="application-catalog" aria-pressed="true">Catalog Grid</button>
                </div>
            <?php } ?>
            <div class="application-table" id="application-table" hidden>
                <table>
                    <thead>
                        <tr><th scope="col">Business</th><th scope="col">SSM number</th><th scope="col">Industry</th><th scope="col">Submitted Date</th><th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($businesses as $business) { ?>
                            <tr>
                                <th scope="row"><?= e($business->business_name ?: $business->name) ?></th>
                                <td><?= e($business->business_registration_number) ?></td>
                                <td><?= e($business->industry) ?></td>
                                <td><?= e($business->created_at?->timezone('Asia/Kuala_Lumpur')->format('j M Y')) ?></td>
                                <td><span class="application-status status-<?= e($business->account_status) ?>"><?= e(ucfirst($business->account_status)) ?></span></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <div class="application-catalog" id="application-catalog">
                <?php foreach ($businesses as $business) { ?>
                    <?php
                    $bizInitials = strtoupper(substr($business->business_name ?: $business->name, 0, 2));
                    $fullAddress = implode(', ', array_filter([
                        $business->registered_address,
                        $business->postcode,
                        $business->city,
                        $business->state,
                    ]));
                    ?>
                    <article class="application-card" id="business-card-<?= $business->id ?>">
                        <div class="application-heading">
                            <div class="application-identity">
                                <div class="business-profile-avatar">
                                    <?php if ($business->profile_image) { ?>
                                        <img src="<?= e($business->profile_image_url) ?>" alt="<?= e($business->business_name) ?>">
                                    <?php } else { ?>
                                        <span><?= e($bizInitials) ?></span>
                                    <?php } ?>
                                </div>
                                <div>
                                    <h3><?= e($business->business_name) ?></h3>
                                    <p>
                                        @<?= e($business->name) ?> &middot; <?= e($business->email) ?> &middot; <?= e($business->business_phone) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="application-heading-actions">
                                <button type="button" class="btn-view-biz-profile" onclick='openBusinessModal(<?= json_encode([
                                    'id' => $business->id,
                                    'business_name' => $business->business_name,
                                    'name' => $business->name,
                                    'email' => $business->email,
                                    'phone' => $business->business_phone,
                                    'registration_no' => $business->business_registration_number,
                                    'industry' => $business->industry,
                                    'address' => $fullAddress,
                                    'city' => $business->city,
                                    'state' => $business->state,
                                    'status' => ucfirst($business->account_status),
                                    'image' => $business->profile_image_url,
                                    'inventory_count' => $business->inventory_items_count ?? 0,
                                    'listings_count' => $business->marketplace_listings_count ?? 0,
                                    'review_note' => $business->review_note,
                                    'submitted_at' => $business->created_at?->timezone('Asia/Kuala_Lumpur')->format('j M Y, g:i A').' MYT',
                                    'approve_url' => $business->account_status !== 'approved' ? route('admin.business.approve', $business) : null,
                                    'request_changes_url' => route('admin.business.request-changes', $business),
                                    'reject_url' => route('admin.business.reject', $business),
                                    'cert_url' => route('admin.business.document', [$business, 'certificate']),
                                    'profile_url' => route('admin.business.document', [$business, 'profile']),
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    View Profile
                                </button>
                                <span class="application-status status-<?= e($business->account_status) ?>">
                                    <?= e(ucfirst($business->account_status)) ?>
                                </span>
                            </div>
                        </div>

                        <p class="application-card-summary"><?= e($business->industry) ?> &middot; <?= e($business->city) ?>, <?= e($business->state) ?></p>
                    </article>
                <?php } ?>
            </div>
        </section>
    </div>
</main>
<dialog class="admin-review-dialog" id="admin-review-dialog" aria-labelledby="admin-review-title" aria-describedby="admin-review-business">
    <h2 id="admin-review-title"></h2>
    <p id="admin-review-business"></p>
    <form id="admin-review-form" method="POST">
        <?= csrf_field() ?>
        <label for="admin-review-note">Reason or remarks</label>
        <textarea id="admin-review-note" name="review_note" rows="4" maxlength="1000" required autofocus></textarea>
        <div class="application-decision-buttons">
            <button class="admin-outline" type="button" id="admin-review-cancel">Cancel</button>
            <button type="submit" name="action_type" id="admin-review-submit"></button>
        </div>
    </form>
</dialog>

<!-- Full Business Profile Modal for Admin -->
<dialog class="admin-modal-dialog" id="admin-biz-modal" aria-labelledby="modal-admin-title">
    <div class="admin-modal-header">
        <h3 id="modal-admin-title">Company Profile Details</h3>
        <button type="button" class="admin-modal-close" onclick="closeBusinessModal()" aria-label="Close">&times;</button>
    </div>
    <div class="admin-modal-body">
        <div style="display:flex;align-items:center;gap:16px;padding-bottom:14px;border-bottom:1px solid var(--line);">
            <div id="modal-biz-avatar" class="business-profile-avatar" style="width:64px;height:64px;">
                <span id="modal-biz-initials" style="font-size:22px;">EC</span>
            </div>
            <div>
                <h2 id="modal-biz-name" style="margin:0 0 3px;font-size:18px;color:var(--admin-profile-heading,#123321);">Company Name</h2>
                <span id="modal-biz-status" class="application-status status-approved">Approved</span>
                <span id="modal-biz-username" style="margin-left:8px;font-size:12px;color:var(--muted);">@username</span>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;background:var(--admin-profile-surface,#fbfdfa);border:1px solid var(--admin-profile-border,#e1e9df);border-radius:8px;padding:14px 16px;">
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">SSM Number</small>
                <span id="modal-biz-ssm" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Industry</small>
                <span id="modal-biz-industry" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Phone</small>
                <span id="modal-biz-phone" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Email</small>
                <span id="modal-biz-email" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div style="grid-column:1 / -1;">
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Registered Address</small>
                <span id="modal-biz-address" style="font-size:12px;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Inventory Stock</small>
                <span id="modal-biz-inv" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">0 items</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Marketplace Listings</small>
                <span id="modal-biz-listings" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">0 listings</span>
            </div>
        </div>

        <div>
            <strong>Submitted Date</strong>
            <div id="modal-biz-submitted"></div>
        </div>
        <div class="review-note" id="modal-biz-review-note" hidden>
            <strong>Review note</strong>
            <p></p>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <strong style="font-size:12px;color:var(--admin-profile-heading,#123321);">Submitted SSM Documentation</strong>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a id="modal-cert-link" href="#" target="_blank" rel="noopener" class="admin-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;font-size:11px;padding:6px 12px;">
                    <span>SSM registration certificate</span>
                </a>
                <a id="modal-profile-link" href="#" target="_blank" rel="noopener" class="admin-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;font-size:11px;padding:6px 12px;">
                    <span>SSM company profile</span>
                </a>
            </div>
        </div>
    </div>
    <div class="admin-modal-footer">
        <form id="profile-approve-form" method="POST" hidden>
            <?= csrf_field() ?>
            <button type="submit" class="admin-primary">Approve business</button>
        </form>
        <div class="application-decision-buttons" id="profile-review-actions">
            <button type="button" class="admin-warning" data-review-url="" data-review-action="request_changes">Request changes</button>
            <button type="button" class="admin-danger" data-review-url="" data-review-action="reject">Reject</button>
        </div>
        <button type="button" class="admin-outline" onclick="closeBusinessModal()">Close</button>
    </div>
</dialog>

<script>
const reviewDialog = document.getElementById('admin-review-dialog');
const reviewForm = document.getElementById('admin-review-form');
const reviewSubmit = document.getElementById('admin-review-submit');

document.querySelectorAll('[data-review-url]').forEach((button) => {
    button.addEventListener('click', () => {
        reviewForm.reset();
        reviewForm.action = button.dataset.reviewUrl;
        document.getElementById('admin-review-title').textContent = button.textContent.trim();
        document.getElementById('admin-review-business').textContent = button.parentElement.dataset.businessName;
        reviewSubmit.value = button.dataset.reviewAction;
        reviewSubmit.className = button.className;
        reviewSubmit.textContent = button.textContent.trim();
        reviewDialog.showModal();
    });
});

document.getElementById('admin-review-cancel').addEventListener('click', () => reviewDialog.close());

function openBusinessModal(biz) {
    document.getElementById('modal-biz-name').textContent = biz.business_name || 'Business';
    document.getElementById('modal-biz-username').textContent = '@' + (biz.name || '');
    document.getElementById('modal-biz-ssm').textContent = biz.registration_no || '-';
    document.getElementById('modal-biz-industry').textContent = biz.industry || '-';
    document.getElementById('modal-biz-phone').textContent = biz.phone || '-';
    document.getElementById('modal-biz-email').textContent = biz.email || '-';
    document.getElementById('modal-biz-address').textContent = biz.address || '-';
    document.getElementById('modal-biz-inv').textContent = (biz.inventory_count || 0) + ' items';
    document.getElementById('modal-biz-listings').textContent = (biz.listings_count || 0) + ' active listings';

    var statusEl = document.getElementById('modal-biz-status');
    statusEl.textContent = biz.status || 'Pending';
    statusEl.className = 'application-status status-' + (biz.status || 'pending').toLowerCase();

    var avatarBox = document.getElementById('modal-biz-avatar');
    if (biz.image) {
        const image = document.createElement('img');
        image.src = biz.image;
        image.alt = '';
        avatarBox.replaceChildren(image);
    } else {
        var initials = (biz.business_name || biz.name || 'EC').substring(0, 2).toUpperCase();
        const initialsLabel = document.createElement('span');
        initialsLabel.textContent = initials;
        avatarBox.replaceChildren(initialsLabel);
    }

    document.getElementById('modal-cert-link').href = biz.cert_url || '#';
    document.getElementById('modal-profile-link').href = biz.profile_url || '#';

    const modal = document.getElementById('admin-biz-modal');
    document.getElementById('modal-biz-submitted').textContent = biz.submitted_at;
    const note = document.getElementById('modal-biz-review-note');
    note.hidden = !biz.review_note;
    note.querySelector('p').textContent = biz.review_note || '';

    const approve = document.getElementById('profile-approve-form');
    approve.hidden = !biz.approve_url;
    approve.action = biz.approve_url || '';
    const actions = document.getElementById('profile-review-actions');
    actions.dataset.businessName = biz.business_name || biz.name;
    actions.querySelector('[data-review-action="request_changes"]').dataset.reviewUrl = biz.request_changes_url;
    actions.querySelector('[data-review-action="reject"]').dataset.reviewUrl = biz.reject_url;
    modal.showModal();
}

function closeBusinessModal() {
    const modal = document.getElementById('admin-biz-modal');
    modal.close();
}

const applicationViewButtons = document.querySelectorAll('[data-application-view]');
const applicationTable = document.getElementById('application-table');
const applicationCatalog = document.getElementById('application-catalog');

function showApplicationView(view) {
    applicationTable.hidden = view !== 'table';
    applicationCatalog.hidden = view !== 'catalog';
    applicationViewButtons.forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.applicationView === view));
    });
}

applicationViewButtons.forEach((button) => {
    button.addEventListener('click', () => {
        if (button.dataset.applicationView === 'table' && location.hash.startsWith('#business-card-')) {
            history.replaceState(null, '', '#admin-applications');
        }
        showApplicationView(button.dataset.applicationView);
    });
});

window.addEventListener('hashchange', () => {
    if (location.hash.startsWith('#business-card-')) {
        showApplicationView('catalog');
        document.getElementById(location.hash.slice(1))?.scrollIntoView();
    }
});
if (new URLSearchParams(location.search).get('profile') === '1' && location.hash.startsWith('#business-card-')) {
    document.getElementById(location.hash.slice(1))?.querySelector('.btn-view-biz-profile')?.click();
}
</script>
</body>
</html>
