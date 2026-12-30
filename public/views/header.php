<?php
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$activePage = $page;
if ($page === 'assign') {
    $activePage = 'assignments';
}
$roleLabels = [
    'administrator' => 'System Administrator',
    'transport_officer' => 'Transport Officer',
    'requesting_user' => 'Requesting User',
    'transport_assistant' => 'Transport Assistant',
];
$roleLabel = $roleLabels[currentUser()['role']] ?? currentUser()['role'];
$userInitial = strtoupper(substr(currentUser()['full_name'], 0, 1));
$notificationCount = 0;

if (hasRole(['administrator', 'transport_officer'])) {
    $notificationCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM bookings WHERE status IN ('submitted', 'under_review')"
    )->fetchColumn();
} elseif (currentUser()['role'] === 'transport_assistant' && currentUser()['assistant_id']) {
    $notificationStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM assignments a JOIN bookings b ON b.id = a.booking_id
         WHERE a.assistant_id = :assistant_id AND b.status IN ('assigned', 'in_progress')"
    );
    $notificationStatement->execute(['assistant_id' => currentUser()['assistant_id']]);
    $notificationCount = (int) $notificationStatement->fetchColumn();
}

$notificationPage = 'requests';
if (currentUser()['role'] === 'transport_assistant') {
    $notificationPage = 'trips';
}

$notificationLabel = (string) $notificationCount;
if ($notificationCount > 99) {
    $notificationLabel = '99+';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071426">
    <title><?= e($title) ?> · <?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="app-page">
<header class="topbar">
    <div class="topbar-brand-area">
        <button class="sidebar-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
            <?= icon('menu') ?>
        </button>
        <a class="brand" href="index.php?page=dashboard" aria-label="Naval Transport Management dashboard">
            <span class="brand-mark">NT</span>
            <span class="brand-copy">
                <strong>Naval Transport</strong>
                <small>Management System</small>
            </span>
        </a>
    </div>

    <div class="topbar-tools">
        <?php if ($notificationCount > 0): ?>
            <a class="notification-link" href="index.php?page=<?= e($notificationPage) ?>" aria-label="<?= $notificationCount ?> items need attention">
                <?= icon('bell') ?>
                <span class="notification-count"><?= e($notificationLabel) ?></span>
            </a>
        <?php else: ?>
            <span class="notification-link is-quiet" aria-label="No pending notifications">
                <?= icon('bell') ?>
            </span>
        <?php endif; ?>

        <div class="topbar-date">
            <span><?= e(date('D, d M Y')) ?></span>
            <strong id="live-clock"><?= e(date('H:i')) ?></strong>
        </div>

        <details class="profile-menu">
            <summary aria-label="Open user menu">
                <span class="account-avatar"><?= e($userInitial) ?></span>
                <span class="profile-copy">
                    <strong><?= e(currentUser()['full_name']) ?></strong>
                    <small><?= e($roleLabel) ?></small>
                </span>
                <span class="profile-chevron">⌄</span>
            </summary>
            <div class="profile-dropdown">
                <div class="dropdown-identity">
                    <span class="account-avatar"><?= e($userInitial) ?></span>
                    <span><strong><?= e(currentUser()['full_name']) ?></strong><small><?= e($roleLabel) ?></small></span>
                </div>
                <a href="index.php?page=settings"><?= icon('settings') ?> Account settings</a>
                <?php if (hasRole(['administrator'])): ?>
                    <a href="index.php?page=audit-logs"><?= icon('audit') ?> Audit logs</a>
                <?php endif; ?>
                <a class="dropdown-signout" href="index.php?page=logout">Sign out</a>
            </div>
        </details>
    </div>
</header>

<div class="app-shell">
    <div class="sidebar-backdrop" hidden></div>
    <nav class="sidebar" id="main-navigation" aria-label="Main navigation">
        <p class="nav-caption">Operations</p>
        <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php?page=dashboard"><?= icon('dashboard') ?><span>Dashboard</span></a>
        <a class="nav-link <?= in_array($activePage, ['requests', 'new-request'], true) ? 'active' : '' ?>" href="index.php?page=requests"><?= icon('booking') ?><span>Booking management</span></a>
        <?php if (hasRole(['requesting_user', 'administrator'])): ?>
            <a class="nav-link nav-link-create <?= $activePage === 'new-request' ? 'active' : '' ?>" href="index.php?page=new-request"><?= icon('plus') ?><span>New request</span></a>
        <?php endif; ?>

        <?php if (hasRole(['administrator', 'transport_officer'])): ?>
            <p class="nav-caption nav-caption-spaced">Fleet</p>
            <a class="nav-link <?= $activePage === 'vehicles' ? 'active' : '' ?>" href="index.php?page=vehicles"><?= icon('vehicle') ?><span>Vehicle management</span></a>
            <a class="nav-link <?= $activePage === 'assistants' ? 'active' : '' ?>" href="index.php?page=assistants"><?= icon('people') ?><span>Transport Assistants</span></a>
            <a class="nav-link <?= $activePage === 'assignments' ? 'active' : '' ?>" href="index.php?page=assignments"><?= icon('trip') ?><span>Vehicle assignments</span></a>
            <a class="nav-link <?= $activePage === 'maintenance' ? 'active' : '' ?>" href="index.php?page=maintenance"><?= icon('maintenance') ?><span>Maintenance</span></a>
            <a class="nav-link <?= $activePage === 'reports' ? 'active' : '' ?>" href="index.php?page=reports"><?= icon('report') ?><span>Reports &amp; analytics</span></a>
        <?php endif; ?>

        <?php if (hasRole(['administrator', 'transport_officer', 'transport_assistant'])): ?>
            <p class="nav-caption nav-caption-spaced">Journeys</p>
            <a class="nav-link <?= $activePage === 'trips' ? 'active' : '' ?>" href="index.php?page=trips"><?= icon('trip') ?><span>Trips &amp; mileage</span></a>
        <?php endif; ?>

        <?php if (hasRole(['administrator'])): ?>
            <p class="nav-caption nav-caption-spaced">Administration</p>
            <a class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>" href="index.php?page=users"><?= icon('people') ?><span>User management</span></a>
            <a class="nav-link <?= $activePage === 'audit-logs' ? 'active' : '' ?>" href="index.php?page=audit-logs"><?= icon('audit') ?><span>Audit logs</span></a>
        <?php endif; ?>

        <a class="nav-link nav-settings <?= $activePage === 'settings' ? 'active' : '' ?>" href="index.php?page=settings"><?= icon('settings') ?><span>Account settings</span></a>
        <div class="sidebar-footer">
            <span class="secure-indicator"></span>
            <span><strong>Local installation</strong><small>Connected database</small></span>
        </div>
    </nav>

    <main class="content" id="main-content">
        <div class="page-heading">
            <div>
                <p class="breadcrumb"><span>Operations</span><span class="breadcrumb-separator">/</span><?= e($title) ?></p>
                <h1><?= e($title) ?></h1>
            </div>
            <p class="page-heading-date"><?= icon('calendar') ?> <?= e(date('l, d F Y')) ?></p>
        </div>
        <?php if ($flashMessage): ?>
            <div class="notice notice-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
        <?php endif; ?>
