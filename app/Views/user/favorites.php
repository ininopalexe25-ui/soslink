<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Akses cepat</div>
        <h1 class="admin-page-title mb-1">Layanan Favorit</h1>
        <p class="text-muted small mb-0">Layanan darurat pilihan Anda untuk panggilan cepat kapan pun diperlukan.</p>
    </div>
    <a class="btn btn-soslink-outline btn-sm" href="<?= url('services') ?>">
        <i class="bi bi-compass me-1" aria-hidden="true"></i>Jelajahi Layanan
    </a>
</div>

<div class="admin-card" data-animate-scroll>
    <?php if ($services === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-star d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Belum ada layanan favorit</div>
            <div class="small text-muted mb-3">Tandai layanan penting di direktori agar muncul di halaman ini.</div>
            <a class="btn btn-soslink-outline btn-sm" href="<?= url('services') ?>">Jelajahi layanan</a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($services as $service): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="emergency-card h-100">
                        <div class="icon-tile"><i class="bi bi-star-fill" aria-hidden="true"></i></div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="small text-muted text-truncate"><?= e($service['category_name']) ?> · <?= e($service['region_name']) ?></div>
                            <div class="fw-700 text-truncate"><?= e($service['name']) ?></div>
                            <div class="text-danger fw-800"><?= e($service['phone']) ?></div>
                        </div>
                        <div class="d-flex flex-column gap-2 flex-shrink-0">
                            <a class="btn btn-sm btn-soslink" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $service['phone'])) ?>" aria-label="Panggil <?= e($service['name']) ?>"><i class="bi bi-telephone-fill" aria-hidden="true"></i></a>
                            <form method="post" action="<?= url('user/favorite/toggle') ?>">
                                <?= $csrfField ?>
                                <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                                <input type="hidden" name="back" value="user/favorites">
                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus favorit"><i class="bi bi-trash" aria-hidden="true"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
