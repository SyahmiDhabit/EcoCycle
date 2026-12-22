<?php

use App\Models\MarketplaceListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/** @var User|null $business */
/** @var User $company */
/** @var Collection<int, MarketplaceListing> $listings */
$business = $business ?? Auth::guard()->user();
$companyName = $company->business_name ?: $company->name;
$companyLocation = trim(($company->city ?: '').($company->city && $company->state ? ', ' : '').($company->state ?: 'Malaysia'));
$avatarInitials = strtoupper(substr($companyName, 0, 2));
$activeNav = 'overview';
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($companyName) ?> &mdash; Business Profile &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <link rel="stylesheet" href="/css/business/company-profile.css?v=<?= filemtime(public_path('css/business/company-profile.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page company-directory-profile-page">

    <!-- Reusable Professional Top Navigation Bar -->
    <?php include resource_path('views/business/partials/topbar.php'); ?>

    <div class="dashboard-layout">
        <!-- Reusable Left Navigation Sidebar -->
        <?php include resource_path('views/business/partials/sidebar.php'); ?>

        <main class="dashboard-main">
            <!-- Page Title Header -->
            <div class="page-header company-page-header">
                <div>
                    <span class="company-eyebrow">BUSINESS DIRECTORY</span>
                    <h1>Company profile</h1>
                    <p>View verified Malaysian SME details, credentials, and available marketplace materials.</p>
                </div>
                <div>
                    <a href="/business" class="btn-back-directory company-back">
                        <span>Back</span>
                    </a>
                </div>
            </div>

            <!-- Company Profile Hero Card -->
            <section class="company-profile-hero">
                <div class="company-profile-main">
                    <div class="company-profile-avatar" style="overflow:hidden;padding:0;">
                        <?php if ($company->profile_image) { ?>
                            <img src="<?= e($company->profile_image_url) ?>" alt="<?= e($companyName) ?>" style="width:100%;height:100%;object-fit:cover;display:block;">
                        <?php } else { ?>
                            <?= e($avatarInitials) ?>
                        <?php } ?>
                    </div>
                    <div class="company-profile-info">
                        <h2><?= e($companyName) ?></h2>
                        <div class="company-meta-row">
                            <span class="verified-pill">
                                <span>Verified EcoCycle SME</span>
                            </span>
                            <span>@<?= e($company->name) ?></span>
                            <span>&middot;</span>
                            <span><?= e($company->industry ?: 'General SME') ?></span>
                            <span>&middot;</span>
                            <span><?= e($companyLocation) ?></span>
                        </div>
                    </div>
                </div>

                <div>
                    <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=<?= e(rawurlencode($company->email)) ?>&amp;su=EcoCycle%20Circular%20Material%20Inquiry" class="btn-search company-contact" target="_blank" rel="noopener noreferrer">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                        <span>Contact Company</span>
                    </a>
                </div>
                <div class="info-cards-grid" aria-label="Company details">
                    <div class="info-spec-card">
                        <small>SSM Registration Number</small>
                        <span><?= e($company->business_registration_number ?: 'Verified on SSM') ?></span>
                    </div>
                    <div class="info-spec-card">
                        <small>Business Phone</small>
                        <span><?= e($company->business_phone ?: 'Not provided') ?></span>
                    </div>
                    <div class="info-spec-card">
                        <small>Official Email</small>
                        <span><?= e($company->email) ?></span>
                    </div>
                    <div class="info-spec-card">
                        <small>Operating Location</small>
                        <span><?= e($companyLocation) ?></span>
                    </div>
                    <?php if (! empty($company->registered_address)) { ?>
                        <div class="info-spec-card company-address">
                            <small>Registered Facility Address</small>
                            <span><?= e($company->registered_address) ?>, <?= e($company->city) ?>, <?= e($company->state) ?></span>
                        </div>
                    <?php } ?>
                </div>
            </section>

            <!-- ACTIVE SURPLUS LISTINGS -->
            <section aria-labelledby="listings-heading">
                <div class="listings-section-header">
                    <div>
                        <h2 id="listings-heading">Active Material Listings</h2>
                    </div>
                </div>

                <?php if ($listings->isEmpty()) { ?>
                    <div class="company-empty-listings">
                        <span class="signin-brand-mark company-empty-mark"><img src="/images/figma/ecocycle-leaf.svg" alt=""></span>
                        <h3>No active listings at this time</h3>
                        <p>
                            <?= e($companyName) ?> has not published surplus materials to the marketplace yet. You can still reach out via email to discuss material needs.
                        </p>
                        <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=<?= e(rawurlencode($company->email)) ?>&amp;su=EcoCycle%20Circular%20Material%20Inquiry" class="btn-reset company-contact-secondary" target="_blank" rel="noopener noreferrer">
                            Contact Company Directly &rarr;
                        </a>
                    </div>
                <?php } else { ?>
                    <div class="listings-grid">
                        <?php foreach ($listings as $item) { ?>
                            <article class="business-card">
                                <div class="card-image-wrap">
                                    <?php if (! empty($item->image_path)) { ?>
                                        <img src="<?= e($item->image_path) ?>" alt="<?= e($item->title) ?>" loading="lazy">
                                    <?php } else { ?>
                                        <div style="width:100%;height:100%;display:grid;place-items:center;background:#f0f6ee;">
                                            <span class="signin-brand-mark"><img src="/images/figma/ecocycle-leaf.svg" alt=""></span>
                                        </div>
                                    <?php } ?>
                                </div>
                                <div class="card-body">
                                    <h3 class="card-title"><?= e($item->title) ?></h3>
                                    <p class="card-description"><?= e($item->description) ?></p>

                                    <div class="listing-availability">
                                        <strong>Available:</strong> <?= (float) $item->quantity ?> <?= e($item->unit) ?> &middot; <?= e($item->condition ?: 'Good surplus') ?>
                                    </div>

                                    <?php if ($item->is_free) { ?>
                                        <div class="listing-price">Free Surplus</div>
                                    <?php } else { ?>
                                        <div class="listing-price">
                                            RM <?= number_format((float) $item->price, 2) ?> <span style="font-size:11px;font-weight:400;color:#6f7b72;">/ <?= e($item->unit) ?></span>
                                        </div>
                                    <?php } ?>

                                    <div class="card-footer" style="padding-top:10px;">
                                        <a href="/business/marketplace?q=<?= urlencode($item->title) ?>" class="btn-view-profile company-marketplace-button">
                                            Order on Marketplace
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php } ?>
                    </div>
                <?php } ?>
            </section>
        </main>
    </div>

</body>
</html>
