<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Direktori bantuan</div>
        <h1 class="admin-page-title mb-1">Layanan Darurat</h1>
        <p class="text-muted small mb-0">Kelola daftar nomor publik, fasilitas darurat, dan struktur kategori layanan.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="admin-card">
            <div class="table-toolbar">
                <div class="admin-card-title mb-0">Daftar Layanan (<?= count($services) ?>)</div>
                <?php if ($services !== []): ?>
                    <div class="table-search-wrap">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input class="form-control form-control-sm" type="search" data-table-search="#adminServicesTable" placeholder="Cari layanan atau nomor..." aria-label="Cari layanan darurat">
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($services === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-life-preserver d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada layanan</div>
                    <div class="small text-muted">Tambahkan layanan pada formulir di bawah untuk mengisi direktori.</div>
                </div>
            <?php else: ?>
                <div class="table-responsive-sos">
                    <table class="table-soslink" id="adminServicesTable">
                        <thead><tr><th>Nama</th><th>Nomor</th><th>Kategori</th><th>Wilayah</th><th>Jenis</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                                <tr>
                                    <td class="fw-700"><?= e($service['name']) ?></td>
                                    <td><?= e($service['phone']) ?></td>
                                    <td><?= e(display_name($service['category_name'])) ?></td>
                                    <td><?= e(display_name($service['region_name'])) ?></td>
                                    <td>
                                        <?php
                                        $official = (int) $service['is_official'] === 1;
                                        $badgeClass = $official ? 'status-resolved' : 'status-new';
                                        ?>
                                        <span class="status-badge <?= $badgeClass ?>">
                                            <?= e(service_status_label($official)) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= url('admin/service/delete') ?>" data-confirm="Hapus layanan <?= e($service['name']) ?>?">
                                            <?= $csrfField ?>
                                            <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus layanan"><i class="bi bi-trash" aria-hidden="true"></i></button>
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
            <div class="admin-card-title">Tambah Layanan</div>
            <form method="post" action="<?= url('admin/service/store') ?>">
                <?= $csrfField ?>
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label">Nama layanan *</label>
                        <input class="form-control" name="name" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Nomor telepon *</label>
                        <input class="form-control" name="phone" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kategori *</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categoryOptions as $option): ?>
                                <option value="<?= (int) $option['id'] ?>"><?= e($option['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Wilayah *</label>
                        <select class="form-select" name="region_id" required>
                            <option value="">Pilih wilayah</option>
                            <?php foreach ($regionOptions as $option): ?>
                                <option value="<?= (int) $option['id'] ?>"><?= e($option['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Lokasi <span class="text-muted fw-normal">(opsional, untuk peta)</span></label>
                        <select class="form-select" name="location_id">
                            <option value="">Tanpa lokasi</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Deskripsi</label>
                        <input class="form-control" name="description">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Alamat</label>
                        <input class="form-control" name="address">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sumber / catatan</label>
                        <input class="form-control" name="source_note" maxlength="255" placeholder="Misal: sumber informasi publik">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_official" value="1" id="is_official">
                            <label class="form-check-label small" for="is_official">
                                Tandai hanya jika nomor berasal dari sumber publik yang terverifikasi
                            </label>
                        </div>
                    </div>
                    <div class="col-12"><button class="btn btn-soslink" type="submit"><span>Tambah Layanan</span></button></div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Kategori Layanan</div>
            <form method="post" action="<?= url('admin/category/store') ?>" class="mb-4">
                <?= $csrfField ?>
                <div class="mb-2">
                    <label class="form-label">Induk</label>
                    <select class="form-select" name="parent_id">
                        <option value="">— Kategori utama —</option>
                        <?php foreach ($categoryOptions as $option): ?>
                            <option value="<?= (int) $option['id'] ?>"><?= e($option['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama *</label>
                    <input class="form-control" name="name" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label">Slug *</label>
                        <input class="form-control" name="slug" required placeholder="misal: layanan-medis">
                    </div>
                    <div class="col-5">
                        <label class="form-label">Ikon</label>
                        <input class="form-control" name="icon" placeholder="Misal: ikon layanan">
                    </div>
                </div>
                <button class="btn btn-sm btn-soslink w-100" type="submit"><span>Tambah Kategori</span></button>
            </form>

            <div class="border-top pt-3">
                <?php foreach ($categoryFlat as $item): ?>
                    <div class="d-flex justify-content-between align-items-center py-1 small" style="padding-left: <?= (int) $item['depth'] * 14 ?>px">
                        <span><i class="bi bi-diagram-3 me-1 text-primary" aria-hidden="true"></i><?= e($item['label']) ?></span>
                        <form method="post" action="<?= url('admin/category/delete') ?>" data-confirm="Hapus kategori <?= e($item['label']) ?>?">
                            <?= $csrfField ?>
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button class="btn btn-sm btn-link btn-link-clean" type="submit" aria-label="Hapus"><i class="bi bi-x" aria-hidden="true"></i></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="form-hint mt-3 mb-0">
                Kategori bertingkat. Hapus subkategori terlebih dahulu sebelum kategori induk.
            </p>
        </div>
    </div>
</div>
