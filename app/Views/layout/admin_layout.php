<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Administrator Kafe') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/kafe-app.css') ?>">
</head>
<body class="admin-body">
<?php $path = trim(service('uri')->getPath(), '/'); ?>
<aside class="admin-sidebar">
    <a class="admin-brand" href="<?= base_url('dashboard') ?>">
        <span class="brand-mark">K</span>
        <span>
            <strong>Kafe Medan Timur</strong>
            <small>Panel administrator</small>
        </span>
    </a>
    <nav class="admin-nav">
        <a class="<?= $path === 'dashboard' ? 'active' : '' ?>" href="<?= base_url('dashboard') ?>">
            <span>⌂</span> Dashboard
        </a>
        <a class="<?= $path === 'kafe' ? 'active' : '' ?>" href="<?= base_url('kafe') ?>">
            <span>☕</span> Data Kafe
        </a>
        <a class="<?= $path === 'menu-kafe' ? 'active' : '' ?>" href="<?= base_url('menu-kafe') ?>">
            <span>☷</span> Menu Kafe
        </a>
        <a class="<?= $path === 'koordinat' ? 'active' : '' ?>" href="<?= base_url('koordinat') ?>">
            <span>⌖</span> Koordinat
        </a>
        <a class="<?= $path === 'admin' ? 'active' : '' ?>" href="<?= base_url('admin') ?>">
            <span>♙</span> Administrator
        </a>
        <a href="<?= base_url('/') ?>" target="_blank">
            <span>↗</span> Lihat Website
        </a>
    </nav>
    <div class="admin-profile">
        <span class="avatar"><?= esc(strtoupper(substr((string) session('username'), 0, 1))) ?></span>
        <div>
            <strong><?= esc(session('username') ?? 'Admin') ?></strong>
            <small>Administrator</small>
        </div>
    </div>
    <a class="logout-link" href="<?= base_url('logout') ?>" onclick="return confirm('Keluar dari panel administrator?')">Keluar</a>
</aside>

<main class="admin-main">
    <?= $this->renderSection('content') ?>
</main>

<?= $this->renderSection('scripts') ?>
</body>
</html>
