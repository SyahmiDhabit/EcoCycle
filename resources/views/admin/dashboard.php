<?php

use App\Models\AdminNotification;
use App\Models\User;
use App\Services\MalaysiaTimeFormatter;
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
    <link rel="stylesheet" href="/css/admin/workspace-theme.css?v=<?= filemtime(public_path('css/admin/workspace-theme.css')) ?>">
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
            <?php
            $months = $marketplaceSummary['months'];
            $peakAmount = max(1, max(array_column($months, 'amount')));
            $points = [];
            foreach (array_values($months) as $index => $monthData) {
                $points[] = (25 + 50 * $index).','.(110 - 100 * $monthData['amount'] / $peakAmount);
            }
            $topBusinesses = $businesses->where('marketplace_listings_count', '>', 0)
                ->sortByDesc('marketplace_listings_count')->take(4);
            ?>
            <p class="admin-muted">All-time totals · Payment trends from <?= e(array_key_first($months)) ?> to <?= e(array_key_last($months)) ?></p>
            <div class="admin-marketplace-charts">
                <?php foreach ([
                    'amount' => ['Total paid by buyers', 'Monthly payments (RM)'],
                    'orders' => ['Paid purchase orders', 'Monthly order count'],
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
                        <?php if ($metric === 'amount') { ?>
                            <svg class="payment-trend" viewBox="0 0 300 120" preserveAspectRatio="none" aria-hidden="true">
                                <defs>
                                    <linearGradient id="payment-fill" x2="0" y2="1">
                                        <stop stop-color="currentColor" stop-opacity=".26"/>
                                        <stop offset="1" stop-color="currentColor" stop-opacity=".02"/>
                                    </linearGradient>
                                </defs>
                                <polygon points="25,110 <?= implode(' ', $points) ?> 275,110" fill="url(#payment-fill)"/>
                                <polyline points="<?= implode(' ', $points) ?>" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                                <?php foreach ($points as $point) {
                                    [$x, $y] = explode(',', $point); ?>
                                    <circle cx="<?= $x ?>" cy="<?= $y ?>" r="4" fill="currentColor"/>
                                <?php } ?>
                            </svg>
                        <?php } ?>
                        <ul class="admin-marketplace-bars">
                            <?php foreach ($marketplaceSummary['months'] as $month => $values) { ?>
                                <li>
                                    <?php if ($metric === 'orders') { ?>
                                    <div class="admin-marketplace-column">
                                        <span><?= e($formatValue($values[$metric])) ?></span>
                                        <div aria-hidden="true" style="--bar-height: <?= $values[$metric] / $maximum * 100 ?>%"></div>
                                    </div>
                                    <?php } else { ?>
                                        <b><?= number_format($values['amount'] / 100, 2) ?></b>
                                    <?php } ?>
                                    <span title="<?= e($month) ?>"><?= e(substr($month, 0, 3)) ?></span>
                                </li>
                            <?php } ?>
                        </ul>
                    </article>
                <?php } ?>
                <article class="admin-marketplace-chart listing-leaders">
                    <h3>Marketplace listings</h3>
                    <strong><?= number_format($businesses->sum('marketplace_listings_count')) ?></strong>
                    <p class="admin-muted">Top 4 businesses by listing count</p>
                    <?php if ($topBusinesses->isEmpty()) { ?>
                        <p>No listings yet.</p>
                    <?php } ?>
                    <?php foreach ($topBusinesses as $company) { ?>
                        <div class="listing-rank">
                            <span><?= e($company->business_name ?: $company->name) ?></span>
                            <b><?= number_format($company->marketplace_listings_count) ?></b>
                            <div aria-hidden="true"><div style="width: <?= 100 * $company->marketplace_listings_count / $topBusinesses->first()->marketplace_listings_count ?>%"></div></div>
                        </div>
                    <?php } ?>
                </article>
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
                                <span><?= e(MalaysiaTimeFormatter::dateTime($pendingBusiness->created_at)) ?></span>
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
                                <td><?= e(MalaysiaTimeFormatter::date($business->created_at)) ?></td>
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
                                <?php include resource_path('views/admin/business-profile-button.php'); ?>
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
<?php include resource_path('views/admin/business-profile-modal.php'); ?>
<script>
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
