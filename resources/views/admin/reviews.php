<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme-scope="admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Review Management - EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/admin/review.css?v=<?= filemtime(public_path('css/admin/review.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <link rel="stylesheet" href="/css/admin/reports.css?v=<?= filemtime(public_path('css/admin/reports.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
    <link rel="stylesheet" href="/css/admin/workspace-theme.css?v=<?= filemtime(public_path("css/admin/workspace-theme.css")) ?>">
</head>
<body class="admin-page">
<?php include resource_path('views/admin/workspace-header.php'); ?>
<main class="admin-content admin-workspace admin-reviews">
    <?php
    $adminBackUrl = $company ? route('admin.reviews') : route('admin.dashboard');
    $adminBackLabel = $company ? 'Back to companies' : 'Back to dashboard';
    include resource_path('views/admin/back-link.php');
    ?>
    <header class="admin-title admin-page-heading">
        <div>
            <h1><?= $company ? e($company->business_name ?: $company->name) : 'Review Management' ?></h1>
            <p class="admin-muted">View buyer ratings and moderate inappropriate feedback.</p>
        </div>
    </header>

    <?php if (session('status')) { ?><p class="admin-success" role="status"><?= e(session('status')) ?></p><?php } ?>

    <?php if (! $company) { ?>
        <?php $page = $companies; ?>
        <section class="application-list" aria-labelledby="review-companies">
            <h2 id="review-companies">Companies</h2>
            <div class="application-table">
                <table>
                    <thead><tr><th scope="col">Company</th><th scope="col">Average buyer rating</th><th scope="col">Reviews received</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($companies as $business) { ?>
                            <tr>
                                <th scope="row"><?php $person = $business; include resource_path('views/admin/review-avatar.php'); ?></th>
                                <td><?php if ($business->buyer_review_count) { ?><span class="admin-review-star" aria-hidden="true">★</span> <?= number_format((float) $business->buyer_rating, 1) ?> / 5<?php } else { ?>No ratings yet<?php } ?></td>
                                <td><?= (int) $business->buyer_review_count ?></td>
                                <td><a class="admin-outline inventory-link" href="<?= e(route('admin.reviews.show', $business)) ?>">View Reviews</a></td>
                            </tr>
                        <?php } ?>
                        <?php if ($companies->isEmpty()) { ?><tr><td colspan="4">No companies found.</td></tr><?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="reports-panel admin-review-ranking" aria-labelledby="review-ranking">
            <h2 id="review-ranking">Top companies by buyer rating</h2>
            <p class="admin-muted">Up to five companies ranked by average stars, then by number of reviews.</p>
            <?php if ($ranking->isEmpty()) { ?>
                <p class="admin-muted">No ratings yet</p>
            <?php } else { ?>
                <ol class="inventory-stock-chart">
                    <?php foreach ($ranking as $business) { ?>
                        <li>
                            <a href="<?= e(route('admin.reviews.show', $business)) ?>"><?= e($business->business_name ?: $business->name) ?></a>
                            <div class="inventory-stock-track" aria-hidden="true"><span style="width:<?= min(100, max(0, (float) $business->buyer_rating * 20)) ?>%"></span></div>
                            <strong><?= number_format((float) $business->buyer_rating, 1) ?> / 5</strong>
                        </li>
                    <?php } ?>
                </ol>
            <?php } ?>
        </section>
    <?php } else { ?>
        <?php $page = $reviews; ?>
        <h2 class="admin-reviews-received">Reviews received</h2>
        <?php if ($reviews->isEmpty()) { ?><p class="reports-panel">No reviews received yet.</p><?php } ?>
        <?php foreach ($reviews as $review) { ?>
            <article class="reports-panel admin-review-entry">
                <header>
                    <div>
                        <p class="admin-muted">Reviewed by buyer</p>
                        <?php $person = $review->reviewer; include resource_path('views/admin/review-avatar.php'); ?>
                    </div>
                    <strong><span class="admin-review-star" aria-hidden="true">★</span> <?= (int) $review->rating ?> / 5</strong>
                </header>
                <p class="admin-muted"><?= e($review->item?->name ?? $review->exchange?->item_name ?? '') ?> · <?= e(\App\Services\MalaysiaTimeFormatter::date($review->created_at)) ?></p>
                <?php if (trim((string) $review->comment) !== '') { ?>
                    <p class="admin-review-feedback"><?= e($review->comment) ?></p>
                    <?php $feedbackErrors = $errors->getBag('feedback_'.$review->id); ?>
                    <details class="admin-feedback-editor"<?= $feedbackErrors->any() ? ' open' : '' ?>>
                        <summary class="admin-outline inventory-link">Edit feedback</summary>
                        <form method="POST" action="<?= e(route('admin.reviews.feedback.update', [$company, $review])) ?>">
                            <?= csrf_field() ?>
                            <?= method_field('PUT') ?>
                            <label for="feedback-<?= (int) $review->id ?>">Review Comment</label>
                            <textarea id="feedback-<?= (int) $review->id ?>" name="comment" rows="4" minlength="3" maxlength="1000" required><?= e($feedbackErrors->any() ? old('comment', $review->comment) : $review->comment) ?></textarea>
                            <?php if ($feedbackErrors->any()) { ?><p class="admin-alert" role="alert"><?= e($feedbackErrors->first()) ?></p><?php } ?>
                            <button class="admin-primary" type="submit">Save feedback</button>
                        </form>
                    </details>
                    <form method="POST" action="<?= e(route('admin.reviews.feedback', [$company, $review])) ?>" data-feedback-removal>
                        <?= csrf_field() ?>
                        <?= method_field('PATCH') ?>
                        <button type="submit" class="admin-danger">Remove feedback</button>
                    </form>
                <?php } else { ?>
                    <p class="admin-muted">No written feedback</p>
                <?php } ?>
            </article>
        <?php } ?>
    <?php } ?>
    <?php if ($page->hasPages()) { ?>
        <nav class="reports-pagination" aria-label="Pagination">
            <div>
                <?php if ($page->previousPageUrl()) { ?><a class="admin-outline" href="<?= e($page->previousPageUrl()) ?>">Previous</a><?php } ?>
                <?php if ($page->nextPageUrl()) { ?><a class="admin-outline" href="<?= e($page->nextPageUrl()) ?>">Next</a><?php } ?>
            </div>
        </nav>
    <?php } ?>
</main>
<script>
document.querySelectorAll('[data-feedback-removal]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(<?= json_encode(app()->getLocale() === 'ms' ? 'Buang teks ulasan ini secara kekal? Penarafan bintang akan dikekalkan.' : 'Permanently remove this feedback? The star rating will be retained.') ?>)) {
            event.preventDefault();
        }
    });
});
</script>
</body>
</html>
