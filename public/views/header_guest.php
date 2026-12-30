<?php
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="guest-page auth-page">
<header class="topbar guest-topbar">
    <a class="brand" href="index.php?page=login">
        <span class="brand-mark">NT</span>
        <span class="brand-copy"><strong>Naval Transport</strong><small>Management System</small></span>
    </a>
</header>
<main class="guest-content">
    <?php if ($flashMessage): ?><div class="notice notice-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div><?php endif; ?>
