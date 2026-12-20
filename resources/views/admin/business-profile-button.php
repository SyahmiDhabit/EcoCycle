<?php

use App\Services\MalaysiaTimeFormatter;

$businessProfileData = [
    'id' => $business->id,
    'business_name' => $business->business_name,
    'name' => $business->name,
    'email' => $business->email,
    'phone' => $business->business_phone,
    'registration_no' => $business->business_registration_number,
    'industry' => $business->industry,
    'address' => implode(', ', array_filter([$business->registered_address, $business->postcode, $business->city, $business->state])),
    'city' => $business->city,
    'state' => $business->state,
    'status' => ucfirst($business->account_status),
    'image' => $business->profile_image_url,
    'inventory_count' => $business->inventory_items_count ?? 0,
    'listings_count' => $business->marketplace_listings_count ?? 0,
    'review_note' => $business->review_note,
    'submitted_at' => MalaysiaTimeFormatter::dateTime($business->created_at),
    'approve_url' => $business->account_status !== 'approved' ? route('admin.business.approve', $business) : null,
    'request_changes_url' => route('admin.business.request-changes', $business),
    'reject_url' => route('admin.business.reject', $business),
    'cert_url' => route('admin.business.document', [$business, 'certificate']),
    'profile_url' => route('admin.business.document', [$business, 'profile']),
];
?>
<button type="button" class="<?= e($businessProfileButtonClass ?? 'btn-view-biz-profile') ?>" onclick='openBusinessModal(<?= json_encode($businessProfileData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
    View Profile
</button>
