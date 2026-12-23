<?php
/** @var \App\Models\User $business */
/** @var string $currentTab */
/** @var \Illuminate\Support\Collection<int, \App\Models\MaterialExchange> $eligibleOrders */
/** @var \Illuminate\Support\Collection<int, \App\Models\MarketplaceReview> $submittedReviews */
/** @var \Illuminate\Support\Collection<int, \App\Models\MarketplaceReview> $receivedReviews */
/** @var float $averageSellerRating */
$errors = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag());
$isSellerView = $currentTab === 'received';
$activeNav = $isSellerView ? 'seller-reviews' : 'reviews';
$pageTitle = $isSellerView ? 'Received Reviews' : 'Given Reviews';
?>
<!DOCTYPE html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &middot; EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/business/dashboard.css?v=<?= filemtime(public_path('css/business/dashboard.css')) ?>">
    <style>
        .rev-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap: 16px; margin-bottom: 22px; }
        .rev-kpi-card { background: #ffffff; border: 1px solid #dbe5d8; border-radius: 18px; padding: 20px; box-shadow: 0 8px 24px rgba(31, 69, 39, .05); }
        .rev-kpi-label { display: block; font-size: 11px; font-weight: 700; color: #756b60; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 5px; }
        .rev-kpi-val { font-size: 25px; font-weight: 800; color: #18583c; font-family: var(--font-display); }
        .rev-rating-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 16px 32px; }
        .rev-rating-bars { list-style: none; margin: 0; padding: 0; display: grid; gap: 6px; }
        .rev-rating-bars li { display: grid; grid-template-columns: 3rem 1fr 3rem; gap: 8px; align-items: center; font-size: 12px; }
        .rev-rating-bars li > strong { text-align: right; }
        .rev-rating-track { height: 9px; overflow: hidden; border-radius: 999px; background: #e8f0e7; }
        .rev-rating-fill { display: block; height: 100%; border-radius: inherit; background: #18583c; }
        .rev-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 20px; padding: 6px; width: fit-content; max-width: 100%; background: #e8f0e7; border: 1px solid #dbe5d8; border-radius: 999px; }
        .rev-tab { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 0 16px; border: 1px solid #a9c3a9; border-radius: 999px; background: #ffffff; color: #18583c; font-size: 12.5px; font-weight: 700; text-decoration: none; transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease, border-color .18s ease; }
        .rev-tab.active { background: #18583c; border-color: #18583c; color: #ffffff; }
        .rev-card { background: #ffffff; border: 1px solid #dbe5d8; border-radius: 16px; padding: 20px; margin-bottom: 14px; box-shadow: 0 8px 24px rgba(31, 69, 39, .05); }
        .rev-input { width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid #cbdcc9; border-radius: 12px; font-size: 13px; box-sizing: border-box; background: #ffffff; color: #382b23; transition: border-color .18s ease, box-shadow .18s ease; }
        .rev-input:focus { border-color: #c5a66b; box-shadow: 0 0 0 3px rgba(197, 166, 107, .18); outline: 0; }
        .rev-btn { min-height: 42px; padding: 0 18px; background: #18583c; border: 1px solid #18583c; color: #ffffff; font-size: 12.5px; font-weight: 700; border-radius: 999px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease; }
        .rev-stars { color: #b58a43; font-weight: 800; letter-spacing: 1px; font-size: 15px; }
        .rev-review-form-grid { display: grid; grid-template-columns: minmax(210px, .6fr) minmax(0, 1.4fr); gap: 14px; align-items: start; }
        .reviews-workspace {
            padding-inline: max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
        }
        .reviews-workspace .page-header {
            align-items: center;
            flex-wrap: wrap;
            gap: 12px 20px;
            margin-bottom: 22px;
            padding: 0 0 18px;
            border: 0;
            border-bottom: 1px solid #dbe5d8;
        }
        .reviews-workspace .page-header h1 {
            color: #18583c;
            font-size: clamp(26px, 3vw, 40px);
            letter-spacing: -.04em;
        }
        .reviews-workspace .page-header p {
            max-width: 860px;
            color: #756b60;
            line-height: 1.55;
        }
        .reviews-workspace :is(.rev-kpi-card, .rev-card) {
            border-color: #dbe5d8;
        }
        .reviews-workspace :is(.rev-tab, .rev-btn) {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px !important;
        }
        .reviews-workspace .rev-tab:not(.active) {
            border-color: #a9c3a9;
            color: #18583c;
        }
        .reviews-workspace .rev-tab:not(.active):hover {
            background: #f4ead6;
            border-color: #c5a66b;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(31, 69, 39, .08);
        }
        .reviews-workspace :is(.rev-tab.active, .rev-btn):hover {
            background: #12452f;
            border-color: #12452f;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(24, 88, 60, .18);
        }
        .reviews-workspace :is(a, button, select, textarea):focus-visible {
            outline: 2px solid #c5a66b;
            outline-offset: 2px;
        }
        .reviews-workspace .page-header > .rev-tab {
            min-height: 42px;
            padding-inline: 17px;
        }
        .reviews-workspace .review-flash,
        .reviews-workspace .review-error {
            border-radius: 14px !important;
        }
        .reviews-workspace .review-delivery-tag {
            display: inline-flex;
            align-items: center;
            padding: 5px 10px !important;
            border: 1px solid #a9c3a9 !important;
            border-radius: 999px !important;
            background: #e8f0e7 !important;
            color: #18583c !important;
            font-weight: 700;
        }
        .reviews-workspace .rev-empty-card {
            padding: 42px 24px;
            text-align: center;
            background: #ffffff;
        }
        .reviews-workspace .rev-review-form-grid label {
            display: block;
            margin-bottom: 6px;
            color: #382b23 !important;
            font-size: 12px;
            font-weight: 700;
        }
        @media (max-width: 640px) {
            .reviews-workspace .page-header {
                margin-bottom: 18px;
            }
            .reviews-workspace .page-header > .rev-tab {
                width: 100%;
            }
            .rev-tabs {
                width: 100%;
                border-radius: 16px;
            }
            .rev-tabs .rev-tab {
                flex: 1 1 auto;
            }
            .rev-rating-summary,
            .rev-review-form-grid {
                grid-template-columns: minmax(0, 1fr);
            }
            .rev-card {
                padding: 16px;
            }
        }
        .rev-buyer-heading {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .reviews-workspace .rev-buyer-avatar {
            display: grid;
            place-items: center;
            flex: 0 0 42px;
            height: 42px;
            overflow: hidden;
            border-radius: 50% !important;
            border: 1px solid var(--card-border);
            background: #e4eee3;
            color: #14532d;
            font-weight: 700;
        }
        .rev-buyer-avatar img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius:50% !important;
            clip-path:circle(50%);
        }
        body.business-dashboard-page .reviews-workspace {
            background:#eaf1f5;
            width:100%;
            max-width:none;
            min-height:calc(100vh - var(--workspace-topbar-height));
            min-height:calc(100dvh - var(--workspace-topbar-height));
            padding-inline:max(clamp(20px, 4vw, 48px), calc((100% - 1180px) / 2));
            padding-block:clamp(24px, 3vw, 38px) 52px;
        }
        .reviews-workspace .rev-kpi-card {
            border:1px solid #cbded1 !important;
            border-radius:24px;
            padding:clamp(20px, 3vw, 30px);
            background:radial-gradient(circle, rgb(255 255 255 / 16%) 1px, transparent 1.8px) 0 0 / 22px 22px, linear-gradient(135deg, #0b4833, #286b50);
            box-shadow:0 14px 30px rgb(0 0 0 / 18%);
            color:#fff;
        }
        .reviews-workspace .rev-kpi-card :is(.rev-kpi-label,.rev-kpi-val,span[style]) { color:#fff !important; }
        .reviews-workspace .rev-kpi-val { font-size:clamp(25px, 3vw, 34px); }
        .reviews-workspace .rev-rating-summary { align-items:center; }
        .reviews-workspace .rev-rating-track { background:rgb(255 255 255 / 20%); border-radius:999px; }
        .reviews-workspace .rev-rating-fill { background:#b7e28a; border-radius:999px; }
        .reviews-workspace .rev-card {
            border:1px solid #d4e3d8;
            border-radius:22px;
            background:#fff;
            padding:clamp(18px, 2.5vw, 26px);
            box-shadow:0 12px 30px rgb(30 76 57 / 9%);
        }
        .reviews-workspace .rev-stars {
            color:#e9a900;
            font-size:22px;
            line-height:1.25;
            letter-spacing:2px;
        }
        .reviews-workspace .page-header > .rev-tab {
            background:#18583c;
            border-color:#18583c;
            color:#fff;
        }
        .reviews-workspace .page-header > .rev-tab:hover { background:#12452f; color:#fff; }
        html[data-theme="dark"] body.business-dashboard-page .reviews-workspace { background:#252d32; }
        html[data-theme="dark"] .reviews-workspace .rev-card { background:#303b40; border-color:#53615d; color:#dce9e0; }
        html[data-theme="dark"] .reviews-workspace .rev-card :is(p,strong,div,span) { color:#dce9e0 !important; }
        html[data-theme="dark"] .reviews-workspace .rev-card .rev-stars { color:#f1bb42 !important; }
        body.business-dashboard-page .reviews-workspace :is(.rev-kpi-card,.rev-card) {
            border-radius:24px !important;
            overflow:hidden;
        }
        .reviews-workspace :is(.rev-rating-track,.rev-rating-fill) { border-radius:999px !important; }
        .reviews-workspace .rev-rating-bars li[data-stars="5"] { --rating-color:#f6ca48; }
        .reviews-workspace .rev-rating-bars li[data-stars="4"] { --rating-color:#eeb632; }
        .reviews-workspace .rev-rating-bars li[data-stars="3"] { --rating-color:#e4a526; }
        .reviews-workspace .rev-rating-bars li[data-stars="2"] { --rating-color:#d8921c; }
        .reviews-workspace .rev-rating-bars li[data-stars="1"] { --rating-color:#c77c14; }
        .reviews-workspace .rev-rating-bars li[data-stars="0"] { --rating-color:#a8b7aa; }
        .reviews-workspace .rev-rating-fill { background:var(--rating-color); }
    </style>
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="business-dashboard-page">
    <?php include resource_path('views/business/partials/topbar.php'); ?>

    <div class="dashboard-layout">
        <?php include resource_path('views/business/partials/sidebar.php'); ?>

        <main class="dashboard-main-content reviews-workspace">
            <header class="page-header">
                <div class="section-header-title">
                    <h1><?= e($pageTitle) ?></h1>
                    <p><?= $isSellerView ? 'See ratings and comments buyers left for your business.' : 'Review materials you received and see the reviews you submitted.' ?></p>
                </div>
                <a href="<?= e(route('business.orders.index', ['tab' => $isSellerView ? 'sales' : 'purchases'])) ?>" class="rev-tab"><?= $isSellerView ? 'View My Sales' : 'View My Purchases' ?></a>
            </header>

            <?php if (session('status')): ?>
                <div class="review-flash" style="background:#eef6ed;border:1px solid #b9dec0;border-left:3px solid #176b40;color:#143825;padding:12px 16px;font-size:13px;margin-bottom:16px;font-weight:600;">
                    <?= e(session('status')) ?>
                </div>
            <?php endif; ?>

            <?php if ($errors->any()): ?>
                <div class="review-error" style="background:#fff5f4;border:1px solid #fed7d2;border-left:3px solid #b91c1c;color:#b91c1c;padding:12px 16px;font-size:13px;margin-bottom:16px;font-weight:600;">
                    <?= e($errors->first()) ?>
                </div>
            <?php endif; ?>

            <div class="rev-kpi-grid">
                <?php if (! $isSellerView): ?>
                <div class="rev-kpi-card" style="border-left:3px solid #d97706;">
                    <span class="rev-kpi-label">Eligible Orders to Review</span>
                    <span class="rev-kpi-val"><?= $eligibleOrders->count() ?></span>
                </div>
                <div class="rev-kpi-card" style="border-left:3px solid #143825;">
                    <span class="rev-kpi-label">Reviews Submitted</span>
                    <span class="rev-kpi-val"><?= $submittedReviews->count() ?></span>
                </div>
                <?php else: ?>
                <?php
                $ratingCounts = array_count_values($receivedReviews->pluck('rating')->map(static fn ($rating): int => (int) $rating)->all());
                $reviewCount = $receivedReviews->count();
                ?>
                <div class="rev-kpi-card rev-rating-summary" style="border-left:3px solid #15803d;">
                    <div>
                        <span class="rev-kpi-label">Seller Rating Received</span>
                        <span class="rev-kpi-val"><?= $reviewCount > 0 ? number_format($averageSellerRating, 1).' / 5.0' : 'No ratings yet' ?></span>
                        <span style="display:block;font-size:11.5px;color:#64748b;margin-top:2px;"><?= $reviewCount ?> verified buyer <?= $reviewCount === 1 ? 'review' : 'reviews' ?></span>
                    </div>
                    <div>
                        <span class="rev-kpi-label" id="seller-rating-breakdown">Reviews by star rating</span>
                        <ul class="rev-rating-bars" aria-labelledby="seller-rating-breakdown">
                            <?php for ($stars = 5; $stars >= 0; $stars--): ?>
                                <?php $count = $ratingCounts[$stars] ?? 0; ?>
                                <li data-stars="<?= $stars ?>">
                                    <span><?= $stars ?> <?= $stars === 1 ? 'star' : 'stars' ?></span>
                                    <span class="rev-rating-track" aria-hidden="true">
                                        <span class="rev-rating-fill" style="width:<?= $reviewCount > 0 ? 100 * $count / $reviewCount : 0 ?>%;"></span>
                                    </span>
                                    <strong><?= $count ?></strong>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php if (! $isSellerView): ?>
            <div class="rev-tabs">
                <a href="<?= route('business.reviews.index', ['tab' => 'eligible']) ?>" class="rev-tab <?= $currentTab === 'eligible' ? 'active' : '' ?>">
                    Orders Ready to Review (<?= $eligibleOrders->count() ?>)
                </a>
                <a href="<?= route('business.reviews.index', ['tab' => 'submitted']) ?>" class="rev-tab <?= $currentTab === 'submitted' ? 'active' : '' ?>">
                    Submitted Reviews (<?= $submittedReviews->count() ?>)
                </a>
            </div>

            <?php endif; ?>

            <?php if ($currentTab === 'eligible'): ?>
                <?php if ($eligibleOrders->isNotEmpty()): ?>
                    <?php foreach ($eligibleOrders as $order):
                        $itemTitle = $order->item_name ?: ($order->item?->name ?: 'Material #'.$order->item_id);
                        $sellerName = $order->seller_business_name ?: ($order->provider?->business_name ?: 'Seller Business');
                        $qtyFormatted = rtrim(rtrim(number_format((float) $order->quantity, 2, '.', ''), '0'), '.').' '.$order->unit;
                    ?>
                        <div class="rev-card">
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #dbe5d8;">
                                <div>
                                    <strong style="font-size:15px;color:#143825;display:block;"><?= e($itemTitle) ?></strong>
                                    <span style="font-size:12.5px;color:#475569;">
                                        Seller: <strong><?= e($sellerName) ?></strong> &middot; Quantity: <?= e($qtyFormatted) ?> &middot; Purchase Date: <?= e(\App\Services\MalaysiaTimeFormatter::date($order->created_at)) ?>
                                    </span>
                                </div>
                                <span class="review-delivery-tag" style="padding:3px 9px;background:#dcfce7;border:1px solid #86efac;color:#15803d;font-size:11px;font-weight:700;">
                                    <?= e($order->deliveryStatusLabel()) ?>
                                </span>
                            </div>

                            <form method="POST" action="<?= route('business.orders.review', $order) ?>">
                                <?= csrf_field() ?>
                                <div class="rev-review-form-grid">
                                    <div>
                                        <label for="rating_<?= $order->id ?>" style="display:block;font-size:12px;font-weight:700;color:#143825;margin-bottom:5px;">Rating (1 to 5 Stars)</label>
                                        <select id="rating_<?= $order->id ?>" name="rating" class="rev-input" required>
                                            <option value="5">5 Stars — Excellent</option>
                                            <option value="4">4 Stars — Good</option>
                                            <option value="3">3 Stars — Satisfactory</option>
                                            <option value="2">2 Stars — Fair</option>
                                            <option value="1">1 Star — Poor</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="comment_<?= $order->id ?>" style="display:block;font-size:12px;font-weight:700;color:#143825;margin-bottom:5px;">Review Comment</label>
                                        <textarea id="comment_<?= $order->id ?>" name="comment" rows="2" class="rev-input" required placeholder="Describe the material quality, packaging, and seller reliability..."></textarea>
                                    </div>
                                </div>
                                <div style="margin-top:12px;text-align:right;">
                                    <button type="submit" class="rev-btn">Submit Verified Review</button>
                                </div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="rev-card rev-empty-card">
                        <h4 style="margin:0 0 6px;color:#143825;">No Delivered Orders Pending Review</h4>
                        <p style="margin:0;font-size:13px;color:#64748b;">
                            Verified buyers can rate and review an order once its delivery status reaches Delivered, Collected, Completed, or Returned.
                        </p>
                    </div>
                <?php endif; ?>

            <?php elseif ($currentTab === 'submitted'): ?>
                <?php if ($submittedReviews->isNotEmpty()): ?>
                    <?php foreach ($submittedReviews as $rev):
                        $itemTitle = $rev->exchange?->item_name ?: ($rev->listing?->name ?: 'Material');
                        $sellerName = $rev->exchange?->seller_business_name ?: ($rev->seller?->business_name ?: 'Seller Business');
                        $sellerImage = $rev->seller?->profile_image_url;
                        $buyerName = $business->business_name ?: $business->name;
                        $purchaseDate = $rev->exchange?->created_at ? \App\Services\MalaysiaTimeFormatter::date($rev->exchange->created_at) : 'N/A';
                        $stars = str_repeat('★', (int) $rev->rating).str_repeat('☆', max(0, 5 - (int) $rev->rating));
                    ?>
                        <div class="rev-card">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                                <div class="rev-buyer-heading">
                                    <span class="rev-buyer-avatar" aria-hidden="true">
                                        <?php if ($sellerImage): ?>
                                            <img src="<?= e($sellerImage) ?>" alt="" loading="lazy">
                                        <?php else: ?>
                                            <?= e(mb_strtoupper(mb_substr($sellerName, 0, 1))) ?>
                                        <?php endif; ?>
                                    </span>
                                    <div>
                                        <strong style="font-size:15px;color:#143825;"><?= e($itemTitle) ?></strong>
                                        <div style="font-size:12px;color:#475569;margin-top:2px;">
                                            Seller: <strong><?= e($sellerName) ?></strong> &middot; Buyer: <?= e($buyerName) ?> &middot; Purchase Date: <?= e($purchaseDate) ?>
                                        </div>
                                    </div>
                                </div>
                                <div style="text-align:right;">
                                    <span class="rev-stars"><?= $stars ?></span>
                                    <span style="display:block;font-size:11.5px;color:#64748b;"><?= (int) $rev->rating ?>/5 &middot; Reviewed <?= e(\App\Services\MalaysiaTimeFormatter::date($rev->created_at)) ?></span>
                                </div>
                            </div>
                            <p style="margin:0;font-size:13px;color:#0f172a;line-height:1.55;"><?= e($rev->comment) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="rev-card rev-empty-card">
                        <h4 style="margin:0 0 6px;color:#143825;">No Reviews Submitted Yet</h4>
                        <p style="margin:0;font-size:13px;color:#64748b;">Reviews you submit for delivered orders will appear here.</p>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <?php if ($receivedReviews->isNotEmpty()): ?>
                    <?php foreach ($receivedReviews as $rev):
                        $itemTitle = $rev->exchange?->item_name ?: ($rev->listing?->name ?: 'Material');
                        $buyerName = $rev->exchange?->buyer_business_name ?: ($rev->reviewer?->business_name ?: 'Buyer Business');
                        $buyerImage = $rev->reviewer?->profile_image_url;
                        $sellerName = $business->business_name ?: $business->name;
                        $purchaseDate = $rev->exchange?->created_at ? \App\Services\MalaysiaTimeFormatter::date($rev->exchange->created_at) : 'N/A';
                        $stars = str_repeat('★', (int) $rev->rating).str_repeat('☆', max(0, 5 - (int) $rev->rating));
                    ?>
                        <div class="rev-card">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                                <div class="rev-buyer-heading">
                                    <span class="rev-buyer-avatar" aria-hidden="true">
                                        <?php if ($buyerImage): ?>
                                            <img src="<?= e($buyerImage) ?>" alt="" loading="lazy">
                                        <?php else: ?>
                                            <?= e(mb_strtoupper(mb_substr($buyerName, 0, 1))) ?>
                                        <?php endif; ?>
                                    </span>
                                    <div>
                                        <strong style="font-size:15px;color:#143825;"><?= e($itemTitle) ?></strong>
                                        <div style="font-size:12px;color:#475569;margin-top:2px;">
                                            Buyer: <strong><?= e($buyerName) ?></strong> &middot; Seller: <?= e($sellerName) ?> &middot; Purchase Date: <?= e($purchaseDate) ?>
                                        </div>
                                    </div>
                                </div>
                                <div style="text-align:right;">
                                    <span class="rev-stars"><?= $stars ?></span>
                                    <span style="display:block;font-size:11.5px;color:#64748b;"><?= (int) $rev->rating ?>/5 &middot; Reviewed <?= e(\App\Services\MalaysiaTimeFormatter::date($rev->created_at)) ?></span>
                                </div>
                            </div>
                            <p style="margin:0;font-size:13px;color:#0f172a;line-height:1.55;"><?= e($rev->comment) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="rev-card rev-empty-card">
                        <h4 style="margin:0 0 6px;color:#143825;">No Reviews Received Yet</h4>
                        <p style="margin:0;font-size:13px;color:#64748b;">Once buyers confirm delivery and rate your completed orders, their verified reviews will appear here and on your Marketplace listings.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
