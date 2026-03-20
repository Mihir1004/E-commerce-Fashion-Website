<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_admin();
$adminTitle = $adminTitle ?? 'Admin Dashboard';
$user = admin_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($adminTitle) ?> | <?= e(setting('site_name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/main.css') ?>?v=<?= e(APP_VERSION) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" data-admin-sidebar>
        <div class="admin-sidebar__brand">
            <span class="admin-pill">SHESH FOREVER CMS</span>
            <h1>SHESH FOREVER Admin</h1>
            <p>A minimal admin for hero slides, catalog, blog content, FAQs, offers, and order follow-up.</p>
        </div>
        <div class="admin-sidebar__profile">
            <strong><?= e($user['name'] ?? 'Administrator') ?></strong>
            <span><?= e($user['email'] ?? 'admin@idaho-o.com') ?></span>
        </div>
        <nav class="admin-sidebar__nav">
            <?php foreach (admin_nav_items() as $href => $label): ?>
                <a href="<?= url('admin/' . $href) ?>" class="<?= admin_is_active($href) ? 'is-active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar__footer">
            <a class="admin-sidebar__utility" href="<?= url() ?>" target="_blank" rel="noreferrer">Open Storefront</a>
            <a class="admin-sidebar__utility admin-sidebar__utility--logout" href="<?= url('admin/logout.php') ?>">Sign Out</a>
        </div>
    </aside>
    <button class="admin-sidebar-backdrop" type="button" data-admin-nav-close aria-label="Close admin navigation"></button>
    <main class="admin-main">
        <header class="admin-topbar">
            <button class="admin-nav-toggle" type="button" data-admin-nav-toggle aria-label="Open admin navigation">
                <span></span><span></span><span></span>
            </button>
            <div class="admin-topbar__title">
                <span class="admin-topbar__eyebrow">Admin Workspace</span>
                <strong><?= e($adminTitle) ?></strong>
            </div>
            <a class="admin-topbar__link" href="<?= url() ?>" target="_blank" rel="noreferrer">View Site</a>
        </header>
