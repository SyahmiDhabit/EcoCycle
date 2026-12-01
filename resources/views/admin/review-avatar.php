<?php $displayName = $person?->business_name ?: ($person?->name ?? 'Company'); ?>
<div class="inventory-company-identity">
    <span class="business-profile-avatar">
        <?php if ($person?->profile_image) { ?>
            <img src="<?= e($person->profile_image_url) ?>" alt="" loading="lazy">
        <?php } else { ?>
            <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($displayName, 0, 2))) ?></span>
        <?php } ?>
    </span>
    <strong><?= e($displayName) ?></strong>
</div>
