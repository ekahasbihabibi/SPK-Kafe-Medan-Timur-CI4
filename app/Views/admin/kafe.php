<?= $this->extend('layout/admin_layout') ?>
<?= $this->section('content') ?>

<header class="admin-page-header">
    <div>
        <span class="eyebrow">Pengelolaan konten</span>
        <h1>Data Kafe</h1>
        <p>Rating, harga representatif, dan pembayaran digital dipakai sebagai filter sebelum perhitungan rute Dijkstra.</p>
    </div>
    <button type="button" class="button primary" id="openCafeModal">+ Tambah Kafe</button>
</header>

<?php if (session('success')): ?>
    <div class="alert success"><?= esc(session('success')) ?></div>
<?php endif ?>
<?php if (session('error')): ?>
    <div class="alert error"><?= esc(session('error')) ?></div>
<?php endif ?>
<?php if (session('errors')): ?>
    <div class="alert error">
        <?php foreach (session('errors') as $message): ?>
            <div><?= esc($message) ?></div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<section class="admin-card">
    <div class="table-toolbar">
        <label class="search-control">
            <span>Cari data</span>
            <input type="search" id="adminCafeSearch" placeholder="Nama, kode, kategori, alamat, harga, pembayaran">
        </label>
        <span><?= number_format($pager->getTotal(), 0, ',', '.') ?> data</span>
    </div>
    <div class="table-scroll">
        <table class="data-table" id="adminCafeTable">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama dan alamat</th>
                <th>Kategori</th>
                <th>Rating</th>
                <th>Harga representatif</th>
                <th>Pembayaran digital</th>
                <th>Koordinat</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($cafes as $cafe): ?>
                <tr>
                    <td><span class="cafe-code"><?= esc($cafe['code']) ?></span></td>
                    <td>
                        <strong><?= esc($cafe['name']) ?></strong>
                        <small class="table-subtitle"><?= esc($cafe['address']) ?></small>
                    </td>
                    <td><?= esc($cafe['category']) ?></td>
                    <td><?= $cafe['rating'] === null ? '—' : '★ ' . number_format((float) $cafe['rating'], 1, ',', '.') ?></td>
                    <td>
                        <?php if (($cafe['representative_price'] ?? null) === null): ?>
                            —
                        <?php else: ?>
                            <strong>Rp<?= number_format((int) ($cafe['representative_price'] ?? 0), 0, ',', '.') ?></strong>
                            <small class="table-subtitle"><?= esc(($cafe['price_menu'] ?? '') ?: ($cafe['price_basis'] ?? '') ?: '') ?></small>
                        <?php endif ?>
                    </td>
                    <td>
                        <?php if (($cafe['digital_payment'] ?? null) === null): ?>
                            <span class="status-pill muted">Belum diverifikasi</span>
                        <?php elseif ((int) ($cafe['digital_payment'] ?? 0) === 1): ?>
                            <span class="status-pill success">✓ Tersedia</span>
                        <?php else: ?>
                            <span class="status-pill danger-soft">× Tidak tersedia</span>
                        <?php endif ?>
                    </td>
                    <td><small><?= esc($cafe['latitude']) ?>,<br><?= esc($cafe['longitude']) ?></small></td>
                    <td>
                        <span class="status-pill <?= $cafe['is_published'] ? 'success' : 'muted' ?>">
                            <?= $cafe['is_published'] ? 'Tampil' : 'Disembunyikan' ?>
                        </span>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button
                                type="button"
                                class="button small edit-cafe"
                                data-id="<?= $cafe['id'] ?>"
                                data-code="<?= esc($cafe['code']) ?>"
                                data-name="<?= esc($cafe['name']) ?>"
                                data-category="<?= esc($cafe['category']) ?>"
                                data-address="<?= esc($cafe['address']) ?>"
                                data-rating="<?= esc($cafe['rating']) ?>"
                                data-representative-price="<?= esc($cafe['representative_price'] ?? '') ?>"
                                data-price-basis="<?= esc($cafe['price_basis'] ?? '') ?>"
                                data-price-menu="<?= esc($cafe['price_menu'] ?? '') ?>"
                                data-price-source-url="<?= esc($cafe['price_source_url'] ?? '') ?>"
                                data-digital-payment="<?= ($cafe['digital_payment'] ?? null) === null ? '' : esc($cafe['digital_payment']) ?>"
                                data-digital-payment-source="<?= esc($cafe['digital_payment_source'] ?? '') ?>"
                                data-review-count="<?= esc($cafe['review_count']) ?>"
                                data-review-summary="<?= esc($cafe['review_summary']) ?>"
                                data-review-source="<?= esc($cafe['review_source']) ?>"
                                data-latitude="<?= esc($cafe['latitude']) ?>"
                                data-longitude="<?= esc($cafe['longitude']) ?>"
                                data-published="<?= $cafe['is_published'] ? '1' : '0' ?>"
                            >Edit</button>
                            <form action="<?= base_url('kafe/delete/' . $cafe['id']) ?>" method="post" onsubmit="return confirm('Hapus data kafe ini?')">
                                <button class="button small danger" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="pagination-wrapper"><?= $pager->links() ?></div>
</section>

<div class="modal" id="cafeModal" aria-hidden="true">
    <div class="modal-panel wide">
        <div class="modal-header">
            <div>
                <span class="eyebrow">Form data</span>
                <h2 id="cafeModalTitle">Tambah Kafe</h2>
            </div>
            <button type="button" class="modal-close" id="closeCafeModal">×</button>
        </div>
        <form id="cafeForm" action="<?= base_url('kafe/simpan') ?>" method="post">
            <div class="form-grid">
                <label>
                    Kode (otomatis)
                    <input id="cafeCode" name="code" maxlength="10" value="<?= esc($nextCode) ?>" readonly>
                </label>
                <label class="span-2">
                    Nama kafe
                    <input id="cafeName" name="name" maxlength="160" required>
                </label>
                <label>
                    Kategori
                    <input id="cafeCategoryInput" name="category" maxlength="80" required placeholder="Contoh: Coffee Shop">
                </label>
                <label>
                    Rating GoFood
                    <input id="cafeRating" name="rating" type="number" min="0" max="5" step="0.1">
                </label>
                <label>
                    Harga representatif
                    <input id="cafeRepresentativePrice" name="representative_price" type="number" min="0" step="1" placeholder="Contoh: 25000">
                </label>
                <label>
                    Dasar harga
                    <select id="cafePriceBasis" name="price_basis">
                        <option value="">Pilih dasar harga</option>
                        <option value="Minuman siap konsumsi">Minuman siap konsumsi</option>
                        <option value="Makanan utama">Makanan utama</option>
                    </select>
                </label>
                <label class="span-2">
                    Menu dasar harga
                    <input id="cafePriceMenu" name="price_menu" maxlength="255" placeholder="Contoh: Americano">
                </label>
                <label class="span-3">
                    URL sumber harga GoFood
                    <input id="cafePriceSourceUrl" name="price_source_url" type="url">
                </label>

                <fieldset class="span-3 payment-fieldset">
                    <legend>Pembayaran digital</legend>
                    <div class="payment-radio-grid">
                        <label><input type="radio" name="digital_payment" value="1" id="digitalYes"> <span>✓ Tersedia</span></label>
                        <label><input type="radio" name="digital_payment" value="0" id="digitalNo"> <span>× Tidak tersedia</span></label>
                        <label><input type="radio" name="digital_payment" value="" id="digitalUnknown" checked> <span>Belum diverifikasi</span></label>
                    </div>
                </fieldset>
                <label class="span-3">
                    Sumber verifikasi pembayaran digital
                    <input id="cafeDigitalPaymentSource" name="digital_payment_source" maxlength="255" placeholder="Contoh: Observasi langsung / informasi resmi merchant">
                </label>

                <label class="span-3">
                    Alamat
                    <textarea id="cafeAddress" name="address" rows="2" required></textarea>
                </label>
                <label>
                    Latitude
                    <input id="cafeLatitude" name="latitude" type="number" step="0.0000001" required>
                </label>
                <label>
                    Longitude
                    <input id="cafeLongitude" name="longitude" type="number" step="0.0000001" required>
                </label>
                <label class="checkbox-field span-3">
                    <input id="cafePublished" name="is_published" type="checkbox" value="1" checked>
                    <span>
                        <strong>Tampilkan kafe pada halaman publik</strong>
                        <small>Kafe yang tampil juga ikut dihitung pada rekomendasi.</small>
                    </span>
                </label>

                <details class="span-3 legacy-details">
                    <summary>Data ulasan lama (opsional, tidak dipakai sebagai filter rekomendasi)</summary>
                    <div class="form-grid legacy-grid">
                        <label>
                            Jumlah ulasan
                            <input id="cafeReviewCount" name="review_count" type="number" min="0">
                        </label>
                        <label>
                            Sumber ulasan
                            <input id="cafeReviewSource" name="review_source" maxlength="80" value="Observasi Gojek/GoFood">
                        </label>
                        <label class="span-3">
                            Ringkasan ulasan
                            <textarea id="cafeReviewSummary" name="review_summary" rows="3"></textarea>
                        </label>
                    </div>
                </details>
            </div>
            <div class="modal-actions">
                <button type="button" class="button ghost" id="cancelCafeModal">Batal</button>
                <button type="submit" class="button primary">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const modal = document.getElementById('cafeModal');
    const form = document.getElementById('cafeForm');
    const title = document.getElementById('cafeModalTitle');
    const nextCode = <?= json_encode($nextCode) ?>;
    const fields = {
        code: document.getElementById('cafeCode'),
        name: document.getElementById('cafeName'),
        category: document.getElementById('cafeCategoryInput'),
        address: document.getElementById('cafeAddress'),
        rating: document.getElementById('cafeRating'),
        representativePrice: document.getElementById('cafeRepresentativePrice'),
        priceBasis: document.getElementById('cafePriceBasis'),
        priceMenu: document.getElementById('cafePriceMenu'),
        priceSourceUrl: document.getElementById('cafePriceSourceUrl'),
        digitalPaymentSource: document.getElementById('cafeDigitalPaymentSource'),
        reviewCount: document.getElementById('cafeReviewCount'),
        reviewSummary: document.getElementById('cafeReviewSummary'),
        reviewSource: document.getElementById('cafeReviewSource'),
        latitude: document.getElementById('cafeLatitude'),
        longitude: document.getElementById('cafeLongitude'),
        published: document.getElementById('cafePublished')
    };

    function setDigital(value) {
        document.getElementById('digitalYes').checked = value === '1';
        document.getElementById('digitalNo').checked = value === '0';
        document.getElementById('digitalUnknown').checked = value !== '1' && value !== '0';
    }
    function show() {
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    }
    function close() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.getElementById('openCafeModal').addEventListener('click', () => {
        form.reset();
        form.action = <?= json_encode(base_url('kafe/simpan')) ?>;
        title.textContent = 'Tambah Kafe';
        fields.code.value = nextCode;
        fields.reviewSource.value = 'Observasi Gojek/GoFood';
        fields.published.checked = true;
        setDigital('');
        show();
    });

    document.querySelectorAll('.edit-cafe').forEach((button) => {
        button.addEventListener('click', () => {
            const data = button.dataset;
            form.action = <?= json_encode(base_url('kafe/update/')) ?> + data.id;
            title.textContent = 'Edit Kafe';
            fields.code.value = data.code || '';
            fields.name.value = data.name || '';
            fields.category.value = data.category || '';
            fields.address.value = data.address || '';
            fields.rating.value = data.rating || '';
            fields.representativePrice.value = data.representativePrice || '';
            fields.priceBasis.value = data.priceBasis || '';
            fields.priceMenu.value = data.priceMenu || '';
            fields.priceSourceUrl.value = data.priceSourceUrl || '';
            fields.digitalPaymentSource.value = data.digitalPaymentSource || '';
            setDigital(data.digitalPayment || '');
            fields.reviewCount.value = data.reviewCount || '';
            fields.reviewSummary.value = data.reviewSummary || '';
            fields.reviewSource.value = data.reviewSource || '';
            fields.latitude.value = data.latitude || '';
            fields.longitude.value = data.longitude || '';
            fields.published.checked = data.published === '1';
            show();
        });
    });

    ['closeCafeModal', 'cancelCafeModal'].forEach((id) => document.getElementById(id).addEventListener('click', close));
    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });

    document.getElementById('adminCafeSearch').addEventListener('input', (event) => {
        const query = event.target.value.toLowerCase();
        document.querySelectorAll('#adminCafeTable tbody tr').forEach((row) => {
            row.hidden = !row.textContent.toLowerCase().includes(query);
        });
    });
})();
</script>
<?= $this->endSection() ?>
