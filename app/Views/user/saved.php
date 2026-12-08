<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Favorit lokasi</div>
        <h1 class="admin-page-title mb-1">Tempat Tersimpan</h1>
        <p class="text-muted small mb-0">Simpan lokasi penting agar mudah diakses kembali saat dibutuhkan.</p>
    </div>
    <a class="btn btn-soslink-outline btn-sm" href="<?= url('map') ?>">
        <i class="bi bi-map me-1" aria-hidden="true"></i>Buka Peta
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Daftar Lokasi Tersimpan (<?= count($places) ?>)</div>
            <?php if ($places === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-bookmark d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada tempat tersimpan</div>
                    <div class="small text-muted">Pilih lokasi pada formulir di samping untuk menyimpannya.</div>
                </div>
            <?php else: ?>
                <?php foreach ($places as $place): ?>
                    <div class="d-flex justify-content-between align-items-center gap-3 py-3 border-bottom">
                        <div>
                            <div class="fw-700"><?= e($place['label'] ?: $place['location_name']) ?></div>
                            <div class="small text-muted"><?= e($place['location_name']) ?> · <?= e($place['region_name']) ?></div>
                            <?php if (!empty($place['address'])): ?>
                                <div class="small text-muted"><?= e($place['address']) ?></div>
                            <?php endif; ?>
                        </div>
                        <form method="post" action="<?= url('user/saved/delete') ?>" data-confirm="Hapus tempat tersimpan ini?">
                            <?= $csrfField ?>
                            <input type="hidden" name="id" value="<?= (int) $place['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus tempat"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Simpan Lokasi</div>
            <?php if ($locations === []): ?>
                <div class="empty-state-sos py-4">
                    <i class="bi bi-geo d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada lokasi operasional</div>
                    <div class="small text-muted">Pilihan lokasi akan muncul setelah titik lokasi terverifikasi ditambahkan oleh admin.</div>
                </div>
            <?php else: ?>
                <form method="post" action="<?= url('user/saved/add') ?>">
                    <?= $csrfField ?>
                    <div class="mb-3">
                        <label class="form-label" for="saved_location_id">Lokasi <span class="text-danger">*</span></label>
                        <select class="form-select" id="saved_location_id" name="location_id" required>
                            <option value="">Pilih lokasi</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="saved_label">Label <span class="text-muted fw-normal">(opsional)</span></label>
                        <input class="form-control" id="saved_label" name="label" placeholder="Mis. Rumah, Kantor">
                    </div>
                    <button class="btn btn-soslink w-100" type="submit">
                        <i class="bi bi-bookmark-plus me-1" aria-hidden="true"></i><span>Simpan</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
