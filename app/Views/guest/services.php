<?php
$hasFilter = $categoryId > 0 || $regionId > 0 || $search !== '';
$nationalHotlines = [];
$facilityServices = [];

foreach ($services as $svc) {
    $digits = preg_replace('/[^0-9]/', '', (string) ($svc['phone'] ?? ''));
    if (!$hasFilter && strlen($digits) <= 4 && empty($svc['latitude'])) {
        $nationalHotlines[] = $svc;
    } else {
        $facilityServices[] = $svc;
    }
}
?>
<div class="container py-5">
    <!-- Open Editorial Header (Zero Boxed Hero Card) -->
    <header class="editorial-page-head mb-5" data-animate>
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
            <div>
                <div class="section-kicker">Direktori bantuan · 24/7</div>
                <h1 class="editorial-page-title mb-2">Layanan Darurat</h1>
                <p class="editorial-page-lead mb-0">
                    Nomor darurat publik dan fasilitas operasional terverifikasi. Ketuk nomor untuk langsung menelepon.
                </p>
            </div>
            <?php if (isset($currentUser) && $currentUser !== null): ?>
                <a class="btn btn-soslink-outline btn-sm" href="<?= url('map') ?>">
                    <span>Buka Peta &amp; Rute</span>
                    <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            <?php else: ?>
                <a class="btn btn-soslink-outline btn-sm" href="<?= url('login') ?>">
                    <span>Masuk untuk Peta</span>
                    <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($nationalHotlines !== []): ?>
        <!-- Architectural National Hotlines Strip -->
        <section class="mb-5" aria-label="Saluran darurat nasional">
            <div class="dir-section-label mb-3">
                <span>Saluran Darurat Nasional</span>
                <span class="font-mono">Akses tanpa login</span>
            </div>
            <div class="hotline-strip">
                <?php foreach ($nationalHotlines as $hotline): ?>
                    <?php $clean = preg_replace('/[^0-9+]/', '', (string) $hotline['phone']); ?>
                    <a class="hotline-cell" href="tel:<?= e($clean) ?>"
                       aria-label="Panggil <?= e(display_name($hotline['name'])) ?> di <?= e($hotline['phone']) ?>">
                        <div class="hotline-cell-top">
                            <span class="hotline-cell-cat"><?= e($hotline['category_name']) ?></span>
                            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </div>
                        <div class="hotline-cell-num font-mono"><?= e($hotline['phone']) ?></div>
                        <div class="hotline-cell-name"><?= e(display_name($hotline['name'])) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Clean Inline Filter Bar -->
    <form class="dir-filter-bar mb-4" method="get" action="<?= url('services') ?>">
        <input type="hidden" name="route" value="services">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="svc_category">Kategori</label>
                <select class="form-select form-select-sm" id="svc_category" name="category_id">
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
                <select class="form-select form-select-sm" id="svc_region" name="region_id">
                    <option value="0">Semua wilayah</option>
                    <?php foreach ($regionOptions as $option): ?>
                        <option value="<?= (int) $option['id'] ?>" <?= $regionId === (int) $option['id'] ? 'selected' : '' ?>>
                            <?= e($option['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="svc_search">Cari layanan atau nomor</label>
                <input class="form-control form-control-sm" id="svc_search" type="search" name="q" value="<?= e($search) ?>" placeholder="Contoh: rumah sakit, 119, Gayungan...">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-soslink btn-sm w-100" type="submit">
                    <span>Filter</span>
                </button>
                <?php if ($hasFilter): ?>
                    <a class="btn btn-soslink-outline btn-sm" href="<?= url('services') ?>" title="Reset filter" aria-label="Reset filter">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <div class="dir-section-label mb-2">
        <span><?= $hasFilter ? 'Hasil Pencarian' : 'Fasilitas &amp; Unit Operasional' ?></span>
        <span class="font-mono"><?= count($facilityServices) ?> terdaftar</span>
    </div>

    <?php if ($facilityServices === [] && $nationalHotlines === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-inbox d-block mb-2" aria-hidden="true"></i>
            <div class="fw-600 mb-1">Tidak ada layanan yang cocok</div>
            <div class="small text-muted mb-3">Coba ubah kategori, wilayah, atau kata kunci pencarian.</div>
            <a class="btn btn-soslink-outline btn-sm" href="<?= url('services') ?>">Tampilkan semua layanan</a>
        </div>
    <?php elseif ($facilityServices !== []): ?>
        <!-- Architectural Directory Ledger (Replaces Repetitive 3x3 Card Soup) -->
        <div class="dir-ledger">
            <?php foreach ($facilityServices as $idx => $service): ?>
                <?php
                $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $service['phone']);
                $hasCoords = !empty($service['latitude']) && !empty($service['longitude']);
                $isFav = isset($favorites[(int) $service['id']]);
                ?>
                <div class="dir-row">
                    <div class="dir-row-idx font-mono" aria-hidden="true"><?= sprintf('%02d', $idx + 1) ?></div>

                    <div class="dir-row-main">
                        <div class="dir-row-head">
                            <h2 class="dir-row-title"><?= e(display_name($service['name'])) ?></h2>
                            <span class="dir-row-meta font-mono">
                                <?= e($service['category_name']) ?> · <?= e($service['region_name']) ?>
                            </span>
                        </div>
                        <?php if (!empty($service['address']) && $service['address'] !== 'Seluruh wilayah'): ?>
                            <div class="dir-row-addr"><?= e($service['address']) ?></div>
                        <?php elseif (!empty($service['description'])): ?>
                            <div class="dir-row-addr"><?= e(display_description($service['description'])) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="dir-row-actions">
                        <a class="dir-dial-link font-mono" href="tel:<?= e($cleanPhone) ?>"
                           aria-label="Panggil <?= e(display_name($service['name'])) ?> di <?= e($service['phone']) ?>">
                            <span class="dir-dial-num"><?= e($service['phone']) ?></span>
                            <span class="dir-dial-cta">
                                <span>Panggil</span>
                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </span>
                        </a>

                        <?php if ($hasCoords && isset($currentUser) && $currentUser !== null): ?>
                            <a class="dir-icon-btn" href="<?= url('map') ?>" title="Lihat di peta" aria-label="Lihat di peta">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>

                        <?php if (isset($currentUser) && $currentUser !== null): ?>
                            <form method="post" action="<?= url('user/favorite/toggle') ?>" class="m-0">
                                <?= $csrfField ?>
                                <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                                <button class="dir-icon-btn <?= $isFav ? 'is-fav' : '' ?>" type="submit" aria-label="Favorit" title="Tandai favorit">
                                    <i class="bi <?= $isFav ? 'bi-star-fill' : 'bi-star' ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Single Editorial Footnote (Zero Repeated Boilerplate) -->
    <p class="editorial-footnote mt-5 mb-0">
        <span class="font-mono text-uppercase me-2">Catatan</span>
        Nomor dan titik lokasi ditampilkan sebagai informasi bantu; verifikasi langsung ke instansi resmi setempat saat kondisi darurat.
    </p>
</div>
