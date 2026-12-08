<div class="container py-4 py-lg-5">
    <div class="page-hero mb-4" data-animate>
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
            <div>
                <div class="section-kicker">Direktori bantuan</div>
                <h1 class="section-title mb-2">Layanan Darurat</h1>
                <p class="lead-muted mb-0">Telusuri nomor publik dan fasilitas berdasarkan kategori serta wilayah. Hubungi layanan yang tersedia dengan satu ketukan.</p>
            </div>
            <?php if (isset($currentUser) && $currentUser !== null): ?>
                <a class="btn btn-soslink-outline btn-sm" href="<?= url('map') ?>"><i class="bi bi-map me-1" aria-hidden="true"></i>Lihat di Peta</a>
            <?php else: ?>
                <a class="btn btn-soslink-outline btn-sm" href="<?= url('login') ?>"><i class="bi bi-map me-1" aria-hidden="true"></i>Masuk untuk Peta</a>
            <?php endif; ?>
        </div>
    </div>

    <form class="filter-bar-sticky mb-4" method="get" action="<?= url('services') ?>" data-animate>
        <input type="hidden" name="route" value="services">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="svc_category">Kategori</label>
                <select class="form-select" id="svc_category" name="category_id">
                    <option value="0">Semua kategori</option>
                    <?php foreach ($categoryOptions as $option): ?>
                        <option value="<?= (int) $option['id'] ?>" <?= $categoryId === (int) $option['id'] ? 'selected' : '' ?>>
                            <?= e($option['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="svc_region">Wilayah</label>
                <select class="form-select" id="svc_region" name="region_id">
                    <option value="0">Semua wilayah</option>
                    <?php foreach ($regionOptions as $option): ?>
                        <option value="<?= (int) $option['id'] ?>" <?= $regionId === (int) $option['id'] ? 'selected' : '' ?>>
                            <?= e($option['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="svc_search">Pencarian</label>
                <input class="form-control" id="svc_search" type="search" name="q" value="<?= e($search) ?>" placeholder="Nama layanan atau nomor...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-soslink w-100" type="submit">
                    <i class="bi bi-search me-1" aria-hidden="true"></i><span>Cari</span>
                </button>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div class="text-muted small">Menampilkan <strong class="text-body"><?= count($services) ?></strong> layanan tersedia</div>
        <?php if ($categoryId > 0 || $regionId > 0 || $search !== ''): ?>
            <a class="small fw-600" href="<?= url('services') ?>"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset filter</a>
        <?php endif; ?>
    </div>

    <?php if ($services === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-inbox d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Tidak ada layanan yang cocok</div>
            <div class="small text-muted mb-3">Coba ubah kategori, wilayah, atau kata kunci pencarian Anda.</div>
            <a class="btn btn-soslink-outline btn-sm" href="<?= url('services') ?>">Tampilkan semua layanan</a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($services as $service): ?>
                <?php
                $official = (int) $service['is_official'] === 1;
                $badgeTone = $official ? 'resolved' : 'new';
                $catLower = strtolower((string) ($service['category_name'] ?? '') . ' ' . (string) ($service['name'] ?? ''));
                $catIcon = 'bi-telephone-inbound-fill';
                if (str_contains($catLower, 'medis') || str_contains($catLower, 'ambulans') || str_contains($catLower, 'rumah sakit') || str_contains($catLower, 'kesehatan')) {
                    $catIcon = 'bi-hospital-fill';
                } elseif (str_contains($catLower, 'bakar') || str_contains($catLower, 'damkar') || str_contains($catLower, 'api')) {
                    $catIcon = 'bi-fire';
                } elseif (str_contains($catLower, 'polisi') || str_contains($catLower, 'keamanan') || str_contains($catLower, 'kriminal')) {
                    $catIcon = 'bi-shield-shaded';
                } elseif (str_contains($catLower, 'sar') || str_contains($catLower, 'bencana') || str_contains($catLower, 'evakuasi')) {
                    $catIcon = 'bi-life-preserver';
                }
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card-soslink service-card <?= $official ? 'service-card--official' : 'service-card--general' ?> h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="service-cat-icon <?= $official ? 'is-official' : '' ?>" aria-hidden="true">
                                        <i class="bi <?= $catIcon ?>"></i>
                                    </span>
                                    <h2 class="h6 fw-700 mb-0"><?= e(display_name($service['name'])) ?></h2>
                                </div>
                                <span class="status-badge status-<?= $badgeTone ?>">
                                    <?= e(service_status_label($official)) ?>
                                </span>
                            </div>

                            <div class="small text-muted mb-1">
                                <i class="bi bi-tag me-1" aria-hidden="true"></i><?= e($service['category_name']) ?>
                                <span class="mx-1">·</span>
                                <i class="bi bi-geo-alt me-1" aria-hidden="true"></i><?= e($service['region_name']) ?>
                            </div>

                            <div class="service-phone"><?= e($service['phone']) ?></div>
                            <p class="text-muted small flex-grow-1 mb-2"><?= e(display_description($service['description'] ?? '')) ?></p>

                            <?php if (!empty($service['source_note'])): ?>
                                <p class="form-hint mb-3"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><?= e(display_description($service['source_note'])) ?></p>
                            <?php endif; ?>

                            <div class="d-flex gap-2 mt-auto pt-2 border-top">
                                <a class="btn btn-soslink flex-grow-1 btn-sm" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $service['phone'])) ?>">
                                    <i class="bi bi-telephone-fill me-1" aria-hidden="true"></i>Panggil
                                </a>
                                <?php if (isset($currentUser) && $currentUser !== null): ?>
                                    <form method="post" action="<?= url('user/favorite/toggle') ?>">
                                        <?= $csrfField ?>
                                        <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                                        <button class="btn btn-soslink-outline btn-sm" type="submit" aria-label="Favorit" title="Tandai favorit">
                                            <i class="bi <?= isset($favorites[(int) $service['id']]) ? 'bi-star-fill text-danger' : 'bi-star' ?>" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
