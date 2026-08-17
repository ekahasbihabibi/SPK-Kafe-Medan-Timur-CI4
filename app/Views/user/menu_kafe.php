<?= $this->extend('layout/user_layout') ?>
<?= $this->section('content') ?>

<?php
$filteredTotal = $pager ? (int) $pager->getTotal() : count($menus);
$hasFilters = $filters['q'] !== ''
    || $filters['cafe_code'] !== ''
    || $filters['category'] !== ''
    || $filters['max_price'] > 0;
?>

<section class="page-section public-menu-heading">
    <div>
        <span class="eyebrow">Snapshot hasil scraping</span>
        <h1>Daftar Menu Kafe</h1>
        <p>
            Menu ditampilkan dari database lokal sistem. Halaman ini tidak mengambil ulang data dari GoFood saat dibuka,
            sehingga pengguna tetap dapat melihat menu tanpa request langsung ke sumber eksternal.
        </p>
    </div>
    <div class="menu-database-badge">
        <span class="menu-db-icon">DB</span>
        <div>
            <strong>Database lokal</strong>
            <small><?= number_format($totalMenus, 0, ',', '.') ?> menu tersimpan</small>
        </div>
    </div>
</section>

<?php if (!empty($selectedCafeRecommendation)): ?>
<section class="page-section selected-cheapest-recommendation">
    <div>
        <span class="eyebrow">Rekomendasi langsung <?= esc($filters['cafe_code']) ?></span>
        <h2>Menu termurah: <?= esc($selectedCafeRecommendation['menu_name']) ?></h2>
        <p><?= esc($selectedCafeRecommendation['cafe_name']) ?> · <?= esc($selectedCafeRecommendation['category'] ?: 'Menu') ?></p>
    </div>
    <strong>Rp<?= number_format((int) $selectedCafeRecommendation['price'], 0, ',', '.') ?></strong>
</section>
<?php endif ?>

<section class="page-section stats-grid public-menu-stats" aria-label="Ringkasan menu">
    <article class="stat-card">
        <span>Total menu</span>
        <strong><?= number_format($totalMenus, 0, ',', '.') ?></strong>
        <small>hasil scraping tersimpan</small>
    </article>
    <article class="stat-card accent">
        <span>Kafe memiliki menu</span>
        <strong><?= number_format($totalCafeMenus, 0, ',', '.') ?></strong>
        <small>kafe dipublikasikan</small>
    </article>
    <article class="stat-card">
        <span>Harga terendah</span>
        <strong><?= $minimumPrice > 0 ? 'Rp' . number_format($minimumPrice, 0, ',', '.') : '—' ?></strong>
        <small>dari menu tersimpan</small>
    </article>
    <article class="stat-card">
        <span>Harga tertinggi</span>
        <strong><?= $maximumPrice > 0 ? 'Rp' . number_format($maximumPrice, 0, ',', '.') : '—' ?></strong>
        <small>dari menu tersimpan</small>
    </article>
</section>

<section class="page-section admin-card public-menu-filter-card">
    <div class="section-heading compact">
        <div>
            <span class="eyebrow">Pencarian menu</span>
            <h2>Filter daftar menu</h2>
        </div>
        <?php if ($hasFilters): ?>
            <a href="<?= base_url('daftar-menu') ?>">Reset filter</a>
        <?php endif ?>
    </div>

    <form class="public-menu-filter" action="<?= base_url('daftar-menu') ?>" method="get">
        <label class="menu-search-field">
            Cari menu
            <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Contoh: kopi, nasi, ayam, latte">
        </label>
        <label>
            Kafe
            <select name="cafe_code">
                <option value="">Semua kafe</option>
                <?php foreach ($cafes as $cafe): ?>
                    <option value="<?= esc($cafe['code']) ?>" <?= $filters['cafe_code'] === $cafe['code'] ? 'selected' : '' ?>>
                        <?= esc($cafe['code']) ?> · <?= esc($cafe['name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        <label>
            Kategori menu
            <select name="category">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= esc($category) ?>" <?= $filters['category'] === $category ? 'selected' : '' ?>>
                        <?= esc($category) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        <label>
            Harga maksimum
            <input type="number" name="max_price" min="0" step="1000" value="<?= $filters['max_price'] > 0 ? esc((string) $filters['max_price']) : '' ?>" placeholder="Contoh: 30000">
        </label>
        <button class="button primary" type="submit">Tampilkan Menu</button>
    </form>
</section>

<section class="page-section public-menu-results">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Data menu untuk pengguna</span>
            <h2><?= number_format($filteredTotal, 0, ',', '.') ?> menu ditemukan</h2>
        </div>
        <span class="local-data-note">Dibaca dari tabel <code>cafe_menus</code></span>
    </div>

    <?php if (!$menuDatabaseAvailable): ?>
        <div class="menu-empty-state error-state">
            <strong>Database menu belum siap.</strong>
            <p>Jalankan migration/database SQL project agar tabel <code>cafe_menus</code> tersedia.</p>
        </div>
    <?php elseif ($menus === []): ?>
        <div class="menu-empty-state">
            <strong>Menu tidak ditemukan.</strong>
            <p>Coba ubah kata pencarian atau longgarkan filter kafe, kategori, dan harga.</p>
            <a class="button ghost" href="<?= base_url('daftar-menu') ?>">Tampilkan semua menu</a>
        </div>
    <?php else: ?>
        <div class="public-menu-grid">
            <?php foreach ($menus as $menu): ?>
                <article class="public-menu-card">
                    <div class="public-menu-card-head">
                        <span class="cafe-code"><?= esc($menu['cafe_code']) ?></span>
                        <span class="menu-price">Rp<?= number_format((int) $menu['price'], 0, ',', '.') ?></span>
                    </div>
                    <div class="public-menu-card-body">
                        <span class="menu-category"><?= esc($menu['category'] ?: 'Menu lainnya') ?></span>
                        <h3><?= esc($menu['menu_name']) ?></h3>
                        <?php if (!empty($menu['description'])): ?>
                            <p><?= esc($menu['description']) ?></p>
                        <?php endif ?>
                    </div>
                    <footer>
                        <span><?= esc($menu['cafe_name']) ?></span>
                        <a href="<?= base_url('kafe-terdekat') ?>">Cari rute →</a>
                    </footer>
                </article>
            <?php endforeach ?>
        </div>

        <?php if ($pager): ?>
            <div class="pagination-wrapper public-menu-pagination"><?= $pager->links() ?></div>
        <?php endif ?>
    <?php endif ?>
</section>

<?= $this->endSection() ?>
