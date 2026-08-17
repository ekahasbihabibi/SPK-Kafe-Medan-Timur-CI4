<?= $this->extend('layout/admin_layout') ?>
<?= $this->section('content') ?>

<header class="admin-page-header">
    <div>
        <span class="eyebrow">Hak akses</span>
        <h1>Administrator</h1>
        <p>Kelola akun yang dapat mengubah data kafe dan konfigurasi publikasi.</p>
    </div>
    <button type="button" class="button primary" id="openAdminModal">+ Tambah Administrator</button>
</header>

<?php if (session('success')): ?>
    <div class="alert success"><?= esc(session('success')) ?></div>
<?php endif ?>
<?php if (session('error')): ?>
    <div class="alert error"><?= esc(session('error')) ?></div>
<?php endif ?>

<section class="admin-card">
    <div class="table-scroll">
        <table class="data-table">
            <thead>
            <tr>
                <th>No.</th>
                <th>Username</th>
                <th>Dibuat</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($admins as $index => $admin): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><strong><?= esc($admin['username']) ?></strong></td>
                    <td><?= esc($admin['created_at'] ?? '—') ?></td>
                    <td>
                        <?php if ((int) session('admin_id') === (int) $admin['id']): ?>
                            <span class="status-pill success">Sedang digunakan</span>
                        <?php else: ?>
                            <span class="status-pill muted">Aktif</span>
                        <?php endif ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button
                                type="button"
                                class="button small edit-admin"
                                data-id="<?= $admin['id'] ?>"
                                data-username="<?= esc($admin['username']) ?>"
                            >Edit</button>
                            <?php if ((int) session('admin_id') !== (int) $admin['id']): ?>
                                <form action="<?= base_url('admin/delete/' . $admin['id']) ?>" method="post" onsubmit="return confirm('Hapus administrator ini?')">
                                    <button class="button small danger" type="submit">Hapus</button>
                                </form>
                            <?php endif ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="adminModal" aria-hidden="true">
    <div class="modal-panel">
        <div class="modal-header">
            <div>
                <span class="eyebrow">Akun sistem</span>
                <h2 id="adminModalTitle">Tambah Administrator</h2>
            </div>
            <button type="button" class="modal-close" id="closeAdminModal">×</button>
        </div>
        <form id="adminForm" action="<?= base_url('admin/simpan') ?>" method="post">
            <input type="hidden" name="id" id="adminId">
            <div class="control-stack">
                <label>
                    Username
                    <input type="text" name="username" id="adminUsername" minlength="3" required>
                </label>
                <label>
                    Password
                    <input type="password" name="password" id="adminPassword" minlength="8">
                    <small id="adminPasswordHelp">Minimal 8 karakter.</small>
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="button ghost" id="cancelAdminModal">Batal</button>
                <button type="submit" class="button primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const modal = document.getElementById('adminModal');
    const form = document.getElementById('adminForm');
    const title = document.getElementById('adminModalTitle');
    const id = document.getElementById('adminId');
    const username = document.getElementById('adminUsername');
    const password = document.getElementById('adminPassword');
    const help = document.getElementById('adminPasswordHelp');

    const show = () => {
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    };
    const close = () => {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    };

    document.getElementById('openAdminModal').addEventListener('click', () => {
        form.reset();
        form.action = <?= json_encode(base_url('admin/simpan')) ?>;
        title.textContent = 'Tambah Administrator';
        id.value = '';
        password.required = true;
        help.textContent = 'Minimal 8 karakter.';
        show();
    });

    document.querySelectorAll('.edit-admin').forEach((button) => {
        button.addEventListener('click', () => {
            form.reset();
            form.action = <?= json_encode(base_url('admin/update')) ?>;
            title.textContent = 'Edit Administrator';
            id.value = button.dataset.id;
            username.value = button.dataset.username;
            password.required = false;
            help.textContent = 'Kosongkan bila password tidak diubah.';
            show();
        });
    });

    ['closeAdminModal', 'cancelAdminModal'].forEach((elementId) => {
        document.getElementById(elementId).addEventListener('click', close);
    });
    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });
})();
</script>
<?= $this->endSection() ?>
