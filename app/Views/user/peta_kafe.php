<?= $this->extend('layout/user_layout') ?>
<?= $this->section('content') ?>

<section class="page-section map-page-heading">
    <div>
        <span class="eyebrow">Persebaran lokasi</span>
        <h1>Peta Kafe Medan Timur</h1>
        <p>Cari kafe berdasarkan nama, kategori, atau alamat. Klik marker untuk melihat rating, harga representatif, dan status pembayaran digital.</p>
    </div>
    <a class="button primary" href="<?= base_url('kafe-terdekat') ?>">Hitung Kafe Terdekat</a>
</section>

<section class="page-section map-layout">
    <aside class="map-sidebar">
        <div class="map-marker-legend">
            <strong>Klasifikasi Alternatif</strong>
            <span><img src="<?= base_url('images/pin-restaurant.png') ?>" alt=""> Restaurant</span>
            <span><img src="<?= base_url('images/pin-cafe.png') ?>" alt=""> Cafe</span>
            <span><img src="<?= base_url('images/pin-coffee-shop.png') ?>" alt=""> Coffee Shop</span>
            <small><a href="https://www.flaticon.com/free-icons/pin" title="pin icons" target="_blank" rel="noopener noreferrer">Pin icons created by Magnific - Flaticon</a></small>
        </div>
        <label class="search-control">
            <span>Cari kafe</span>
            <input type="search" id="cafeSearch" placeholder="Nama, kategori, atau alamat">
        </label>
        <div class="map-tools">
            <button type="button" id="fitCafeMap">Tampilkan semua</button>
            <button type="button" id="toggleRoads">Sembunyikan jalan</button>
        </div>
        <div id="cafeMapList" class="map-cafe-list"></div>
    </aside>
    <div id="cafeMap" class="large-map" aria-label="Peta persebaran kafe"></div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.cafeMapConfig = {
    baseUrl: <?= json_encode(base_url('/')) ?>,
    cafes: <?= json_encode($cafes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>,
    roadsUrl: <?= json_encode(base_url('gis/medan_timur_roads.geojson')) ?>,
    boundaryUrl: <?= json_encode(base_url('gis/medan_timur_boundary.geojson')) ?>
};
</script>
<script src="<?= base_url('js/peta-kafe.js') ?>?v=20260812.2"></script>
<?= $this->endSection() ?>
