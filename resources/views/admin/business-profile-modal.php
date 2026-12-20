<dialog class="admin-review-dialog" id="admin-review-dialog" aria-labelledby="admin-review-title" aria-describedby="admin-review-business">
    <h2 id="admin-review-title"></h2>
    <p id="admin-review-business"></p>
    <form id="admin-review-form" method="POST">
        <?= csrf_field() ?>
        <label for="admin-review-note">Reason or remarks</label>
        <textarea id="admin-review-note" name="review_note" rows="4" maxlength="1000" required autofocus></textarea>
        <div class="application-decision-buttons">
            <button class="admin-outline" type="button" id="admin-review-cancel">Cancel</button>
            <button type="submit" name="action_type" id="admin-review-submit"></button>
        </div>
    </form>
</dialog>

<!-- Full Business Profile Modal for Admin -->
<dialog class="admin-modal-dialog" id="admin-biz-modal" aria-labelledby="modal-admin-title">
    <div class="admin-modal-header">
        <h3 id="modal-admin-title">Company Profile Details</h3>
        <button type="button" class="admin-modal-close" onclick="closeBusinessModal()" aria-label="Close">&times;</button>
    </div>
    <div class="admin-modal-body">
        <div style="display:flex;align-items:center;gap:16px;padding-bottom:14px;border-bottom:1px solid var(--line);">
            <div id="modal-biz-avatar" class="business-profile-avatar" style="width:64px;height:64px;">
                <span id="modal-biz-initials" style="font-size:22px;">EC</span>
            </div>
            <div>
                <h2 id="modal-biz-name" style="margin:0 0 3px;font-size:18px;color:var(--admin-profile-heading,#123321);">Company Name</h2>
                <span id="modal-biz-status" class="application-status status-approved">Approved</span>
                <span id="modal-biz-username" style="margin-left:8px;font-size:12px;color:var(--muted);">@username</span>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;background:var(--admin-profile-surface,#fbfdfa);border:1px solid var(--admin-profile-border,#e1e9df);border-radius:8px;padding:14px 16px;">
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">SSM Number</small>
                <span id="modal-biz-ssm" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Industry</small>
                <span id="modal-biz-industry" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Phone</small>
                <span id="modal-biz-phone" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Email</small>
                <span id="modal-biz-email" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div style="grid-column:1 / -1;">
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Registered Address</small>
                <span id="modal-biz-address" style="font-size:12px;color:var(--admin-profile-text,#183624);">-</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Inventory Stock</small>
                <span id="modal-biz-inv" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">0 items</span>
            </div>
            <div>
                <small style="display:block;font-size:10px;text-transform:uppercase;color:var(--muted);font-weight:700;">Marketplace Listings</small>
                <span id="modal-biz-listings" style="font-size:12px;font-weight:600;color:var(--admin-profile-text,#183624);">0 listings</span>
            </div>
        </div>

        <div>
            <strong>Submitted Date</strong>
            <div id="modal-biz-submitted"></div>
        </div>
        <div class="review-note" id="modal-biz-review-note" hidden>
            <strong>Review note</strong>
            <p></p>
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <strong style="font-size:12px;color:var(--admin-profile-heading,#123321);">Submitted SSM Documentation</strong>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a id="modal-cert-link" href="#" target="_blank" rel="noopener" class="admin-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;font-size:11px;padding:6px 12px;">
                    <span>SSM registration certificate</span>
                </a>
                <a id="modal-profile-link" href="#" target="_blank" rel="noopener" class="admin-outline" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;font-size:11px;padding:6px 12px;">
                    <span>SSM company profile</span>
                </a>
            </div>
        </div>
    </div>
    <div class="admin-modal-footer">
        <form id="profile-approve-form" method="POST" hidden>
            <?= csrf_field() ?>
            <button type="submit" class="admin-primary">Approve business</button>
        </form>
        <div class="application-decision-buttons" id="profile-review-actions">
            <button type="button" class="admin-warning" data-review-url="" data-review-action="request_changes">Request changes</button>
            <button type="button" class="admin-danger" data-review-url="" data-review-action="reject">Reject</button>
        </div>
        <button type="button" class="admin-outline" onclick="closeBusinessModal()"><?= e($businessProfileCloseLabel ?? 'Close') ?></button>
    </div>
</dialog>

<script src="/js/admin/business-profile.js?v=<?= filemtime(public_path('js/admin/business-profile.js')) ?>"></script>
