<?= $this->extend('layout/admin_layout') ?>
<?= $this->section('content') ?>

<header class="admin-page-header">
    <div>
        <span class="eyebrow">Pengelolaan ulasan</span>
        <h1>Ulasan Teratas</h1>
        <p>Pilih kafe, tentukan 3 atau 5 ulasan teratas, lalu masukkan ulasan sesuai urutan terbaik yang ingin digunakan.</p>
    </div>
</header>

<?php if (session('success')): ?>
    <div class="alert success"><?= esc(session('success')) ?></div>
<?php endif ?>
<?php if (session('error')): ?>
    <div class="alert error"><?= esc(session('error')) ?></div>
<?php endif ?>

<section class="admin-card review-admin-card">
    <form id="reviewForm" action="<?= base_url('ulasan/simpan') ?>" method="post">
        <div class="review-config-grid">
            <label>
                Pilih kafe
                <select id="reviewCafe" name="cafe_id" required>
                    <option value="">— Pilih kafe —</option>
                    <?php foreach ($cafes as $cafe): ?>
                        <option value="<?= $cafe['id'] ?>"><?= esc($cafe['code'] . ' · ' . $cafe['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>

            <label>
                Jumlah ulasan teratas
                <select id="topCount" name="top_count" required>
                    <option value="3">3 ulasan teratas</option>
                    <option value="5">5 ulasan teratas</option>
                </select>
            </label>
        </div>

        <div id="reviewEmptyState" class="review-empty-state">
            Pilih kafe untuk mulai memasukkan ulasan.
        </div>

        <div id="reviewFields" class="review-fields" hidden>
            <?php for ($i = 0; $i < 5; $i++): ?>
                <article class="review-entry" data-review-index="<?= $i ?>">
                    <div class="review-entry-heading">
                        <div>
                            <span class="review-rank">#<?= $i + 1 ?></span>
                            <strong>Ulasan ke-<?= $i + 1 ?></strong>
                        </div>
                        <small>Urutan ini dianggap sebagai peringkat ulasan teratas.</small>
                    </div>

                    <div class="form-grid review-entry-grid">
                        <label>
                            Nama/Alias pengulas
                            <input name="reviewer_alias[]" maxlength="80" placeholder="Pengguna Gojek">
                        </label>
                        <label>
                            Rating
                            <input name="review_rating[]" type="number" min="0" max="5" step="0.1" placeholder="Contoh: 4.8">
                        </label>
                        <label>
                            Tanggal observasi
                            <input name="observed_at[]" type="date">
                        </label>
                        <label>
                            Sumber
                            <input name="source[]" maxlength="80" value="Gojek/GoFood">
                        </label>
                        <label class="span-3 review-comment-label">
                            Isi ulasan
                            <textarea name="comment[]" rows="3" placeholder="Masukkan isi ulasan teratas"></textarea>
                        </label>
                    </div>
                </article>
            <?php endfor ?>
        </div>

        <div class="review-save-bar" id="reviewSaveBar" hidden>
            <span id="reviewSavedInfo">Belum ada ulasan tersimpan untuk kafe ini.</span>
            <button type="submit" class="button primary">Simpan Ulasan</button>
        </div>
    </form>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
    const reviewsByCafe = <?= json_encode($reviewsByCafe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
    const cafeSelect = document.getElementById('reviewCafe');
    const topCount = document.getElementById('topCount');
    const emptyState = document.getElementById('reviewEmptyState');
    const fieldsContainer = document.getElementById('reviewFields');
    const saveBar = document.getElementById('reviewSaveBar');
    const savedInfo = document.getElementById('reviewSavedInfo');
    const entries = [...document.querySelectorAll('.review-entry')];

    const controls = entries.map((entry) => ({
        entry,
        alias: entry.querySelector('[name="reviewer_alias[]"]'),
        rating: entry.querySelector('[name="review_rating[]"]'),
        date: entry.querySelector('[name="observed_at[]"]'),
        source: entry.querySelector('[name="source[]"]'),
        comment: entry.querySelector('[name="comment[]"]')
    }));

    function clearFields() {
        controls.forEach((control) => {
            control.alias.value = '';
            control.rating.value = '';
            control.date.value = '';
            control.source.value = 'Gojek/GoFood';
            control.comment.value = '';
        });
    }

    function populate() {
        const cafeId = cafeSelect.value;
        clearFields();

        if (!cafeId) {
            fieldsContainer.hidden = true;
            saveBar.hidden = true;
            emptyState.hidden = false;
            return;
        }

        const saved = Array.isArray(reviewsByCafe[cafeId]) ? reviewsByCafe[cafeId] : [];
        saved.slice(0, 5).forEach((review, index) => {
            const control = controls[index];
            control.alias.value = review.reviewer_alias || '';
            control.rating.value = review.rating ?? '';
            control.date.value = review.observed_at || '';
            control.source.value = review.source || 'Gojek/GoFood';
            control.comment.value = review.comment || '';
        });

        topCount.value = saved.length > 3 ? '5' : '3';
        emptyState.hidden = true;
        fieldsContainer.hidden = false;
        saveBar.hidden = false;
        savedInfo.textContent = saved.length
            ? `${saved.length} ulasan saat ini tersimpan. Menyimpan ulang akan mengganti daftar tersebut.`
            : 'Belum ada ulasan tersimpan untuk kafe ini.';
        updateVisibleEntries();
    }

    function updateVisibleEntries() {
        const count = Number(topCount.value) === 5 ? 5 : 3;
        controls.forEach((control, index) => {
            const visible = index < count;
            control.entry.hidden = !visible;
            control.comment.required = visible;
            [control.alias, control.rating, control.date, control.source, control.comment].forEach((field) => {
                field.disabled = !visible;
            });
        });
    }

    cafeSelect.addEventListener('change', populate);
    topCount.addEventListener('change', updateVisibleEntries);
    updateVisibleEntries();
})();
</script>
<?= $this->endSection() ?>
