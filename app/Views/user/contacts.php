<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Daftar kontak</div>
        <h1 class="admin-page-title mb-1">Kontak Darurat</h1>
        <p class="text-muted small mb-0">Nomor darurat publik dan kontak pribadi Anda tergabung dalam satu daftar siap panggil.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Daftar Kontak (<?= count($contacts) ?>)</div>
            <?php if ($contacts === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-telephone d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada kontak</div>
                    <div class="small text-muted">Tambahkan kontak darurat pribadi di formulir sebelah.</div>
                </div>
            <?php else: ?>
                <?php foreach ($contacts as $contact): ?>
                    <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                        <div class="min-w-0">
                            <div class="fw-700 d-flex align-items-center gap-2 flex-wrap">
                                <span><?= e($contact['name']) ?></span>
                                <?php if ($contact['source'] === 'global'): ?>
                                    <span class="status-badge status-new">Publik</span>
                                <?php else: ?>
                                    <span class="status-badge status-resolved">Pribadi</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted mt-1"><?= e($contact['category_name'] ?? 'Umum') ?> · <strong class="text-body"><?= e($contact['phone']) ?></strong></div>
                            <?php if (!empty($contact['description'])): ?>
                                <div class="small text-muted"><?= e($contact['description']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex gap-2 flex-shrink-0">
                            <a class="btn btn-sm btn-soslink" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contact['phone'])) ?>" aria-label="Panggil <?= e($contact['name']) ?>"><i class="bi bi-telephone-fill" aria-hidden="true"></i></a>
                            <?php if ($contact['source'] === 'personal'): ?>
                                <form method="post" action="<?= url('user/contacts/delete') ?>" data-confirm="Hapus kontak <?= e($contact['name']) ?>?">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus kontak"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Tambah Kontak Pribadi</div>
            <form method="post" action="<?= url('user/contacts/store') ?>">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label" for="contact_name">Nama <span class="text-danger">*</span></label>
                    <input class="form-control" id="contact_name" name="name" placeholder="Mis. Keluarga, Dokter Pribadi" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact_phone">Nomor telepon <span class="text-danger">*</span></label>
                    <input class="form-control" id="contact_phone" name="phone" placeholder="08xxxxxxxxxx" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact_cat">Kategori</label>
                    <select class="form-select" id="contact_cat" name="category_id">
                        <option value="">Umum</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact_desc">Keterangan</label>
                    <input class="form-control" id="contact_desc" name="description" placeholder="Catatan singkat (opsional)">
                </div>
                <button class="btn btn-soslink w-100" type="submit">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i><span>Tambah Kontak</span>
                </button>
            </form>
        </div>
    </div>
</div>
