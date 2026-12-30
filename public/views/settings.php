<?php
$profile = currentUser();
$roleLabels = [
    'administrator' => 'System Administrator',
    'transport_officer' => 'Transport Officer',
    'requesting_user' => 'Requesting User',
    'transport_assistant' => 'Transport Assistant',
];
?>
<section class="settings-grid">
    <article class="panel profile-card">
        <div class="profile-card-heading">
            <span class="profile-large-avatar"><?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?></span>
            <div><p class="eyebrow">ACCOUNT PROFILE</p><h2><?= e($profile['full_name']) ?></h2><span class="role-label"><?= e($roleLabels[$profile['role']] ?? $profile['role']) ?></span></div>
        </div>
        <dl class="settings-details">
            <div><dt>Full name</dt><dd><?= e($profile['full_name']) ?></dd></div>
            <div><dt>Username</dt><dd><?= e($profile['username']) ?></dd></div>
            <div><dt>Role</dt><dd><?= e($roleLabels[$profile['role']] ?? $profile['role']) ?></dd></div>
            <div><dt>Assistant record</dt><dd><?= $profile['assistant_id'] ? 'Linked to assistant #' . (int) $profile['assistant_id'] : 'Not applicable' ?></dd></div>
        </dl>
    </article>
    <article class="panel system-info-card">
        <p class="eyebrow">APPLICATION</p>
        <h2>System information</h2>
        <p class="muted">This prototype uses local sample data for project development and demonstration.</p>
        <div class="system-info-row"><span>Application</span><strong><?= e($config['app_name']) ?></strong></div>
        <div class="system-info-row"><span>Local time zone</span><strong><?= e(date_default_timezone_get()) ?></strong></div>
        <div class="system-info-row"><span>Tracking mode</span><strong>No GPS integration</strong></div>
    </article>
</section>
