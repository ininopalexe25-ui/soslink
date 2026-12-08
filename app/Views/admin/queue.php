<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Prioritas laporan</div>
        <h1 class="admin-page-title mb-1">Antrean Laporan</h1>
        <p class="text-muted small mb-0">Urutan penanganan berdasarkan tingkat urgensi dan waktu masuk laporan.</p>
    </div>
    <form method="post" action="<?= url('admin/queue/dequeue') ?>" data-confirm="Ambil laporan berikutnya untuk diproses?">
        <?= $csrfField ?>
        <button class="btn btn-soslink btn-sm" type="submit" <?= $waiting === [] ? 'disabled' : '' ?>>
            <i class="bi bi-arrow-right-circle me-1" aria-hidden="true"></i><span>Ambil Berikutnya</span>
        </button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Menunggu (<?= count($waiting) ?>)</div>
            <?php if ($waiting === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-inbox d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Antrean kosong</div>
                    <div class="small text-muted">Laporan baru yang masuk antrean akan muncul di sini.</div>
                </div>
            <?php else: ?>
                <?php foreach ($waiting as $item): ?>
                    <div class="queue-card">
                        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                            <div>
                                <div class="fw-700"><?= e($item['code']) ?> — <?= e($item['title']) ?></div>
                                <div class="small text-muted mt-1">
                                    <?= e($item['category_name']) ?> · <?= e($item['region_name']) ?> ·
                                    masuk <?= e(date('d M H:i', strtotime($item['enqueued_at']))) ?>
                                </div>
                            </div>
                            <span class="priority-pill priority-<?= (int) $item['priority'] ?>"><?= e(priority_label((int) $item['priority'])) ?></span>
                        </div>
                        <div class="mt-2">
                            <a class="btn btn-sm btn-soslink-outline" href="<?= url('admin/report/detail', ['id' => $item['report_id']]) ?>">Lihat Detail</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <div class="admin-card h-100">
            <div class="admin-card-title">Sedang Diproses (<?= count($processing) ?>)</div>
            <?php if ($processing === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-hourglass d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada laporan aktif</div>
                    <div class="small text-muted">Ambil laporan dari antrean untuk memulai proses administrasi.</div>
                </div>
            <?php else: ?>
                <?php foreach ($processing as $item): ?>
                    <div class="activity-item">
                        <div>
                            <div class="fw-700 small"><?= e($item['code']) ?></div>
                            <div class="text-muted" style="font-size:.8rem"><?= e($item['title']) ?></div>
                        </div>
                        <div class="text-end text-muted" style="font-size:.76rem">
                            <?= e($item['admin_name'] ?? '-') ?><br>
                            <?= e($item['dequeued_at'] ? date('d M H:i', strtotime($item['dequeued_at'])) : '-') ?>
                            <div class="mt-1">
                                <a class="small fw-600" href="<?= url('admin/report/detail', ['id' => $item['report_id']]) ?>">Detail</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
