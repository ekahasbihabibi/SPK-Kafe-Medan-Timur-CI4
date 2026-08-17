<?= $this->extend('layout/user_layout') ?>
<?= $this->section('content') ?>

<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">Sistem Pendukung Keputusan</span>
        <h1>Temukan kafe yang sesuai, lalu pilih rute terpendeknya.</h1>
        <p>
            Saring alternatif berdasarkan rating, harga representatif, kategori, dan ketersediaan pembayaran digital.
            Kandidat yang lolos filter kemudian dihitung menggunakan algoritma Dijkstra pada jaringan jalan.
        </p>
        <div class="hero-actions">
            <a class="button primary" href="<?= base_url('kafe-terdekat') ?>">Cari Kafe Terdekat</a>
            <a class="button ghost" href="<?= base_url('peta-kafe') ?>">Lihat Peta Kafe</a>
        </div>
    </div>
    <div class="hero-method">
        <span class="method-number">01</span>
        <strong>Saring kandidat</strong>
        <p>Rating, harga, kategori, dan pembayaran digital menentukan alternatif yang memenuhi kebutuhan pengguna.</p>
        <span class="method-line"></span>
        <span class="method-number">02</span>
        <strong>Hitung Dijkstra</strong>
        <p>Dijkstra membandingkan rute pada graf dan memilih total jarak terkecil.</p>
    </div>
</section>

<section class="page-section stats-grid" aria-label="Ringkasan data">
    <article class="stat-card">
        <span>Data dipublikasikan</span>
        <strong><?= number_format($total, 0, ',', '.') ?></strong>
        <small>kafe aktif</small>
    </article>
    <article class="stat-card accent">
        <span>Rating rata-rata</span>
        <strong><?= number_format($averageRating, 2, ',', '.') ?></strong>
        <small>rating GoFood</small>
    </article>
    <article class="stat-card">
        <span>Harga representatif</span>
        <strong>Rp<?= number_format($averagePrice, 0, ',', '.') ?></strong>
        <small>rata-rata alternatif</small>
    </article>
    <article class="stat-card">
        <span>Pembayaran digital</span>
        <strong><?= number_format($digitalAvailable, 0, ',', '.') ?></strong>
        <small>kafe terverifikasi tersedia</small>
    </article>
</section>

<?php
$restaurantCount = 0;
$cafeCount = 0;
$coffeeShopCount = 0;
$digitalYes = 0;
$digitalNo = 0;
$digitalUnknown = 0;

foreach ($cafes as $cafe) {
    $digital = $cafe['digital_payment'] ?? null;
    if ($digital === null || $digital === '') {
        $digitalUnknown++;
    } elseif ((int) $digital === 1) {
        $digitalYes++;
    } else {
        $digitalNo++;
    }

    $category = strtolower(trim((string) ($cafe['category'] ?? '')));
    if (str_contains($category, 'coffee shop') || str_contains($category, 'coffee') || str_contains($category, 'kopi')) {
        $coffeeShopCount++;
    } elseif (str_contains($category, 'restaurant') || str_contains($category, 'resto')) {
        $restaurantCount++;
    } else {
        $cafeCount++;
    }
}
?>

<section class="page-section dashboard-insight-grid">
    <article class="admin-card dashboard-mini-card">
        <div class="section-heading compact">
            <div>
                <span class="eyebrow">Klasifikasi alternatif</span>
                <h2>Klasifikasi Usaha</h2>
            </div>
        </div>
        <div class="classification-list">
            <div>
                <img class="classification-pin" src="<?= base_url('images/pin-restaurant.png') ?>" alt="">
                <span>Restaurant</span>
                <strong><?= number_format($restaurantCount, 0, ',', '.') ?></strong>
            </div>
            <div>
                <img class="classification-pin" src="<?= base_url('images/pin-cafe.png') ?>" alt="">
                <span>Cafe</span>
                <strong><?= number_format($cafeCount, 0, ',', '.') ?></strong>
            </div>
            <div>
                <img class="classification-pin" src="<?= base_url('images/pin-coffee-shop.png') ?>" alt="">
                <span>Coffee Shop</span>
                <strong><?= number_format($coffeeShopCount, 0, ',', '.') ?></strong>
            </div>
        </div>
    </article>

    <article class="admin-card dashboard-mini-card">
        <div class="section-heading compact">
            <div>
                <span class="eyebrow">Kriteria biner</span>
                <h2>Statistik Pembayaran Digital</h2>
            </div>
        </div>
        <div class="payment-stat-list">
            <div class="payment-stat-row available">
                <span>✓ Tersedia pembayaran digital</span>
                <strong><?= number_format($digitalYes, 0, ',', '.') ?> Kafe</strong>
            </div>
            <div class="payment-stat-row unavailable">
                <span>× Tidak tersedia</span>
                <strong><?= number_format($digitalNo, 0, ',', '.') ?> Kafe</strong>
            </div>
            <?php if ($digitalUnknown > 0): ?>
                <div class="payment-stat-row unknown">
                    <span>• Belum diverifikasi</span>
                    <strong><?= number_format($digitalUnknown, 0, ',', '.') ?> Kafe</strong>
                </div>
            <?php endif ?>
        </div>
        <p class="dashboard-note">Nilai 1 = tersedia, 0 = tidak tersedia. Data yang belum diverifikasi tidak dipaksa menjadi 0.</p>
    </article>
</section>

<section class="page-section decision-panel">
    <div>
        <span class="eyebrow">Mulai pencarian</span>
        <h2>Atur kriteria rekomendasi</h2>
        <p>Filter digunakan sebelum perhitungan jarak. Dijkstra tetap bekerja khusus pada bobot jarak jaringan jalan.</p>
    </div>
    <form id="dashboardFilter" class="quick-filter">
        <label>
            Rating minimum
            <select name="min_rating">
                <option value="">Semua rating</option>
                <option value="4">4,0</option>
                <option value="4.5">4,5</option>
                <option value="4.7">4,7</option>
                <option value="4.8">4,8</option>
            </select>
        </label>
        <label>
            Harga maksimum
            <input type="number" name="max_price" min="0" step="1000" placeholder="Contoh: 25000">
        </label>
        <label>
            Pembayaran digital
            <select name="digital_payment">
                <option value="">Tidak dibatasi</option>
                <option value="1">Tersedia</option>
                <option value="0">Tidak tersedia</option>
            </select>
        </label>
        <label>
            Kategori
            <select name="category">
                <option value="">Semua kategori</option>
                <?php foreach (array_keys($categories) as $category): ?>
                    <option value="<?= esc($category) ?>"><?= esc($category) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button class="button primary" type="submit">Lanjutkan ke Peta</button>
    </form>
</section>

<section class="page-section">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Alternatif penelitian</span>
            <h2>Kafe yang tersedia</h2>
        </div>
        <a href="<?= base_url('peta-kafe') ?>">Lihat seluruh lokasi →</a>
    </div>
    <div class="cafe-grid">
        <?php foreach ($cafes as $cafe): ?>
            <article class="cafe-card">
                <div class="cafe-card-top">
                    <span class="cafe-code"><?= esc($cafe['code']) ?></span>
                    <span class="rating">★ <?= ($cafe['rating'] ?? null) === null ? '—' : number_format((float) $cafe['rating'], 1, ',', '.') ?></span>
                </div>
                <div>
                    <span class="category-pill"><?= esc($cafe['category']) ?></span>
                    <h3><?= esc($cafe['name']) ?></h3>
                    <p class="address"><?= esc($cafe['address']) ?></p>
                </div>
                <div class="cafe-decision-facts">
                    <div>
                        <span>Harga representatif</span>
                        <strong><?= ($cafe['representative_price'] ?? null) === null ? '—' : 'Rp' . number_format((int) $cafe['representative_price'], 0, ',', '.') ?></strong>
                        <?php if (!empty($cafe['price_menu'] ?? null)): ?><small><?= esc($cafe['price_menu'] ?? '') ?></small><?php endif ?>
                    </div>
                    <div>
                        <span>Pembayaran digital</span>
                        <?php if (($cafe['digital_payment'] ?? null) === null): ?>
                            <strong>Belum diverifikasi</strong>
                        <?php elseif ((int) $cafe['digital_payment'] === 1): ?>
                            <strong>✓ Tersedia</strong>
                        <?php else: ?>
                            <strong>× Tidak tersedia</strong>
                        <?php endif ?>
                    </div>
                </div>
                <?php if (!empty($cafe['cheapest_menu'])): ?>
                    <div class="cheapest-menu-highlight">
                        <span>Rekomendasi menu termurah</span>
                        <strong><?= esc($cafe['cheapest_menu']['menu_name']) ?></strong>
                        <small>Rp<?= number_format((int) $cafe['cheapest_menu']['price'], 0, ',', '.') ?></small>
                    </div>
                <?php else: ?>
                    <div class="cheapest-menu-highlight muted">
                        <span>Rekomendasi menu termurah</span>
                        <strong>Belum tersedia</strong>
                    </div>
                <?php endif ?>
                <footer class="cafe-card-actions">
                    <span><?= esc(($cafe['price_basis'] ?? '') ?: 'Harga belum ditetapkan') ?></span>
                    <div>
                        <a href="<?= base_url('daftar-menu') ?>?cafe_code=<?= rawurlencode($cafe['code']) ?>">
                            Lihat menu<?php if (($cafe['menu_count'] ?? 0) > 0): ?> (<?= number_format((int) $cafe['menu_count'], 0, ',', '.') ?>)<?php endif ?>
                        </a>
                        <a href="<?= base_url('kafe-terdekat') ?>?category=<?= rawurlencode($cafe['category']) ?>">Cari rute</a>
                    </div>
                </footer>
            </article>
        <?php endforeach ?>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('dashboardFilter')?.addEventListener('submit', (event) => {
    event.preventDefault();
    const params = new URLSearchParams(new FormData(event.currentTarget));
    for (const [key, value] of [...params.entries()]) {
        if (!value) params.delete(key);
    }
    window.location.href = <?= json_encode(base_url('kafe-terdekat')) ?> + '?' + params.toString();
});
</script>
<?= $this->endSection() ?>
