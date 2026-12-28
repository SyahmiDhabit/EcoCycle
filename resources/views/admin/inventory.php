<?php $formatQuantity = static fn ($value): string => rtrim(rtrim(number_format((float) $value, 2), '0'), '.'); ?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme-scope="admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventory Management - EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/admin/review.css?v=<?= filemtime(public_path('css/admin/review.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <link rel="stylesheet" href="/css/admin/reports.css?v=<?= filemtime(public_path('css/admin/reports.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
    <link rel="stylesheet" href="/css/admin/workspace-theme.css?v=<?= filemtime(public_path('css/admin/workspace-theme.css')) ?>">
</head>
<body class="admin-page">
<?php include resource_path('views/admin/workspace-header.php'); ?>
<main class="admin-content admin-workspace admin-inventory">
    <header class="admin-title admin-page-heading">
        <div>
            <h1><?= $company ? e($company->business_name ?: $company->name) : 'Inventory Management' ?></h1>
            <p class="admin-muted"><?= $company ? 'Review stock, purchases and marketplace visibility.' : 'Choose a company to view its inventory.' ?></p>
        </div>
        <?php if ($company) { ?>
            <a class="admin-outline admin-back-link" href="<?= e(route('admin.inventory')) ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 5-7 7 7 7M5 12h14"/></svg>
                Back to companies
            </a>
        <?php } ?>
    </header>

    <?php if (session('status')) { ?>
        <p class="admin-success" role="status"><?= e(session('status')) ?></p>
    <?php } ?>

    <?php if ($company) { ?>
        <?php
    $charts = [
        'Stock overview' => ['In stock' => (int) ($stockGroups['In stock'] ?? 0), 'Sold out' => (int) ($stockGroups['Sold out'] ?? 0)],
        'Material reusability' => ['Reusable' => (int) ($reusabilityGroups['reusable'] ?? 0), 'Non-reusable' => (int) ($reusabilityGroups['not_reusable'] ?? 0)],
    ];
        $page = $items;
        ?>
        <div class="inventory-summary">
            <?php foreach ($charts as $title => $groups) { ?>
                <?php $maximum = max(1, ...array_values($groups)); ?>
                <section class="reports-panel">
                    <h2><?= e($title) ?></h2>
                    <ul class="inventory-stock-chart">
                        <?php foreach ($groups as $label => $count) { ?>
                            <li>
                                <span><?= e($label) ?></span>
                                <div class="inventory-stock-track" aria-hidden="true"><span style="width:<?= $count / $maximum * 100 ?>%"></span></div>
                                <strong><?= $count ?></strong>
                            </li>
                        <?php } ?>
                    </ul>
                </section>
            <?php } ?>
        </div>

        <section aria-labelledby="item-catalog">
            <div class="inventory-catalog-header">
                <h2 id="item-catalog">Item catalog</h2>
                <nav class="inventory-catalog-filters" aria-label="Filter by reusability">
                    <?php foreach (['' => 'All items', 'reusable' => 'Reusable', 'not_reusable' => 'Non-reusable'] as $value => $label) { ?>
                        <a class="admin-outline inventory-link" href="<?= e(route('admin.inventory.show', $value === '' ? [$company] : [$company, 'reusability' => $value])) ?>#item-catalog"<?= ($reusabilityFilter ?? '') === $value ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
                    <?php } ?>
                </nav>
            </div>
            <?php if ($items->isEmpty()) { ?>
                <p class="reports-panel"><?= $reusabilityFilter ? 'No items match this filter.' : 'This company has no inventory items.' ?></p>
            <?php } ?>
            <div class="admin-inventory-catalog">
                <?php foreach ($items as $item) { ?>
                    <?php
                    $unpublished = $item->getRawOriginal('status') === 'inactive';
                    $stockLabel = match (true) {
                        $unpublished => 'Unpublished',
                        $item->isPermanentlySoldOut() => 'Sold out',
                        $item->isOutOfStock() => 'Out of stock',
                        default => 'In stock',
                    };
                    $image = $item->getPrimaryImage();
                    ?>
                    <article class="reports-panel inventory-item-card">
                        <?php if ($image) { ?>
                            <img src="<?= e($image) ?>" alt="" loading="lazy">
                        <?php } ?>
                        <div class="inventory-item-content">
                            <span class="application-status <?= $stockLabel === 'In stock' ? 'status-approved' : 'status-pending' ?>"><?= e($stockLabel) ?></span>
                            <?php if (in_array($item->reusability, ['reusable', 'not_reusable'], true)) { ?>
                                <span class="application-status inventory-reusability-badge"><?= $item->reusability === 'reusable' ? 'Reusable' : 'Non-reusable' ?></span>
                            <?php } ?>
                            <h3><?= e($item->name) ?></h3>
                            <p class="admin-muted"><?= e($item->category) ?></p>
                            <dl>
                                <div><dt>Current stock</dt><dd><?= e($formatQuantity($item->quantity)) ?> <?= e($item->unit) ?></dd></div>
                                <div><dt>Quantity purchased</dt><dd><?= e($formatQuantity($item->purchased_quantity)) ?> <?= e($item->unit) ?></dd></div>
                            </dl>
                            <?php if (! $unpublished && $item->reusability === 'reusable' && (($item->getRawOriginal('status') === 'active' && ! $item->isOutOfStock()) || $item->isPermanentlySoldOut())) { ?>
                                <form method="POST" action="<?= e(route('admin.inventory.remove', [$company, $item])) ?>" data-removal-confirm>
                                    <?= csrf_field() ?>
                                    <?= method_field('PATCH') ?>
                                    <button type="submit" class="admin-danger">Remove from marketplace</button>
                                </form>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </section>
    <?php } else { ?>
        <?php
        $page = $companies;
        $businessProfileButtonClass = 'admin-outline inventory-link';
        ?>
        <section class="application-list" aria-labelledby="company-list">
            <h2 id="company-list">Companies</h2>
            <div class="application-table">
                <table>
                    <thead><tr><th scope="col">Company</th><th scope="col">Inventory items</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($companies as $business) { ?>
                            <tr>
                                <th scope="row">
                                    <div class="inventory-company-identity">
                                        <span class="business-profile-avatar">
                                            <?php if ($business->profile_image) { ?>
                                                <img src="<?= e($business->profile_image_url) ?>" alt="" loading="lazy">
                                            <?php } else { ?>
                                                <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($business->business_name ?: $business->name, 0, 2))) ?></span>
                                            <?php } ?>
                                        </span>
                                        <span><?= e($business->business_name ?: $business->name) ?></span>
                                    </div>
                                </th>
                                <td><?= (int) $business->inventory_items_count ?></td>
                                <td>
                                    <div class="inventory-company-actions">
                                        <a class="admin-outline inventory-link" href="<?= e(route('admin.inventory.show', $business)) ?>">View Items</a>
                                        <?php include resource_path('views/admin/business-profile-button.php'); ?>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                        <?php if ($companies->isEmpty()) { ?>
                            <tr><td colspan="3">No companies found.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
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
<?php
if (! $company) {
    $businessProfileCloseLabel = 'Back to inventory';
    include resource_path('views/admin/business-profile-modal.php');
}
?>
<script>
document.querySelectorAll('[data-removal-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(<?= json_encode(app()->getLocale() === 'ms' ? 'Tarik item ini daripada pasaran?' : 'Remove this item from the marketplace?') ?>)) {
            event.preventDefault();
        }
    });
});
</script>
</body>
</html>
