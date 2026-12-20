<header class="admin-header admin-workspace-header" data-csrf="<?= e(csrf_token()) ?>" data-read-all-url="<?= e(route('admin.notifications.mark-read')) ?>">
    <div class="admin-header-start">
        <button type="button" class="admin-menu-button" id="admin-menu-toggle" aria-label="Open admin menu" aria-controls="admin-navigation" aria-haspopup="dialog">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
        <a class="admin-brand" href="/admin/dashboard" aria-label="EcoCycle admin dashboard">
            <span class="brand-mark"><img src="/images/figma/ecocycle-leaf.svg" alt=""></span>
            <span>EcoCycle</span>
        </a>
    </div>
    <div class="admin-header-actions">
        <!-- Admin In-System Notifications Bell -->
        <div class="admin-notif-wrap" id="admin-notif-container">
            <button type="button" class="admin-notif-btn" id="admin-notif-toggle" onclick="toggleAdminNotifications()" aria-label="Notifications (<?= $unreadNotificationsCount ?> unread)" title="Notifications" aria-expanded="false" aria-controls="admin-notif-dropdown">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($unreadNotificationsCount > 0) { ?>
                    <span class="admin-notif-badge" id="admin-notif-badge"><?= $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount ?></span>
                <?php } ?>
            </button>

            <div class="admin-notif-dropdown" id="admin-notif-dropdown">
                <div class="admin-notif-header">
                    <h4>
                        <span>Notifications</span>
                        <?php if ($unreadNotificationsCount > 0) { ?>
                            <span class="admin-notif-count" id="admin-notif-header-count"><?= $unreadNotificationsCount ?> unread</span>
                        <?php } ?>
                    </h4>
                    <?php if ($unreadNotificationsCount > 0) { ?>
                        <button type="button" class="admin-notif-mark-btn" id="admin-notif-mark-all" onclick="markAllAdminNotificationsRead()">Mark all as read</button>
                    <?php } ?>
                </div>

                <div class="admin-notif-list" id="admin-notif-items">
                    <?php if ($notifications->isEmpty()) { ?>
                        <div class="admin-notif-empty">
                            <p style="margin:0;">No notifications yet.</p>
                        </div>
                    <?php } else { ?>
                        <?php foreach ($notifications as $notif) {
                            $destination = $notif->link ?: '/admin/dashboard';
                            if ($destination === '/admin/dashboard' && $notif->business_id) {
                                $destination .= '#business-card-'.$notif->business_id;
                            }
                            ?>
                            <a href="<?= e($destination) ?>" data-read-url="<?= e(route('admin.notifications.read', $notif->id)) ?>" class="admin-notif-item <?= ! $notif->is_read ? 'unread' : '' ?> <?= $notif->type === 'application_resubmitted' ? 'type-resubmitted' : '' ?>">
                                <div class="admin-notif-icon">
                                    <?php if ($notif->type === 'application_resubmitted') { ?>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="23 4 23 10 17 10"></polyline>
                                            <polyline points="1 20 1 14 7 14"></polyline>
                                            <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                                        </svg>
                                    <?php } else { ?>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="8.5" cy="7" r="4"></circle>
                                            <line x1="20" y1="8" x2="20" y2="14"></line>
                                            <line x1="23" y1="11" x2="17" y2="11"></line>
                                        </svg>
                                    <?php } ?>
                                </div>
                                <div class="admin-notif-body">
                                    <div class="admin-notif-title"><?= e($notif->title) ?></div>
                                    <div class="admin-notif-msg"><?= e($notif->message) ?></div>
                                    <div class="admin-notif-time"><?= e(\App\Services\MalaysiaTimeFormatter::dateTime($notif->created_at)) ?></div>
                                </div>
                            </a>
                        <?php } ?>
                    <?php } ?>
                </div>
            </div>
        </div>

        <?php include resource_path('views/components/site-preferences.php'); ?>
    </div>
</header>
<dialog class="admin-navigation" id="admin-navigation" aria-labelledby="admin-navigation-title">
    <div class="admin-navigation-heading">
        <div class="admin-brand">
            <span class="brand-mark"><img src="/images/figma/ecocycle-leaf.svg" alt=""></span>
            <span>EcoCycle <small id="admin-navigation-title">Admin workspace</small></span>
        </div>
        <form method="dialog">
            <button type="submit" class="admin-menu-button" aria-label="Close admin menu" autofocus>&times;</button>
        </form>
    </div>
    <nav aria-labelledby="admin-navigation-title">
        <?php
        $adminMenuItems = [
            ['Dashboard', route('admin.dashboard').'#admin-overview', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
            ['Business Management', route('admin.dashboard').'#admin-applications', 'M3 21h18M5 21V7h14v14M9 7V3h6v4M9 11h1m4 0h1m-6 4h1m4 0h1'],
            ['Inventory Management', route('admin.inventory'), 'm12 3 9 5v8l-9 5-9-5V8zM3 8l9 5 9-5m-9 5v8'],
            ['Review Management', route('admin.reviews'), 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9L12 3z'],
            ['Reports & Analytics', route('admin.reports'), 'M3 3v18h18M8 16v-4m5 4V8m5 8V5'],
            ['Subscriptions', route('admin.subscriptions'), 'M4 5h16v14H4zM7 9h10M7 13h6'],
            ['Settings', route('admin.settings'), 'M4 6h16M4 12h16M4 18h16M8 4v4m8 2v4m-6 2v4'],
        ];
        ?>
        <?php foreach ($adminMenuItems as [$label, $destination, $iconPath]) { ?>
            <?php if ($destination) { ?>
                <a class="admin-nav-item" href="<?= e($destination) ?>"<?= str_starts_with($destination, route('admin.reports')) && request()->routeIs('admin.reports') || ($destination === route('admin.subscriptions') && request()->routeIs('admin.subscriptions*')) || ($destination === route('admin.inventory') && request()->routeIs('admin.inventory*')) || ($destination === route('admin.reviews') && request()->routeIs('admin.reviews*')) || ($destination === route('admin.settings') && request()->routeIs('admin.settings')) ? ' aria-current="page"' : '' ?>>
            <?php } else { ?>
                <span class="admin-nav-item" aria-disabled="true">
            <?php } ?>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="<?= e($iconPath) ?>"/>
                </svg>
                <span><?= e($label) ?></span>
            <?php if ($destination) { ?>
                </a>
            <?php } else { ?>
                </span>
            <?php } ?>
        <?php } ?>
    </nav>
    <div class="admin-navigation-footer">
        <?php $workspaceAdministrator = auth('admin')->user(); ?>
        <div class="admin-workspace-account">
            <span class="admin-workspace-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($workspaceAdministrator?->name ?? 'Admin', 0, 2))) ?></span>
            <div><strong><?= e($workspaceAdministrator?->name ?? 'Administrator') ?></strong><small><?= e($workspaceAdministrator?->email ?? '') ?></small></div>
        </div>
        <form method="POST" action="<?= e(route('logout')) ?>">
            <?= csrf_field() ?>
            <button class="admin-navigation-logout" type="submit">Sign Out</button>
        </form>
    </div>
</dialog>
<script src="/js/admin/workspace.js?v=<?= filemtime(public_path('js/admin/workspace.js')) ?>" defer></script>
