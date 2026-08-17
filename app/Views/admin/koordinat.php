<?= $this->extend('layout/admin_layout') ?>
<?= $this->section('content') ?>

<header class="admin-page-header">
    <div>
        <span class="eyebrow">Pengelolaan lokasi</span>
        <h1>Koordinat Kafe</h1>
        <p>Kelola latitude dan longitude setiap kafe. Setelah disimpan, sistem akan menghitung ulang node jalan terdekat untuk kebutuhan Dijkstra.</p>
    </div>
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
            <span>Cari kafe</span>
            <input type="search" id="coordinateSearch" placeholder="Kode, nama, alamat, latitude, longitude">
        </label>
        <span><?= number_format($pager->getTotal(), 0, ',', '.') ?> data</span>
    </div>

    <div class="table-scroll">
        <table class="data-table" id="coordinateTable">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama kafe</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Node terdekat</th>
                <th>Jarak snap</th>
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
                    <td><code><?= esc($cafe['latitude']) ?></code></td>
                    <td><code><?= esc($cafe['longitude']) ?></code></td>
                    <td><?= $cafe['nearest_node_id'] ? esc($cafe['nearest_node_id']) : '—' ?></td>
                    <td><?= $cafe['snap_distance_m'] !== null ? number_format((float) $cafe['snap_distance_m'], 3, ',', '.') . ' m' : '—' ?></td>
                    <td>
                        <button
                            type="button"
                            class="button small edit-coordinate"
                            data-id="<?= $cafe['id'] ?>"
                            data-name="<?= esc($cafe['name']) ?>"
                            data-latitude="<?= esc($cafe['latitude']) ?>"
                            data-longitude="<?= esc($cafe['longitude']) ?>"
                        >Edit Koordinat</button>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <div class="pagination-wrapper"><?= $pager->links() ?></div>
</section>

<div class="modal" id="coordinateModal" aria-hidden="true">
    <div class="modal-panel">
        <div class="modal-header">
            <div>
                <span class="eyebrow">Lokasi kafe</span>
                <h2 id="coordinateModalTitle">Edit Koordinat</h2>
            </div>
            <button type="button" class="modal-close" id="closeCoordinateModal">×</button>
        </div>

        <form id="coordinateForm" method="post">
            <div class="form-grid coordinate-form-grid">
                <label>
                    Latitude
                    <input id="coordinateLatitude" name="latitude" type="number" step="0.0000001" min="-90" max="90" required>
                </label>
                <label>
                    Longitude
                    <input id="coordinateLongitude" name="longitude" type="number" step="0.0000001" min="-180" max="180" required>
                </label>
            </div>
            <p class="form-hint">Gunakan koordinat desimal, misalnya latitude <strong>3.6144490</strong> dan longitude <strong>98.6753920</strong>.</p>
            <div class="modal-actions">
                <button type="button" class="button ghost" id="cancelCoordinateModal">Batal</button>
                <button type="submit" class="button primary">Simpan Koordinat</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const modal = document.getElementById('coordinateModal');
    const form = document.getElementById('coordinateForm');
    const title = document.getElementById('coordinateModalTitle');
    const latitude = document.getElementById('coordinateLatitude');
    const longitude = document.getElementById('coordinateLongitude');

    function show() {
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    }

    function close() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.querySelectorAll('.edit-coordinate').forEach((button) => {
        button.addEventListener('click', () => {
            form.action = <?= json_encode(base_url('koordinat/update/')) ?> + button.dataset.id;
            title.textContent = 'Edit Koordinat · ' + (button.dataset.name || 'Kafe');
            latitude.value = button.dataset.latitude || '';
            longitude.value = button.dataset.longitude || '';
            show();
        });
    });

    ['closeCoordinateModal', 'cancelCoordinateModal'].forEach((id) => {
        document.getElementById(id).addEventListener('click', close);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });

    document.getElementById('coordinateSearch').addEventListener('input', (event) => {
        const query = event.target.value.toLowerCase();
        document.querySelectorAll('#coordinateTable tbody tr').forEach((row) => {
            row.hidden = !row.textContent.toLowerCase().includes(query);
        });
    });
})();
</script>
<?= $this->endSection() ?>
