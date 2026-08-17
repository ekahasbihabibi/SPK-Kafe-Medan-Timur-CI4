<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Administrator · Kafe Medan Timur</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/kafe-app.css') ?>">
</head>
<body class="login-body">
<main class="login-shell">
    <section class="login-intro">
        <a class="brand login-brand" href="<?= base_url('/') ?>">
            <span class="brand-mark">K</span>
            <span>
                <strong>Kafe Medan Timur</strong>
                <small>Sistem Pendukung Keputusan</small>
            </span>
        </a>
        <div>
            <span class="eyebrow">Panel administrator</span>
            <h1>Kelola data kafe dan jaga rekomendasi tetap akurat.</h1>
            <p>Perbarui rating, ulasan, lokasi, serta status publikasi dari satu panel.</p>
        </div>
        <a href="<?= base_url('/') ?>">← Kembali ke website</a>
    </section>
    <section class="login-form-panel">
        <form action="<?= base_url('login/process') ?>" method="post" class="login-form">
            <div>
                <span class="eyebrow">Masuk ke sistem</span>
                <h2>Login Administrator</h2>
                <p>Gunakan akun administrator yang tersedia pada database.</p>
            </div>
            <?php if (session('error')): ?>
                <div class="alert error"><?= esc(session('error')) ?></div>
            <?php endif ?>
            <label>
                Username
                <input type="text" name="username" value="<?= esc(old('username')) ?>" autocomplete="username" required autofocus>
            </label>
            <label>
                Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button class="button primary full" type="submit">Masuk ke Dashboard</button>
            <small class="login-note">Akun awal instalasi: admin / admin12345</small>
        </form>
    </section>
</main>
</body>
</html>
