<?= $this->extend('layout/user_layout') ?>
<?= $this->section('content') ?>

<section class="page-section route-heading">
    <div>
        <span class="eyebrow">Rekomendasi berbasis lokasi</span>
        <h1>Kafe Terdekat dan Peta Rute</h1>
        <p>Pilih lokasi awal dan kriteria. Sistem menyaring berdasarkan rating, harga, pembayaran digital, dan kategori, lalu membandingkan rute Dijkstra.</p>
    </div>
    <div class="method-badge">Dijkstra · Haversine · Leaflet</div>
</section>

<section class="page-section route-workspace">
    <aside class="route-controls">
        <h2>Pengaturan pencarian</h2>
        <div class="control-stack">
            <label>
                Rating minimum
                <select id="minRating">
                    <option value="">Semua rating</option>
                    <option value="4">4,0</option>
                    <option value="4.5">4,5</option>
                    <option value="4.7">4,7</option>
                    <option value="4.8">4,8</option>
                </select>
            </label>
            <label>
                Harga maksimum
                <input id="maxPrice" type="number" min="0" step="1000" placeholder="Contoh: 25000">
            </label>
            <label>
                Pembayaran digital
                <select id="digitalPayment">
                    <option value="">Tidak dibatasi</option>
                    <option value="1">Tersedia</option>
                    <option value="0">Tidak tersedia</option>
                </select>
            </label>
            <label>
                Kategori
                <select id="cafeCategory">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= esc($category) ?>"><?= esc($category) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        </div>

        <div class="location-buttons">
            <button type="button" id="useUmsu">Gunakan titik UMSU</button>
            <button type="button" id="useDeviceLocation">Gunakan lokasi perangkat</button>
            <button type="button" id="pickOnMap">Pilih titik pada peta</button>
        </div>
        <div id="startCoordinate" class="coordinate-status">Lokasi awal belum dipilih.</div>
        <button type="button" id="findCafeRoute" class="button primary full">Hitung rekomendasi</button>
        <button type="button" id="resetCafeRoute" class="button ghost full">Atur ulang</button>
        <div id="routeError" class="alert error" hidden></div>
    </aside>

    <div class="route-map-panel">
        <div class="map-floating-tools">
            <button type="button" id="fitRouteMap">Tampilkan semua</button>
            <button type="button" id="toggleRouteRoads">Jaringan jalan</button>
        </div>
        <div id="routeMap" class="route-map" aria-label="Peta rekomendasi dan rute"></div>
        <div id="routeLoading" class="map-loading" hidden>Menghitung jalur terpendek…</div>
    </div>
</section>

<section id="routeResult" class="page-section route-result" hidden>
    <div class="result-primary">
        <span class="eyebrow">Rekomendasi utama</span>
        <div class="result-title-row">
            <div>
                <span id="resultCode" class="cafe-code"></span>
                <h2 id="resultCafeName">-</h2>
            </div>
            <strong id="resultDistance" class="distance-value">-</strong>
        </div>
        <p id="resultCafeAddress" class="address"></p>
        <div class="result-metrics">
            <div><span>Rating</span><strong id="resultRating">-</strong></div>
            <div><span>Harga</span><strong id="resultPrice">-</strong></div>
            <div><span>Digital</span><strong id="resultDigital">-</strong></div>
            <div><span>Node jalur</span><strong id="resultNodes">-</strong></div>
        </div>
        <div class="route-price-note">
            <strong id="resultPriceBasis">Harga representatif</strong>
            <span id="resultPriceMenu"></span>
        </div>
        <div class="route-cheapest-menu">
            <span>Rekomendasi menu termurah dari kafe ini</span>
            <div>
                <strong id="resultCheapestMenuName">-</strong>
                <b id="resultCheapestMenuPrice">-</b>
            </div>
        </div>
        <div class="route-result-actions">
            <a id="resultMenuLink" class="button ghost" href="<?= base_url('daftar-menu') ?>">Lihat daftar menu kafe</a>
        </div>
    </div>
    <div class="calculation-card">
        <h3>Rincian perhitungan</h3>
        <ol>
            <li>Snap lokasi awal: <strong id="startSnap">-</strong></li>
            <li>Jarak pada graf: <strong id="graphDistance">-</strong></li>
            <li>Snap tujuan: <strong id="targetSnap">-</strong></li>
            <li>Total jarak: <strong id="totalDistance">-</strong></li>
        </ol>
        <p id="processedNodes"></p>
    </div>
    <div class="alternatives-card">
        <h3>Perbandingan kandidat</h3>
        <div id="alternativeList"></div>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.cafeRouteConfig = {
    baseUrl: <?= json_encode(base_url('/')) ?>,
    cafes: <?= json_encode($cafes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>,
    endpoint: <?= json_encode(base_url('routing/dijkstra')) ?>,
    roadsUrl: <?= json_encode(base_url('gis/medan_timur_roads.geojson')) ?>,
    boundaryUrl: <?= json_encode(base_url('gis/medan_timur_boundary.geojson')) ?>
};
</script>
<script src="<?= base_url('js/kafe-terdekat-v2.js') ?>?v=20260812.2"></script>
<?= $this->endSection() ?>
