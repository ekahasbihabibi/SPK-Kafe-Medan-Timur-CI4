<?= $this->extend('layout/admin_layout') ?>
<?= $this->section('content') ?>

<header class="admin-page-header">
    <div>
        <span class="eyebrow">Ringkasan sistem</span>
        <h1>Dashboard Administrator</h1>
        <p>Kelola rating, harga representatif, pembayaran digital, menu hasil scraping, dan lokasi tujuan pada graf.</p>
    </div>
    <a class="button primary" href="<?= base_url('kafe') ?>">Kelola Data Kafe</a>
</header>

<section class="admin-stats">
    <article><span>Total kafe</span><strong><?= number_format($total, 0, ',', '.') ?></strong></article>
    <article><span>Dipublikasikan</span><strong><?= number_format($published, 0, ',', '.') ?></strong></article>
    <article><span>Rating rata-rata</span><strong><?= number_format($averageRating, 2, ',', '.') ?></strong></article>
    <article><span>Harga rata-rata</span><strong>Rp<?= number_format($averagePrice, 0, ',', '.') ?></strong></article>
    <article><span>Menu GoFood</span><strong><?= number_format($menuCount, 0, ',', '.') ?></strong></article>
</section>

<section class="admin-card">
    <div class="section-heading compact">
        <div>
            <span class="eyebrow">Data terkini</span>
            <h2>Daftar Kafe</h2>
        </div>
        <a href="<?= base_url('kafe') ?>">Lihat dan kelola →</a>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Rating</th>
                <th>Harga</th>
                <th>Digital</th>
                <th>Node tujuan</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($cafes as $cafe): ?>
                <tr>
                    <td><span class="cafe-code"><?= esc($cafe['code']) ?></span></td>
                    <td><strong><?= esc($cafe['name']) ?></strong></td>
                    <td><?= esc($cafe['category']) ?></td>
                    <td>★ <?= ($cafe['rating'] ?? null) === null ? '—' : number_format((float) $cafe['rating'], 1, ',', '.') ?></td>
                    <td><?= ($cafe['representative_price'] ?? null) === null ? '—' : 'Rp' . number_format((int) $cafe['representative_price'], 0, ',', '.') ?></td>
                    <td>
                        <?php if (($cafe['digital_payment'] ?? null) === null): ?>
                            <span class="status-pill muted">Belum dicek</span>
                        <?php elseif ((int) $cafe['digital_payment'] === 1): ?>
                            <span class="status-pill success">✓ Ya</span>
                        <?php else: ?>
                            <span class="status-pill danger-soft">× Tidak</span>
                        <?php endif ?>
                    </td>
                    <td><?= $cafe['nearest_node_id'] ?: 'Belum disinkronkan' ?></td>
                    <td>
                        <span class="status-pill <?= $cafe['is_published'] ? 'success' : 'muted' ?>">
                            <?= $cafe['is_published'] ? 'Tampil' : 'Disembunyikan' ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<?= $this->endSection() ?>
