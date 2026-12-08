<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Riwayat tindakan</div>
        <h1 class="admin-page-title mb-1">Riwayat Aktivitas</h1>
        <p class="text-muted small mb-0">Catatan perubahan operasional beserta opsi membatalkan tindakan terbaru.</p>
    </div>
    <form method="post" action="<?= url('admin/undo') ?>" data-confirm="Batalkan tindakan terakhir?">
        <?= $csrfField ?>
        <button class="btn btn-soslink btn-sm" type="submit" <?= $stackSize === 0 ? 'disabled' : '' ?>>
            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i><span>Batalkan Terakhir</span>
        </button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-8" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Semua Aktivitas (<?= count($logs) ?>)</div>
            <?php if ($logs === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-clock-history d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada aktivitas</div>
                    <div class="small text-muted">Perubahan data akan tercatat di sini secara berurutan.</div>
                </div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <div class="activity-item">
                        <div>
                            <div class="fw-700 small d-flex align-items-center gap-2 flex-wrap">
                                <span class="priority-pill"><?= e(action_label($log['action'])) ?></span>
                                <span><?= e($log['note'] !== null ? $log['note'] : entity_label($log['entity_type'])) ?></span>
                            </div>
                            <div class="text-muted mt-1" style="font-size:.76rem">
                                <?= e(entity_label($log['entity_type'])) ?> · <?= e($log['admin_name'] ?? 'Sistem') ?>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0" style="font-size:.76rem">
                            <?php if ((int) $log['is_undone'] === 1): ?>
                                <span class="status-badge status-rejected mb-1">Dibatalkan</span><br>
                            <?php endif; ?>
                            <span class="text-muted"><?= e(date('d M H:i', strtotime($log['created_at']))) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4" data-animate-scroll>
        <div class="admin-card h-100">
            <div class="admin-card-title">Dapat Dibatalkan (<?= (int) $stackSize ?>)</div>
            <p class="text-muted small">Tindakan terbaru akan dibatalkan lebih dulu.</p>
            <?php if ($stackPreview === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-check2-circle d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Tidak ada tindakan aktif</div>
                    <div class="small text-muted">Semua perubahan sudah tersimpan.</div>
                </div>
            <?php else: ?>
                <?php foreach ($stackPreview as $index => $item): ?>
                    <div class="d-flex gap-2 align-items-start py-2 border-bottom small">
                        <span class="priority-pill"><?= $index + 1 ?></span>
                        <div>
                            <div class="fw-700"><?= e(action_label($item['action'])) ?></div>
                            <div class="text-muted" style="font-size:.76rem"><?= e(entity_label($item['entity_type'])) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
