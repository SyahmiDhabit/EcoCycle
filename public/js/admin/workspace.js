const adminNavigation = document.getElementById('admin-navigation');
const adminMenuToggle = document.getElementById('admin-menu-toggle');

function updateAdminDashboardMenu() {
    if (!document.getElementById('admin-overview')) return;

    const hash = window.location.hash;
    const currentSection = hash === '#admin-applications' || hash.startsWith('#business-card-')
        ? '#admin-applications'
        : '#admin-overview';

    adminNavigation.querySelectorAll('a[href$="#admin-overview"], a[href$="#admin-applications"]').forEach((link) => {
        if (link.hash === currentSection) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

updateAdminDashboardMenu();
window.addEventListener('hashchange', updateAdminDashboardMenu);
adminMenuToggle.addEventListener('click', () => {
    updateAdminDashboardMenu();
    adminNavigation.showModal();
});
adminNavigation.addEventListener('click', (event) => {
    if (event.target === adminNavigation || event.target.closest('nav a')) {
        adminNavigation.close();
    }
});
const adminNotificationBell = document.getElementById('admin-notif-toggle');
const adminNotificationPanel = document.getElementById('admin-notif-dropdown');

function setAdminNotificationsOpen(open) {
    adminNotificationPanel.classList.toggle('show', open);
    adminNotificationBell.setAttribute('aria-expanded', String(open));
}

function toggleAdminNotifications() {
    setAdminNotificationsOpen(!adminNotificationPanel.classList.contains('show'));
}

document.addEventListener('click', (event) => {
    if (!document.getElementById('admin-notif-container').contains(event.target)) {
        setAdminNotificationsOpen(false);
    }
});

function updateAdminNotificationCount(count) {
    const badge = document.getElementById('admin-notif-badge');
    const headerCount = document.getElementById('admin-notif-header-count');
    const markAll = document.getElementById('admin-notif-mark-all');

    adminNotificationBell.setAttribute('aria-label', 'Notifications (' + count + ' unread)');
    if (badge) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.hidden = count === 0;
    }
    if (headerCount) {
        headerCount.textContent = count + ' unread';
        headerCount.hidden = count === 0;
    }
    if (markAll) markAll.hidden = count === 0;
}

async function postAdminNotificationRead(url) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('.admin-workspace-header').dataset.csrf,
            'Accept': 'application/json',
        },
    });

    if (!response.ok || response.redirected) {
        throw new Error('Unable to mark notification as read.');
    }

    return response.json();
}

document.querySelectorAll('.admin-notif-item').forEach((item) => {
    item.addEventListener('click', async (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        if (item.dataset.markingRead) return;
        item.dataset.markingRead = 'true';

        try {
            if (item.classList.contains('unread')) {
                const { unread_count } = await postAdminNotificationRead(item.dataset.readUrl);
                item.classList.remove('unread');
                updateAdminNotificationCount(unread_count);
            }
        } catch (error) {
            console.error(error);
        } finally {
            delete item.dataset.markingRead;
        }

        setAdminNotificationsOpen(false);
        window.location.assign(item.href);
    });
});

async function markAllAdminNotificationsRead() {
    try {
        await postAdminNotificationRead(document.querySelector('.admin-workspace-header').dataset.readAllUrl);
        updateAdminNotificationCount(0);
        document.querySelectorAll('.admin-notif-item.unread').forEach((item) => item.classList.remove('unread'));
    } catch (error) {
        console.error(error);
    }
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && adminNotificationPanel.classList.contains('show')) {
        setAdminNotificationsOpen(false);
        adminNotificationBell.focus();
    }
});
