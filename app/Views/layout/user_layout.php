<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistem Pendukung Keputusan pemilihan kafe di Kecamatan Medan Timur dengan algoritma Dijkstra.">
    <title><?= esc($title ?? 'SPK Kafe Medan Timur') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="<?= base_url('css/kafe-app.css') ?>">
</head>
<body class="public-body">
<?php $path = trim(service('uri')->getPath(), '/'); ?>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= base_url('/') ?>">
            <span class="brand-mark">K</span>
            <span>
                <strong>Kafe Medan Timur</strong>
                <small>Rekomendasi berbasis rute</small>
            </span>
        </a>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a class="<?= $path === '' ? 'active' : '' ?>" href="<?= base_url('/') ?>">Dashboard</a>
            <a class="<?= $path === 'daftar-menu' ? 'active' : '' ?>" href="<?= base_url('daftar-menu') ?>">Daftar Menu</a>
            <a class="<?= $path === 'peta-kafe' ? 'active' : '' ?>" href="<?= base_url('peta-kafe') ?>">Peta Kafe</a>
            <a class="<?= $path === 'kafe-terdekat' ? 'active' : '' ?>" href="<?= base_url('kafe-terdekat') ?>">Kafe Terdekat</a>
        </nav>
        <a class="header-login" href="<?= base_url('login') ?>">Login Admin</a>
    </div>
</header>

<main>
    <?= $this->renderSection('content') ?>
</main>

<footer class="site-footer">
    <div>
        <strong>SPK Pemilihan Kafe Medan Timur</strong>
        <span>Data ulasan Gojek/GoFood · Graf jalan OpenStreetMap · Algoritma Dijkstra</span>
    </div>
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
