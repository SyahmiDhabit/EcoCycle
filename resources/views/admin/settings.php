<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme-scope="admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings - EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/admin/review.css?v=<?= filemtime(public_path('css/admin/review.css')) ?>">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <link rel="stylesheet" href="/css/admin/reports.css?v=<?= filemtime(public_path('css/admin/reports.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="admin-page">
<?php include resource_path('views/admin/workspace-header.php'); ?>
<main class="admin-content admin-workspace">
    <header class="admin-title admin-page-heading">
        <div>
            <h1>Settings</h1>
            <p class="admin-muted">Update your profile and manage administrator accounts.</p>
        </div>
    </header>

    <?php if (session('status')) { ?><p class="admin-success" role="status"><?= e(session('status')) ?></p><?php } ?>

    <div class="inventory-summary admin-settings-forms">
        <?php foreach ([
            'profile' => ['Administrator profile', 'Save profile', route('admin.settings.profile')],
            'account' => ['Add administrator', 'Create administrator', route('admin.settings.administrators')],
        ] as $form => [$title, $submit, $action]) { ?>
            <?php $formErrors = $errors->getBag($form); ?>
            <section class="reports-panel" aria-labelledby="<?= e($form) ?>-heading">
                <h2 id="<?= e($form) ?>-heading"><?= e($title) ?></h2>
                <?php if ($form === 'account') { ?>
                    <p class="admin-muted">New administrators have access to the admin workspace.</p>
                <?php } ?>
                <?php if ($formErrors->any()) { ?>
                    <ul class="admin-alert" role="alert">
                        <?php foreach ($formErrors->all() as $error) { ?><li><?= e($error) ?></li><?php } ?>
                    </ul>
                <?php } ?>
                <form method="POST" action="<?= e($action) ?>">
                    <?= csrf_field() ?>
                    <?php if ($form === 'profile') { ?><?= method_field('PATCH') ?><?php } ?>
                    <?php foreach (['name' => ['Username', 'text'], 'email' => ['Email address', 'email']] as $field => [$label, $type]) { ?>
                        <?php $value = $form === 'profile' ? $administrator->{$field} : ''; ?>
                        <label for="<?= e($form.'-'.$field) ?>"><?= e($label) ?></label>
                        <input id="<?= e($form.'-'.$field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>" value="<?= e($formErrors->any() ? old($field, $value) : $value) ?>" maxlength="255" autocomplete="<?= $field === 'name' ? 'username' : 'email' ?>" required>
                    <?php } ?>
                    <?php if ($form === 'account') { ?>
                        <label for="account-password">New administrator password</label>
                        <input id="account-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="account-password-help">
                        <p id="account-password-help" class="admin-muted">Use at least 8 characters and include a number.</p>
                        <label for="account-password-confirmation">Confirm new password</label>
                        <input id="account-password-confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <?php } ?>
                    <label for="<?= e($form) ?>-current-password">Your current password</label>
                    <input id="<?= e($form) ?>-current-password" name="current_password" type="password" autocomplete="current-password" required>
                    <button class="admin-primary" type="submit"><?= e($submit) ?></button>
                </form>
            </section>
        <?php } ?>
    </div>

    <section class="application-list" aria-labelledby="administrator-list">
        <h2 id="administrator-list">Administrator accounts</h2>
        <div class="application-table">
            <table>
                <thead><tr><th scope="col">Username</th><th scope="col">Email address</th></tr></thead>
                <tbody>
                    <?php foreach ($administrators as $account) { ?>
                        <tr><th scope="row"><?= e($account->name) ?></th><td><?= e($account->email) ?></td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php if ($administrators->hasPages()) { ?>
            <nav class="reports-pagination admin-settings-pagination" aria-label="Pagination">
                <div>
                    <?php if ($administrators->previousPageUrl()) { ?><a class="admin-outline" href="<?= e($administrators->previousPageUrl()) ?>">Previous</a><?php } ?>
                    <?php if ($administrators->nextPageUrl()) { ?><a class="admin-outline" href="<?= e($administrators->nextPageUrl()) ?>">Next</a><?php } ?>
                </div>
            </nav>
        <?php } ?>
    </section>
</main>
</body>
</html>
