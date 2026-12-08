<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Wilayah &amp; peta</div>
        <h1 class="admin-page-title mb-1">Lokasi &amp; Wilayah</h1>
        <p class="text-muted small mb-0">Kelola hierarki wilayah administratif dan titik koordinat lokasi layanan.</p>
    </div>
    <a class="btn btn-soslink-outline btn-sm" href="<?= url('admin/route') ?>">
        <i class="bi bi-signpost-split me-1" aria-hidden="true"></i>Kelola Rute
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-6" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Hierarki Wilayah</div>
            <?php if ($regionTreeLines === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-geo d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada wilayah</div>
                    <div class="small text-muted">Tambahkan wilayah untuk mengelompokkan lokasi.</div>
                </div>
            <?php else: ?>
                <?php foreach ($regionTreeLines as $line): ?>
                    <div class="small py-1" style="padding-left: <?= (strlen($line) - strlen(ltrim($line, ' '))) * 7 ?>px">
                        <i class="bi bi-geo-alt me-1 text-primary" aria-hidden="true"></i><?= e(trim($line)) ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="admin-card">
            <div class="admin-card-title">Tambah Wilayah</div>
            <form method="post" action="<?= url('admin/region/store') ?>">
                <?= $csrfField ?>
                <div class="mb-2">
                    <label class="form-label">Induk</label>
                    <select class="form-select" name="parent_id">
                        <option value="">— Wilayah utama —</option>
                        <?php foreach ($regionOptions as $option): ?>
                            <option value="<?= (int) $option['id'] ?>"><?= e($option['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label">Nama *</label>
                        <input class="form-control" name="name" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label">Level *</label>
                        <select class="form-select" name="level" required>
                            <?php foreach (['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'] as $level): ?>
                                <option value="<?= $level ?>"><?= ucfirst($level) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Kode</label>
                        <input class="form-control" name="code">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Urutan</label>
                        <input class="form-control" type="number" name="sort_order" value="0">
                    </div>
                </div>
                <button class="btn btn-sm btn-soslink w-100" type="submit"><span>Tambah Wilayah</span></button>
            </form>
        </div>
    </div>

    <div class="col-lg-6" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Daftar Lokasi (<?= count($locations) ?>)</div>
            <?php if ($locations === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-pin-map d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada lokasi</div>
                    <div class="small text-muted">Tambahkan lokasi untuk menampilkannya di peta.</div>
                </div>
            <?php else: ?>
                <div class="table-responsive-sos">
                    <table class="table-soslink">
                        <thead><tr><th>Nama</th><th>Wilayah</th><th>Koordinat</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($locations as $location): ?>
                                <tr>
                                    <td class="fw-700"><?= e($location['name']) ?></td>
                                    <td><?= e($location['region_name']) ?></td>
                                    <td class="text-muted small"><?= e($location['latitude'] . ', ' . $location['longitude']) ?></td>
                                    <td>
                                        <form method="post" action="<?= url('admin/location/delete') ?>" data-confirm="Hapus lokasi <?= e($location['name']) ?>?">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="id" value="<?= (int) $location['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus lokasi"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-card">
            <div class="admin-card-title">Tambah Lokasi</div>
            <form method="post" action="<?= url('admin/location/store') ?>">
                <?= $csrfField ?>
                <div class="mb-2">
                    <label class="form-label">Wilayah *</label>
                    <select class="form-select" name="region_id" required>
                        <option value="">Pilih wilayah</option>
                        <?php foreach ($regionOptions as $option): ?>
                            <option value="<?= (int) $option['id'] ?>"><?= e($option['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama lokasi *</label>
                    <input class="form-control" name="name" required placeholder="Misal: Pos Bantuan">
                </div>
                <div class="mb-2">
                    <label class="form-label">Alamat</label>
                    <input class="form-control" name="address">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label">Lintang *</label>
                        <input class="form-control" name="latitude" step="any" required placeholder="-6.9000000">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Bujur *</label>
                        <input class="form-control" name="longitude" step="any" required placeholder="107.6000000">
                    </div>
                </div>
                <button class="btn btn-sm btn-soslink w-100" type="submit"><span>Tambah Lokasi</span></button>
            </form>
        </div>
    </div>
</div>

<div class="admin-card mt-4" data-animate-scroll>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="admin-card-title mb-0">Jalur Rute (<?= count($edges) ?>)</div>
        <a class="small fw-600" href="<?= url('admin/route') ?>">Kelola jalur</a>
    </div>
    <p class="text-muted small mt-2 mb-0">Jalur berlaku dua arah dan digunakan untuk menghitung rute antarlokasi.</p>
</div>
