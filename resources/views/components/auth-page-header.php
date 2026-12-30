<header class="auth-page-header">
    <a class="auth-page-brand" href="/" aria-label="EcoCycle home">
        <span><img src="/images/figma/ecocycle-leaf.svg" alt=""></span>
        EcoCycle
    </a>
    <div class="auth-header-actions">
        <?php include resource_path('views/components/site-preferences.php'); ?>
        <a class="auth-page-back" href="<?= e($backHref) ?>" onclick="if (document.referrer && new URL(document.referrer).origin === location.origin && history.length > 1) { event.preventDefault(); history.back(); }">Back</a>
    </div>
</header>
