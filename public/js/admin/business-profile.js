let businessProfileViewport = null;
let businessProfileTrigger = null;

const businessProfileDialog = document.getElementById('admin-biz-modal');
businessProfileDialog.addEventListener('close', () => {
    if (!businessProfileViewport) return;

    businessProfileTrigger?.focus({ preventScroll: true });
    window.scrollTo({ ...businessProfileViewport, behavior: 'instant' });
    businessProfileViewport = null;
    businessProfileTrigger = null;
});

const reviewDialog = document.getElementById('admin-review-dialog');
const reviewForm = document.getElementById('admin-review-form');
const reviewSubmit = document.getElementById('admin-review-submit');

document.querySelectorAll('[data-review-url]').forEach((button) => {
    button.addEventListener('click', () => {
        reviewForm.reset();
        reviewForm.action = button.dataset.reviewUrl;
        document.getElementById('admin-review-title').textContent = button.textContent.trim();
        document.getElementById('admin-review-business').textContent = button.parentElement.dataset.businessName;
        reviewSubmit.value = button.dataset.reviewAction;
        reviewSubmit.className = button.className;
        reviewSubmit.textContent = button.textContent.trim();
        reviewDialog.showModal();
    });
});

document.getElementById('admin-review-cancel').addEventListener('click', () => reviewDialog.close());

function openBusinessModal(biz) {
    businessProfileViewport = { left: window.scrollX, top: window.scrollY };
    businessProfileTrigger = document.activeElement;
    document.getElementById('modal-biz-name').textContent = biz.business_name || 'Business';
    document.getElementById('modal-biz-username').textContent = '@' + (biz.name || '');
    document.getElementById('modal-biz-ssm').textContent = biz.registration_no || '-';
    document.getElementById('modal-biz-industry').textContent = biz.industry || '-';
    document.getElementById('modal-biz-phone').textContent = biz.phone || '-';
    document.getElementById('modal-biz-email').textContent = biz.email || '-';
    document.getElementById('modal-biz-address').textContent = biz.address || '-';
    document.getElementById('modal-biz-inv').textContent = (biz.inventory_count || 0) + ' items';
    document.getElementById('modal-biz-listings').textContent = (biz.listings_count || 0) + ' active listings';

    var statusEl = document.getElementById('modal-biz-status');
    statusEl.textContent = biz.status || 'Pending';
    statusEl.className = 'application-status status-' + (biz.status || 'pending').toLowerCase();

    var avatarBox = document.getElementById('modal-biz-avatar');
    if (biz.image) {
        const image = document.createElement('img');
        image.src = biz.image;
        image.alt = '';
        avatarBox.replaceChildren(image);
    } else {
        var initials = (biz.business_name || biz.name || 'EC').substring(0, 2).toUpperCase();
        const initialsLabel = document.createElement('span');
        initialsLabel.textContent = initials;
        avatarBox.replaceChildren(initialsLabel);
    }

    document.getElementById('modal-cert-link').href = biz.cert_url || '#';
    document.getElementById('modal-profile-link').href = biz.profile_url || '#';

    const modal = document.getElementById('admin-biz-modal');
    document.getElementById('modal-biz-submitted').textContent = biz.submitted_at;
    const note = document.getElementById('modal-biz-review-note');
    note.hidden = !biz.review_note;
    note.querySelector('p').textContent = biz.review_note || '';

    const approve = document.getElementById('profile-approve-form');
    approve.hidden = !biz.approve_url;
    approve.action = biz.approve_url || '';
    const actions = document.getElementById('profile-review-actions');
    actions.dataset.businessName = biz.business_name || biz.name;
    actions.querySelector('[data-review-action="request_changes"]').dataset.reviewUrl = biz.request_changes_url;
    actions.querySelector('[data-review-action="reject"]').dataset.reviewUrl = biz.reject_url;
    modal.showModal();
}

function closeBusinessModal() {
    const modal = document.getElementById('admin-biz-modal');
    modal.close();
}
