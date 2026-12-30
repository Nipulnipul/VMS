<?php
require __DIR__ . '/../../app/helpers.php';
$_SESSION = [];
$config = ['app_name'=>'Naval Transport Management System'];
$title = 'First administrator setup';
$root = __DIR__ . '/preview';
@mkdir($root . '/assets', 0777, true);
copy(__DIR__ . '/../../public/assets/style.css', $root . '/assets/style.css');
ob_start();
include __DIR__ . '/../../public/views/header_guest.php';
include __DIR__ . '/../../public/views/setup.php';
include __DIR__ . '/../../public/views/footer_guest.php';
$html = ob_get_clean();
$html = str_replace('<main class="guest-content">', '<main class="guest-content"><p style="font-size:12px;color:#677487;margin:0 0 12px">Interface preview · no account information entered</p>', $html);
file_put_contents($root . '/setup.html', $html);
$readme = file_get_contents(__DIR__ . '/../../README.md');
file_put_contents($root . '/setup-notes.html', '<!doctype html><html><head><meta charset="utf-8"><title>Project setup notes</title><link rel="stylesheet" href="assets/style.css"></head><body class="guest-page"><main class="guest-content"><section class="panel"><p class="eyebrow">PROJECT DOCUMENTATION</p><h1>Local setup with XAMPP</h1><pre style="white-space:pre-wrap;font:15px/1.7 Calibri,Arial,sans-serif">' . e(implode("\n", array_slice(explode("\n", $readme), 13, 8))) . '</pre><p class="muted">Excerpt from the repository README.</p></section></main></body></html>');
