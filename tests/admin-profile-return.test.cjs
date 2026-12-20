const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const read = (file) => fs.readFileSync(path.join(__dirname, '..', file), 'utf8');

function profileRuntime() {
    let document;
    let window;
    const focusCalls = [];
    const element = () => ({
        dataset: {}, children: [], events: {}, hidden: false, open: false, textContent: '',
        addEventListener(event, callback) { this.events[event] = callback; },
        replaceChildren(...children) { this.children = children; },
        querySelector(selector) { return this.parts[selector]; },
        reset() { this.resets = (this.resets || 0) + 1; },
        showModal() { this.open = true; document.activeElement = this; window.scrollY = 0; },
        close() { this.open = false; window.scrollY = 0; this.events.close?.(); },
        focus(options) { focusCalls.push(options); document.activeElement = this; },
        set innerHTML(value) { throw new Error('Profile content must use text nodes.'); },
    });
    const elements = Object.fromEntries([
        'admin-biz-modal', 'admin-review-dialog', 'admin-review-form', 'admin-review-submit',
        'admin-review-cancel', 'admin-review-title', 'admin-review-business', 'modal-biz-name',
        'modal-biz-username', 'modal-biz-ssm', 'modal-biz-industry', 'modal-biz-phone',
        'modal-biz-email', 'modal-biz-address', 'modal-biz-inv', 'modal-biz-listings',
        'modal-biz-status', 'modal-biz-avatar', 'modal-cert-link', 'modal-profile-link',
        'modal-biz-submitted', 'modal-biz-review-note', 'profile-approve-form', 'profile-review-actions',
    ].map((id) => [id, element()]));
    elements['modal-biz-review-note'].parts = { p: element() };
    const actions = ['request_changes', 'reject'].map((action) => ({
        ...element(), dataset: { reviewAction: action }, className: 'admin-warning',
        textContent: action === 'reject' ? 'Reject' : 'Request changes', parentElement: elements['profile-review-actions'],
    }));
    elements['profile-review-actions'].parts = Object.fromEntries(actions.map((button) => [
        `[data-review-action="${button.dataset.reviewAction}"]`, button,
    ]));
    const trigger = element();
    const filter = { value: 'reusable' };
    const location = {
        href: 'http://127.0.0.1:8018/admin/inventory?page=2&reusability=reusable#company-list',
        assign() { throw new Error('Profile must not navigate.'); },
        replace() { throw new Error('Profile must not navigate.'); },
        reload() { throw new Error('Profile must not reload.'); },
    };
    window = {
        scrollX: 37, scrollY: 880, location,
        scrollTo(position) { this.scrollX = position.left; this.scrollY = position.top; },
    };
    document = {
        activeElement: trigger,
        getElementById: (id) => elements[id],
        querySelectorAll: () => actions,
        createElement: () => element(),
    };
    const context = vm.createContext({ document, window,
        fetch() { throw new Error('Opening a profile must not send a request.'); },
        history: {
            pushState() { throw new Error('Profile must preserve the URL.'); },
            replaceState() { throw new Error('Profile must preserve the URL.'); },
        },
    });
    vm.runInContext(read('public/js/admin/business-profile.js'), context);
    return { context, document, window, elements, actions, filter, trigger, focusCalls };
}

const company = {
    business_name: 'Demo Packaging', name: 'demo-packaging', email: 'demo@example.test',
    status: 'Pending', inventory_count: 4, listings_count: 3, review_note: 'Check the document',
    submitted_at: '20/12/2026', approve_url: '/admin/business/7/approve',
    request_changes_url: '/admin/business/7/request-changes', reject_url: '/admin/business/7/reject',
    cert_url: '/admin/business/7/documents/certificate', profile_url: '/admin/business/7/documents/profile',
};

const closeHandlers = [...read('resources/views/admin/business-profile-modal.php')
    .matchAll(/<button\b[^>]*onclick="([^"]+)"[^>]*>/g)].map((match) => match[1]);

for (const [index, label] of ['X', 'Back to inventory'].entries()) {
    test(`${label} closes the inline Inventory profile while keeping the URL, filters, scroll and focus`, () => {
        const runtime = profileRuntime();
        const originalUrl = runtime.window.location.href;
        runtime.context.openBusinessModal(company);
        assert.equal(runtime.elements['admin-biz-modal'].open, true);
        assert.equal(closeHandlers.length, 2);

        vm.runInContext(closeHandlers[index], runtime.context);

        assert.equal(runtime.elements['admin-biz-modal'].open, false);
        assert.equal(runtime.window.location.href, originalUrl);
        assert.equal(runtime.filter.value, 'reusable');
        assert.equal(runtime.window.scrollX, 37);
        assert.equal(runtime.window.scrollY, 880);
        assert.equal(runtime.document.activeElement, runtime.trigger);
        assert.equal(runtime.focusCalls[0].preventScroll, true);
    });
}

test('a native dialog close also restores the Inventory viewport', () => {
    const runtime = profileRuntime();
    runtime.context.openBusinessModal(company);
    runtime.elements['admin-biz-modal'].close();
    assert.equal(runtime.window.scrollY, 880);
    assert.equal(runtime.document.activeElement, runtime.trigger);
});

test('reopening another company refreshes its profile, avatar, documents and approval state safely', () => {
    const runtime = profileRuntime();
    runtime.context.openBusinessModal({ ...company, image: '/images/company.png' });
    assert.equal(runtime.elements['modal-biz-avatar'].children[0].src, '/images/company.png');
    assert.equal(runtime.elements['modal-cert-link'].href, company.cert_url);
    assert.equal(runtime.elements['modal-profile-link'].href, company.profile_url);
    assert.equal(runtime.elements['modal-biz-inv'].textContent, '4 items');
    assert.equal(runtime.elements['modal-biz-listings'].textContent, '3 active listings');
    assert.equal(runtime.elements['profile-approve-form'].action, company.approve_url);
    runtime.context.closeBusinessModal();

    runtime.window.scrollY = 1200;
    runtime.context.openBusinessModal({ ...company, business_name: '<img src=x onerror=alert(1)>',
        image: null, approve_url: null, status: 'Approved', review_note: null });
    assert.equal(runtime.elements['modal-biz-name'].textContent, '<img src=x onerror=alert(1)>');
    assert.equal(runtime.elements['modal-biz-avatar'].children[0].textContent, '<I');
    assert.equal(runtime.elements['profile-approve-form'].hidden, true);
    assert.equal(runtime.elements['profile-approve-form'].action, '');
    assert.equal(runtime.elements['modal-biz-review-note'].hidden, true);
    runtime.context.closeBusinessModal();
    assert.equal(runtime.window.scrollY, 1200);
});

test('existing review actions and Cancel keep the underlying company profile open', () => {
    const runtime = profileRuntime();
    runtime.context.openBusinessModal(company);
    const requestChanges = runtime.actions[0];
    requestChanges.events.click();
    assert.equal(runtime.elements['admin-review-form'].action, company.request_changes_url);
    assert.equal(runtime.elements['admin-review-submit'].value, 'request_changes');
    assert.equal(runtime.elements['admin-review-dialog'].open, true);
    runtime.elements['admin-review-cancel'].events.click();
    assert.equal(runtime.elements['admin-review-dialog'].open, false);
    assert.equal(runtime.elements['admin-biz-modal'].open, true);
});

test('other admin pages work without a business profile dialog', () => {
    const navigation = { addEventListener() {} };
    assert.doesNotThrow(() => vm.runInNewContext(read('public/js/admin/workspace.js'), {
        document: {
            getElementById: (id) => ['admin-navigation', 'admin-menu-toggle'].includes(id) ? navigation : null,
            querySelectorAll: () => [], addEventListener() {},
        },
        window: { addEventListener() {} },
    }));
});
