<?= $this->extend('layout/admin_layout') ?>
<?= $this->section('content') ?>

<header class="admin-page-header">
    <div>
        <span class="eyebrow">Data hasil scraping GoFood</span>
        <h1>Menu Kafe</h1>
        <p>Kelola menu K01–K20 yang menjadi sumber penetapan harga representatif pada sistem rekomendasi.</p>
    </div>
    <button type="button" class="button primary" id="openMenuModal">+ Tambah Menu</button>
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

<section class="admin-stats menu-stats">
    <article><span>Total menu</span><strong><?= number_format($totalMenus, 0, ',', '.') ?></strong></article>
    <article><span>Kafe terdata</span><strong><?= number_format($totalCafeMenus, 0, ',', '.') ?></strong></article>
    <article><span>Harga termurah mentah</span><strong>Rp<?= number_format($minimumPrice, 0, ',', '.') ?></strong></article>
    <article><span>Harga tertinggi</span><strong>Rp<?= number_format($maximumPrice, 0, ',', '.') ?></strong></article>
</section>

<section class="admin-card">
    <form class="menu-filter-grid" action="<?= base_url('menu-kafe') ?>" method="get">
        <label>
            Cari menu
            <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Nama menu, deskripsi, atau kafe">
        </label>
        <label>
            Kafe
            <select name="cafe_code">
                <option value="">Semua kafe</option>
                <?php foreach ($cafes as $cafe): ?>
                    <option value="<?= esc($cafe['cafe_code']) ?>" <?= $filters['cafe_code'] === $cafe['cafe_code'] ? 'selected' : '' ?>>
                        <?= esc($cafe['cafe_code']) ?> · <?= esc($cafe['cafe_name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        <label>
            Kategori menu
            <select name="category">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= esc($category) ?>" <?= $filters['category'] === $category ? 'selected' : '' ?>><?= esc($category) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <div class="filter-actions">
            <button class="button primary" type="submit">Terapkan</button>
            <a class="button" href="<?= base_url('menu-kafe') ?>">Reset</a>
        </div>
    </form>

    <div class="table-scroll">
        <table class="data-table" id="adminMenuTable">
            <thead>
            <tr>
                <th>Kafe</th>
                <th>Kategori</th>
                <th>Menu</th>
                <th>Harga</th>
                <th>Sumber</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($menus as $menu): ?>
                <tr>
                    <td>
                        <span class="cafe-code"><?= esc($menu['cafe_code']) ?></span>
                        <small class="table-subtitle"><?= esc($menu['cafe_name']) ?></small>
                    </td>
                    <td><?= esc($menu['category'] ?: '—') ?></td>
                    <td>
                        <strong><?= esc($menu['menu_name']) ?></strong>
                        <?php if (!empty($menu['description'])): ?>
                            <small class="table-subtitle"><?= esc($menu['description']) ?></small>
                        <?php endif ?>
                    </td>
                    <td><strong>Rp<?= number_format((int) $menu['price'], 0, ',', '.') ?></strong></td>
                    <td>
                        <span class="status-pill <?= strtoupper((string) $menu['source_status']) === 'OK' ? 'success' : 'muted' ?>">
                            <?= esc($menu['source_status']) ?>
                        </span>
                        <?php if (!empty($menu['source_url'])): ?>
                            <small class="table-subtitle"><a href="<?= esc($menu['source_url']) ?>" target="_blank" rel="noopener">Buka GoFood ↗</a></small>
                        <?php endif ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button
                                type="button"
                                class="button small edit-menu"
                                data-id="<?= $menu['id'] ?>"
                                data-cafe-code="<?= esc($menu['cafe_code']) ?>"
                                data-cafe-name="<?= esc($menu['cafe_name']) ?>"
                                data-category="<?= esc($menu['category']) ?>"
                                data-menu-name="<?= esc($menu['menu_name']) ?>"
                                data-description="<?= esc($menu['description']) ?>"
                                data-price="<?= esc($menu['price']) ?>"
                                data-source-url="<?= esc($menu['source_url']) ?>"
                                data-source-status="<?= esc($menu['source_status']) ?>"
                            >Edit</button>
                            <form action="<?= base_url('menu-kafe/delete/' . $menu['id']) ?>" method="post" onsubmit="return confirm('Hapus menu ini?')">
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

<div class="modal" id="menuModal" aria-hidden="true">
    <div class="modal-panel wide">
        <div class="modal-header">
            <div>
                <span class="eyebrow">Data menu</span>
                <h2 id="menuModalTitle">Tambah Menu</h2>
            </div>
            <button type="button" class="modal-close" id="closeMenuModal">×</button>
        </div>
        <form id="menuForm" action="<?= base_url('menu-kafe/simpan') ?>" method="post">
            <div class="form-grid">
                <label>
                    Kode kafe
                    <input id="menuCafeCode" name="cafe_code" maxlength="10" required placeholder="K1">
                </label>
                <label class="span-2">
                    Nama kafe
                    <input id="menuCafeName" name="cafe_name" maxlength="190" required>
                </label>
                <label>
                    Kategori menu
                    <input id="menuCategory" name="category" maxlength="160">
                </label>
                <label class="span-2">
                    Nama menu
                    <input id="menuName" name="menu_name" maxlength="255" required>
                </label>
                <label>
                    Harga
                    <input id="menuPrice" name="price" type="number" min="0" step="1" required>
                </label>
                <label>
                    Status sumber
                    <input id="menuSourceStatus" name="source_status" maxlength="40" value="Manual">
                </label>
                <label class="span-3">
                    Deskripsi
                    <textarea id="menuDescription" name="description" rows="3"></textarea>
                </label>
                <label class="span-3">
                    URL sumber GoFood
                    <input id="menuSourceUrl" name="source_url" type="url">
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="button ghost" id="cancelMenuModal">Batal</button>
                <button type="submit" class="button primary">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const modal = document.getElementById('menuModal');
    const form = document.getElementById('menuForm');
    const title = document.getElementById('menuModalTitle');
    const fields = {
        cafeCode: document.getElementById('menuCafeCode'),
        cafeName: document.getElementById('menuCafeName'),
        category: document.getElementById('menuCategory'),
        menuName: document.getElementById('menuName'),
        description: document.getElementById('menuDescription'),
        price: document.getElementById('menuPrice'),
        sourceUrl: document.getElementById('menuSourceUrl'),
        sourceStatus: document.getElementById('menuSourceStatus')
    };

    const show = () => {
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    };
    const close = () => {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    };

    document.getElementById('openMenuModal')?.addEventListener('click', () => {
        form.reset();
        form.action = <?= json_encode(base_url('menu-kafe/simpan')) ?>;
        title.textContent = 'Tambah Menu';
        fields.sourceStatus.value = 'Manual';
        show();
    });

    document.querySelectorAll('.edit-menu').forEach((button) => {
        button.addEventListener('click', () => {
            const data = button.dataset;
            form.action = <?= json_encode(base_url('menu-kafe/update/')) ?> + data.id;
            title.textContent = 'Edit Menu';
            fields.cafeCode.value = data.cafeCode || '';
            fields.cafeName.value = data.cafeName || '';
            fields.category.value = data.category || '';
            fields.menuName.value = data.menuName || '';
            fields.description.value = data.description || '';
            fields.price.value = data.price || '';
            fields.sourceUrl.value = data.sourceUrl || '';
            fields.sourceStatus.value = data.sourceStatus || '';
            show();
        });
    });

    ['closeMenuModal', 'cancelMenuModal'].forEach((id) => document.getElementById(id)?.addEventListener('click', close));
    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });
})();
</script>
<?= $this->endSection() ?>
