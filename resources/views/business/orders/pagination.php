<?php
use Illuminate\Pagination\LengthAwarePaginator;

/** @var LengthAwarePaginator $paginator */ ?>
<?php if ($paginator->hasPages()) { ?>
<nav class="orders-pagination" aria-label="Pagination Navigation">
    <span>Showing <?= (int) $paginator->firstItem() ?>–<?= (int) $paginator->lastItem() ?> of <?= (int) $paginator->total() ?> results</span>
    <div class="orders-pagination-links">
        <?php if ($paginator->onFirstPage()) { ?>
            <span class="orders-page-link" aria-disabled="true">Previous</span>
        <?php } else { ?>
            <a class="orders-page-link" href="<?= e($paginator->previousPageUrl()) ?>" rel="prev">
                <svg width="16" height="16" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="m12 4-6 6 6 6 1.4-1.4L8.8 10l4.6-4.6z"/></svg>
                Previous
            </a>
        <?php } ?>
        <?php foreach ($elements as $element) { ?>
            <?php if (is_string($element)) { ?>
                <span class="orders-page-link" aria-disabled="true"><?= e($element) ?></span>
            <?php } else { ?>
                <?php foreach ($element as $number => $url) { ?>
                    <?php if ($number === $paginator->currentPage()) { ?>
                        <span class="orders-page-link" aria-current="page" aria-label="Page <?= (int) $number ?>"><?= (int) $number ?></span>
                    <?php } else { ?>
                        <a class="orders-page-link" href="<?= e($url) ?>" aria-label="Page <?= (int) $number ?>"><?= (int) $number ?></a>
                    <?php } ?>
                <?php } ?>
            <?php } ?>
        <?php } ?>
        <?php if ($paginator->hasMorePages()) { ?>
            <a class="orders-page-link" href="<?= e($paginator->nextPageUrl()) ?>" rel="next">
                Next
                <svg width="16" height="16" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="m8 4 6 6-6 6-1.4-1.4 4.6-4.6-4.6-4.6z"/></svg>
            </a>
        <?php } else { ?>
            <span class="orders-page-link" aria-disabled="true">Next</span>
        <?php } ?>
    </div>
</nav>
<?php } ?>
