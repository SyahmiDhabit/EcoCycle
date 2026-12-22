<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="EcoCycle helps Malaysian SMEs manage inventory, reduce waste and exchange reusable materials.">
    <title>EcoCycle — Manage smarter. Waste less.</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="/css/main/mainpage.css?v=<?= filemtime(public_path('css/main/mainpage.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <link rel="stylesheet" href="/css/main/lawncare-inspired.css?v=<?= filemtime(public_path('css/main/lawncare-inspired.css')) ?>">
    <link rel="stylesheet" href="/css/main/reference-landing.css?v=<?= filemtime(public_path('css/main/reference-landing.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body>
<header class="site-header" id="top">
    <a class="brand" href="/" aria-label="EcoCycle home"><span class="brand-mark"><img src="/images/figma/ecocycle-leaf.svg" alt=""></span><span>EcoCycle</span></a>
    <nav class="main-nav" id="landing-navigation" aria-label="Main navigation">
        <a class="active" href="#home" aria-current="location">Home</a><a href="#about">About us</a><a href="#how-it-works">How it works</a><a href="#features">Features</a><a href="#marketplace">Marketplace</a><a href="#contact">Contact us</a>
    </nav>
    <div class="header-actions">
        <?php if (\Illuminate\Support\Facades\Auth::guard('admin')->check()): ?>
            <a class="button button-quiet" href="<?= e(route('admin.dashboard')) ?>">Admin Dashboard</a>
        <?php elseif (\Illuminate\Support\Facades\Auth::guard('web')->check()): ?>
            <a class="button button-dark" href="<?= e(route('business.application')) ?>">Application Status</a>
            <form method="POST" action="<?= e(route('logout')) ?>" style="display:inline;margin:0">
                <?= csrf_field() ?>
                <button type="submit" class="button button-quiet" style="cursor:pointer">Sign out</button>
            </form>
        <?php else: ?>
            <a class="button button-quiet" href="/login">Log in</a>
            <a class="button button-dark" href="/register">Register your business</a>
        <?php endif; ?>
    </div>
    <?php include resource_path('views/components/site-preferences.php'); ?>
    <button class="menu-toggle" type="button" aria-label="Open navigation" aria-controls="landing-navigation" aria-expanded="false">☰</button>
</header>

<main>
    <section class="hero wrap" id="home">
        <div class="hero-copy">
            <p class="hero-kicker"><span class="hero-kicker-dot"></span> THE CIRCULAR WORKSPACE FOR MALAYSIAN SMES</p>
            <h1><span>Less waste.</span><span>More possibility.</span><em>One smarter way to work.</em></h1>
            <div class="hero-summary">
                <p class="hero-description">Bring inventory, reusable materials and responsible waste management together in one place. Make every resource count with EcoCycle.</p>
                <div class="hero-actions"><a class="button button-dark button-large" href="/register">Get started</a><a class="button button-outline button-large" href="#marketplace">Explore marketplace</a></div>
            </div>
        </div>
        <?php
            $verifiedReviews = \Illuminate\Support\Facades\Schema::connection(config('database.default'))->hasTable('marketplace_review')
                ? \App\Models\MarketplaceReview::query()->fromItemBuyers()->with('reviewer')
                    ->whereNotNull('comment')->where('comment', '!=', '')
                    ->latest()->get()
                : collect();
        ?>
        <div class="hero-showcase testimonial-showcase" aria-label="Customer feedback">
            <div class="testimonial-heading"><span>VOICES FROM ECOCYCLE</span><h2>What businesses are saying.</h2><p>Verified feedback from businesses using the EcoCycle marketplace.</p></div>
            <?php if ($verifiedReviews->isEmpty()): ?>
                <div class="testimonial-empty"><h3>No customer feedback yet</h3><p>Verified buyer reviews will appear here after completed orders.</p></div>
            <?php else: ?>
                <div class="testimonial-carousel" data-testimonial-carousel role="region" aria-roledescription="carousel" aria-label="Verified buyer reviews" tabindex="0">
                    <svg class="testimonial-hanging-line" viewBox="0 0 1000 145" preserveAspectRatio="none" aria-hidden="true"><path d="M -40 20 Q 500 175 1040 20" /></svg>
                    <?php foreach ($verifiedReviews as $review): ?>
                        <?php $reviewerName = $review->reviewer?->business_name ?: ($review->reviewer?->name ?: 'Verified buyer'); $reviewerImage = $review->reviewer?->profile_image_url; ?>
                        <article class="testimonial-card">
                            <span class="testimonial-clip" aria-hidden="true"></span>
                            <div class="testimonial-stars" role="img" aria-label="<?= (int) $review->rating ?> out of 5 stars"><?php for ($star = 1; $star <= 5; $star++): ?><span aria-hidden="true"><?= $star <= (int) $review->rating ? '★' : '☆' ?></span><?php endfor; ?></div>
                            <blockquote><?= e($review->comment) ?></blockquote>
                            <div class="testimonial-person"><span class="testimonial-avatar"><?php if ($reviewerImage): ?><img src="<?= e($reviewerImage) ?>" alt="" loading="lazy"><?php else: ?><?= e(mb_strtoupper(mb_substr($reviewerName, 0, 1))) ?><?php endif; ?></span><span><strong><?= e($reviewerName) ?></strong><small><?= e(\App\Services\MalaysiaTimeFormatter::date($review->created_at)) ?></small></span></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="hero-scroll-cue"><span>SCROLL TO EXPLORE</span><span aria-hidden="true">↓</span></div>
    </section>

    <section class="landing-proof" aria-label="EcoCycle platform benefits">
        <div class="landing-container landing-proof-grid">
            <div><span class="proof-number">01</span><span class="proof-label">Connected platform</span><p>Inventory, marketplace and waste in one workspace.</p></div>
            <div><span class="proof-number">03</span><span class="proof-label">Material pathways</span><p>Reuse, sell or manage non-reusable materials.</p></div>
            <div><span class="proof-number">100<span class="proof-percent">%</span></span><span class="proof-label">Purposeful</span><p>Clearer decisions for a more circular business.</p></div>
        </div>
    </section>

    <section class="company-map-section" aria-labelledby="company-map-title">
        <div class="landing-container">
            <h2 id="company-map-title">Explore EcoCycle across Malaysia</h2>
            <div class="hero-map" data-company-map>
                <div class="map-region-labels" aria-hidden="true"><span>PENINSULAR MALAYSIA</span><span>EAST MALAYSIA</span></div>
                <div class="hero-map-canvas" id="malaysia-company-map" role="region" aria-label="Clickable map of Malaysian states"><p class="map-status" data-map-status>Loading map…</p></div>
                <div class="map-detail" data-map-detail aria-live="polite" hidden>
                    <button class="map-detail-close" type="button" data-map-close aria-label="Close company list">×</button>
                    <?php foreach ($mapBusinesses as $state => $companies): ?>
                        <section data-map-state="<?= e($state) ?>" data-company-count="<?= count($companies) ?>" hidden>
                            <h2><?= e($state) ?> <span><?= count($companies) ?> <?= app()->getLocale() === 'ms' ? 'syarikat disahkan' : (count($companies) === 1 ? 'verified company' : 'verified companies') ?></span></h2>
                            <?php if ($companies === []): ?>
                                <p>No verified companies listed in this state yet.</p>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($companies as $company): ?>
                                        <li><strong><?= e($company->business_name) ?></strong><span><?= e(implode(' · ', array_filter([$company->city, $company->industry]))) ?></span></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
                <a class="map-source" href="https://github.com/dosm-malaysia/data-open/blob/main/datasets/geodata/administrative_1_state.geojson" target="_blank" rel="noopener noreferrer">State boundaries © DOSM</a>
            </div>
        </div>
    </section>

    <section class="landing-section about-section" id="about" data-node-id="32:3007">
        <div class="landing-container">
            <div class="about-intro">
                <img class="about-photo" src="/images/figma/eco-renewable-illustration-transparent.png" alt="Illustration of renewable energy and recycling around the Earth">
                <div class="about-intro-copy">
                    <div class="section-title"><p class="eyebrow"><img src="/images/figma/about-sprout.svg" alt=""> Purpose meets possibility</p><h2>About EcoCycle</h2></div>
                    <p class="section-lead">EcoCycle is a digital platform designed to help Small and Medium Enterprises manage their daily operations more efficiently while encouraging sustainable resource use. By bringing inventory management, waste monitoring, and material exchange together in one platform, EcoCycle helps businesses reduce unnecessary waste and discover new value in surplus materials.</p>
                </div>
            </div>
            <div class="purpose-grid">
                <article class="landing-card purpose-card"><span class="icon-tile"><img src="/images/figma/about-target.svg" alt=""></span><div><h3>Our Mission</h3><p>To help SMEs manage resources efficiently and reduce unnecessary material waste.</p></div></article>
                <article class="landing-card purpose-card"><span class="icon-tile"><img src="/images/figma/about-eye.svg" alt=""></span><div><h3>Our Vision</h3><p>To encourage a more sustainable business environment where useful materials are reused instead of discarded.</p></div></article>
                <article class="landing-card purpose-card"><span class="icon-tile"><img src="/images/figma/about-network.svg" alt=""></span><div><h3>Our Goal</h3><p>To connect businesses, improve stock management, and create opportunities to reuse or resell surplus materials.</p></div></article>
            </div>
        </div>
    </section>

    <section class="landing-section features-section" id="features" data-node-id="32:3039">
        <div class="landing-container">
            <div class="section-title feature-heading"><p class="eyebrow"><img src="/images/figma/features-sprout.svg" alt=""> BUILT FOR A MORE CIRCULAR BUSINESS</p><h2>Everything your materials need, in one place.</h2><p class="section-subtitle">Practical tools for Malaysian SMEs, from first inventory entry to responsible recovery.</p></div>
            <div class="feature-carousel" data-feature-carousel role="region" aria-roledescription="carousel" aria-label="EcoCycle features">
                <div class="feature-carousel-viewport" data-feature-viewport tabindex="0" aria-label="Feature cards">
                    <div class="feature-grid" data-feature-track>
                        <article class="landing-card feature-card feature-card--inventory" id="feature-inventory"><span class="feature-card-number" aria-hidden="true">01</span><span class="icon-tile"><img src="/images/figma/feature-boxes.svg" alt=""></span><div><h3>Inventory Management</h3><p>Track raw materials, stock quantities, stock movements, and low-stock items in one place.</p></div></article>
                        <article class="landing-card feature-card feature-card--waste" id="feature-waste"><span class="feature-card-number" aria-hidden="true">02</span><span class="icon-tile"><img src="/images/figma/feature-recycle.svg" alt=""></span><div><h3>Waste Management</h3><p>Record and monitor waste from raw materials and finished products to identify opportunities for waste reduction.</p></div></article>
                        <article class="landing-card feature-card feature-card--marketplace" id="feature-marketplace"><span class="feature-card-number" aria-hidden="true">03</span><span class="icon-tile"><img src="/images/figma/feature-store.svg" alt=""></span><div><h3>Waste-to-Value Marketplace</h3><p>Connect with other businesses to sell, buy, request, or borrow surplus and reusable materials.</p></div></article>
                        <article class="landing-card feature-card feature-card--reports"><span class="feature-card-number" aria-hidden="true">04</span><span class="icon-tile"><img src="/images/figma/feature-chart.svg" alt=""></span><div><h3>Dashboard and Reports</h3><p>View stock information, waste trends, and marketplace activities to support better business decisions.</p></div></article>
                        <article class="landing-card feature-card feature-card--business"><span class="feature-card-number" aria-hidden="true">05</span><span class="icon-tile"><img src="/images/figma/feature-business.svg" alt=""></span><div><h3>Business Management</h3><p>Register your business, manage your business profile, and access platform services after administrator approval.</p></div></article>
                        <article class="landing-card feature-card feature-card--helper"><span class="feature-card-number" aria-hidden="true">06</span><span class="icon-tile"><img src="/images/figma/features-sprout.svg" alt=""></span><div><h3>EcoCycle Helper</h3><p>Get material handling guidance and discover suitable recycling and recovery options.</p></div></article>
                        <article class="landing-card feature-card feature-card--locator"><span class="feature-card-number" aria-hidden="true">07</span><span class="icon-tile"><img src="/images/figma/market-pin.svg" alt=""></span><div><h3>GPS Facility Locator</h3><p>Find recycling facilities near your business and plan the next step for non-reusable materials.</p></div></article>
                        <article class="landing-card feature-card feature-card--plans"><span class="feature-card-number" aria-hidden="true">08</span><span class="icon-tile"><img src="/images/figma/feature-chart.svg" alt=""></span><div><h3>Business Subscription Plans</h3><p>Choose a marketplace posting allowance that suits the way your business grows.</p></div></article>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section how-landing-section" id="how-it-works" data-node-id="32:3083">
        <div class="landing-container">
            <div class="section-title"><p class="eyebrow"><img src="/images/figma/how-sprout.svg" alt=""> A CLEAR PATH FOR EVERY MATERIAL</p><h2>From materials to meaningful outcomes.</h2></div>
            <div class="process-timeline" data-process-timeline>
                <svg class="process-journey-lines" aria-hidden="true"><path data-journey-base="main"/><path data-journey-progress="main"/><path data-journey-base="reusable"/><path data-journey-progress="reusable"/><path data-journey-base="waste"/><path data-journey-progress="waste"/><circle data-journey-dot="main" r="6"/><circle data-journey-dot="reusable" r="6"/><circle data-journey-dot="waste" r="6"/></svg>
                <div class="process-journey-main">
                    <article class="process-journey-step" data-journey-step="main"><span class="step-number">01</span><div><h3>Record Your Materials</h3><p>Businesses upload material photos, enter descriptions and specify quantities.</p></div></article>
                    <article class="process-journey-step" data-journey-step="main"><span class="step-number">02</span><div><h3>Material Classification</h3><p>EcoCycle Helper analyses the uploaded material information and suggests whether it is reusable or non-reusable.</p></div></article>
                </div>
                <div class="process-journey-branches">
                    <section class="process-journey-branch process-journey-branch--reusable" aria-label="Reusable Material"><h3 class="process-journey-badge">Reusable Material</h3>
                        <article class="process-journey-step" data-journey-step="reusable"><span class="step-number">03</span><div><h4>Complete Listing Details</h4><p>Enter price, quantity, material condition and location.</p></div></article>
                        <article class="process-journey-step" data-journey-step="reusable"><span class="step-number">04</span><div><h4>Publish to Marketplace</h4><p>Make reusable materials available to other registered businesses.</p></div></article>
                        <article class="process-journey-step" data-journey-step="reusable"><span class="step-number">05</span><div><h4>Purchase or Free Claim</h4><p>Buyers select materials and submit their orders.</p></div></article>
                        <article class="process-journey-step" data-journey-step="reusable"><span class="step-number">06</span><div><h4>Payment and Order Confirmation</h4><p>Complete the transaction and receive confirmation.</p></div></article>
                        <article class="process-journey-step" data-journey-step="reusable"><span class="step-number">07</span><div><h4>Collection or Delivery</h4><p>Seller prepares the material and updates the order status.</p></div></article>
                        <article class="process-journey-step" data-journey-step="reusable"><span class="step-number">08</span><div><h4>Buyer Feedback</h4><p>Buyers submit ratings and verified reviews after completing their orders.</p></div></article>
                    </section>
                    <section class="process-journey-branch process-journey-branch--waste" aria-label="Non-Reusable Material"><h3 class="process-journey-badge">Non-Reusable Material</h3>
                        <article class="process-journey-step" data-journey-step="waste"><span class="step-number">03</span><div><h4>EcoCycle Helper</h4><p>Receive recommendations for handling, recycling and repurposing materials.</p></div></article>
                        <article class="process-journey-step" data-journey-step="waste"><span class="step-number">04</span><div><h4>Recycling Facility Locator</h4><p>Find suitable nearby facilities using GPS and location information.</p></div></article>
                        <article class="process-journey-step" data-journey-step="waste"><span class="step-number">05</span><div><h4>Select Planned Facility</h4><p>Choose a suitable facility for the material.</p></div></article>
                        <article class="process-journey-step" data-journey-step="waste"><span class="step-number">06</span><div><h4>Waste Monitoring</h4><p>Save the waste record and monitor its status.</p></div></article>
                    </section>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section marketplace-section" id="marketplace" data-node-id="32:3124">
        <div class="landing-container">
            <div class="section-title marketplace-heading"><p class="eyebrow"><img src="/images/figma/market-sprout.svg" alt=""> The waste-to-value exchange</p><h2>Give Surplus Materials a Second Life</h2><p class="section-subtitle">Discover reusable materials offered by other businesses and find opportunities to reduce material costs.</p></div>
            <?php if ($marketplacePreview->isEmpty()): ?>
                <p class="section-subtitle">No marketplace items are available right now.</p>
            <?php else: ?>
                <div class="market-grid" data-market-scroll role="region" aria-label="Marketplace products" tabindex="0">
                    <?php foreach ($marketplacePreview as $listing): ?>
                        <?php
                        $quantity = rtrim(rtrim(number_format((float) $listing->quantity, 2, '.', ''), '0'), '.');
                        $unit = $listing->unit;
                        ?>
                        <article class="material-card">
                            <?php $photos = $listing->getAllImages(); ?>
                            <?php if ($photos): ?>
                                <div class="market-card-gallery" data-lightbox-gallery data-product-name="<?= e($listing->title ?: $listing->name) ?>" tabindex="0" role="button" aria-label="View larger product photo"<?= count($photos) > 1 ? ' data-market-carousel' : '' ?>>
                                    <?php foreach ($photos as $index => $photo): ?>
                                        <img class="material-photo" src="<?= e($photo) ?>" alt="" loading="lazy" draggable="false"<?= $index > 0 ? ' hidden' : '' ?>>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <div class="material-details">
                                <h3><?= e($listing->title ?: $listing->name) ?></h3>
                                <div class="material-availability">
                                    <span><?= e($quantity.' '.$unit) ?> <span>available</span></span>
                                    <?php if ($listing->condition): ?><small><?= e($listing->condition) ?></small><?php endif; ?>
                                </div>
                                <div class="material-price">
                                    <?php if ($listing->listing_type === 'lend'): ?>
                                        <strong>For lending</strong>
                                    <?php elseif ($listing->listing_type === 'free' || $listing->is_free): ?>
                                        <strong>Free</strong>
                                    <?php else: ?>
                                        <strong>RM <?= e(number_format((float) $listing->price, 2)) ?> / <?= e($unit) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <dialog class="market-lightbox" data-market-lightbox aria-label="Product photo preview"><button type="button" class="market-lightbox-close" data-lightbox-close aria-label="Close image preview">×</button><img src="" alt=""></dialog>
            <?php endif; ?>
            <div class="market-access"><p>Find useful materials from verified Malaysian businesses.</p><a class="button button-dark" href="<?= e(route('business.marketplace')) ?>">Explore marketplace</a></div>
        </div>
    </section>

    <section class="landing-section impact-section" id="impact" data-node-id="32:3203">
        <div class="landing-container impact-layout">
            <div class="impact-copy"><div class="section-title"><p class="eyebrow"><img src="/images/figma/impact-sprout.svg" alt=""> Better for business. Better for resources.</p><h2>Small Changes. Meaningful Impact.</h2></div>
                <div class="impact-benefits">
                    <article class="landing-card impact-card"><span class="icon-tile"><img src="/images/figma/impact-leaf.svg" alt=""></span><div><h3>Reduce Material Waste</h3><p>Identify reusable materials and avoid unnecessary disposal.</p></div></article>
                    <article class="landing-card impact-card"><span class="icon-tile"><img src="/images/figma/impact-wallet.svg" alt=""></span><div><h3>Improve Cost Efficiency</h3><p>Manage inventory better and discover affordable surplus materials.</p></div></article>
                    <article class="landing-card impact-card"><span class="icon-tile"><img src="/images/figma/impact-repeat.svg" alt=""></span><div><h3>Encourage Resource Reuse</h3><p>Connect businesses to give leftover materials another useful purpose.</p></div></article>
                </div>
            </div>
            <div class="cycle-panel" aria-label="Resources cycle from businesses to materials, reuse, and less waste">
                <div class="cycle-illustration"><img class="cycle-loop" src="/images/figma/impact-resource-loop.png" alt=""><img class="cycle-arrow cycle-arrow-one" src="/images/figma/impact-arrow-down-right.svg" alt=""><img class="cycle-arrow cycle-arrow-two" src="/images/figma/impact-arrow-up-left.svg" alt="">
                    <div class="cycle-stage cycle-business"><img src="/images/figma/impact-building.svg" alt=""><span>Businesses</span></div><div class="cycle-stage cycle-waste"><img src="/images/figma/impact-sprout-stage.svg" alt=""><span>Less waste</span></div><div class="cycle-stage cycle-materials"><img src="/images/figma/impact-boxes.svg" alt=""><span>Materials</span></div><div class="cycle-stage cycle-reuse"><img src="/images/figma/impact-repeat-stage.svg" alt=""><span>Reuse</span></div>
                    <div class="cycle-center"><img src="/images/figma/impact-recycle.svg" alt=""><span>Value, recirculated.</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section final-cta" id="contact" data-node-id="32:3257">
        <div class="cta-content"><img class="cta-sprout" src="/images/figma/cta-sprout.svg" alt=""><h2>Ready to Make Your Business More Resource-Efficient?</h2><p>Join EcoCycle to manage your resources, reduce unnecessary waste, and explore new opportunities for material reuse.</p><div class="cta-actions"><a class="button cta-primary" href="/register">Register Your Business</a><a class="button cta-secondary" href="/login">Login to EcoCycle</a></div></div>
    </section>
</main>
<footer class="site-footer">
    <div><a class="brand" href="/"><span class="brand-mark"><img src="/images/figma/ecocycle-leaf.svg" alt=""></span><span>EcoCycle</span></a><p class="footer-contact">A circular workspace for Malaysian SMEs.<br>© 2026 EcoCycle Malaysia</p></div>
    <nav class="footer-navigation" aria-label="Footer navigation"><a href="#home">Home</a><a href="#about">About us</a><a href="#how-it-works">How it works</a><a href="#features">Features</a><a href="#marketplace">Marketplace</a><a href="#contact">Contact us</a></nav>
    <div class="footer-contact">Connect with EcoCycle<br><a href="/register">Register your business</a><br><a href="/login">Log in</a></div>
</footer>
<script src="/js/main-nav.js" defer></script>
<script src="/js/hero-carousel.js?v=<?= filemtime(public_path('js/hero-carousel.js')) ?>" defer></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" defer></script>
<script src="/js/company-map.js?v=<?= filemtime(public_path('js/company-map.js')) ?>" defer></script>
<script src="/js/landing-motion.js?v=<?= filemtime(public_path('js/landing-motion.js')) ?>" defer></script>
<script src="/js/feature-carousel.js?v=<?= filemtime(public_path('js/feature-carousel.js')) ?>" defer></script>
</body>
</html>
