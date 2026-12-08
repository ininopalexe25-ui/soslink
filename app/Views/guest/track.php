<?php
$justSubmitted = $report !== null && !empty($flashes['success']);
$userRole = $currentUser['role_name'] ?? null;
?>
<div class="container-fluid px-0" style="max-width: 920px">
    <div class="page-header" data-animate>
        <div>
            <div class="section-kicker">Status laporan</div>
            <h1 class="admin-page-title mb-1">Lacak Laporan</h1>
            <p class="text-muted small mb-0">Masukkan kode lacak untuk memantau tahapan pemrosesan laporan Anda.</p>
        </div>
    </div>

    <?php if ($justSubmitted): ?>
        <div class="track-success-banner" data-animate>
            <svg class="success-check-svg" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <circle class="success-check-circle" cx="28" cy="28" r="25" stroke-width="3"/>
                <path class="success-check-mark" d="M17 29.2L24.5 36.5L39.5 20.5" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <h2 class="h4 fw-800 mb-1">Laporan Berhasil Dikirim</h2>
            <p class="text-muted small mb-3">Simpan kode lacak di bawah ini untuk memantau status tindak lanjut laporan Anda kapan saja.</p>

            <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap mb-3">
                <span class="track-code-display"><?= e($report['code']) ?></span>
                <button class="btn btn-soslink-outline btn-sm" type="button" data-copy="<?= e($report['code']) ?>">
                    <i class="bi bi-clipboard me-1" aria-hidden="true"></i>Salin kode
                </button>
            </div>

            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <?php if ($userRole === 'user'): ?>
                    <a class="btn btn-soslink-primary btn-sm" href="<?= url('user/reports') ?>">
                        <i class="bi bi-clipboard2 me-1" aria-hidden="true"></i>Laporan Saya
                    </a>
                <?php endif; ?>
                <a class="btn btn-soslink-outline btn-sm" href="<?= url('report') ?>">
                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Buat laporan lain
                </a>
            </div>
        </div>
    <?php endif; ?>

    <form class="admin-card mb-3" method="get" action="<?= url('report/track') ?>" data-animate>
        <input type="hidden" name="route" value="report/track">
        <div class="row g-2 align-items-end">
            <div class="col-md-9">
                <label class="form-label" for="track_code">Kode lacak</label>
                <input class="form-control" id="track_code" name="code" value="<?= e($code) ?>" placeholder="Masukkan kode lacak (mis. SOS-2026...)" required>
            </div>
            <div class="col-md-3">
                <button class="btn btn-soslink w-100" type="submit">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>Cek Status
                </button>
            </div>
        </div>
    </form>

    <p class="form-hint mb-4">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Laporan dicatat di SOSLINK dan tidak diteruskan ke instansi resmi. Untuk keadaan darurat, hubungi nomor setempat.
    </p>

    <?php if ($code !== '' && $report === null): ?>
        <div class="admin-card">
            <div class="empty-state-sos">
                <i class="bi bi-search d-block mb-2" aria-hidden="true"></i>
                <div class="fw-700 mb-1">Kode lacak tidak ditemukan</div>
                <div class="small text-muted">Periksa kembali huruf besar dan tanda hubung pada kode lacak Anda.</div>
            </div>
        </div>
    <?php elseif ($report !== null): ?>
        <?php
        $order = ['new' => 0, 'queued' => 1, 'in_progress' => 2, 'resolved' => 3, 'rejected' => 3];
        $current = $order[$report['status']] ?? 0;
        $steps = [
            ['Diterima', 'Laporan tercatat di sistem'],
            ['Dalam antrean', 'Menunggu pengolahan admin'],
            ['Diproses', 'Admin menindaklanjuti'],
            ['Selesai', 'Laporan ditutup'],
        ];
        ?>
        <div class="admin-card" data-animate-scroll>
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div>
                    <div class="small text-muted mb-1">Kode lacak</div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="h4 fw-800 text-danger mb-0"><?= e($report['code']) ?></span>
                        <button class="btn btn-soslink-outline btn-sm" type="button" data-copy="<?= e($report['code']) ?>" aria-label="Salin kode lacak">
                            <i class="bi bi-clipboard" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="text-muted small mt-1">Dikirim <?= e(date('d M Y H:i', strtotime($report['created_at']))) ?></div>
                </div>
                <span class="status-badge status-<?= e($report['status']) ?>"><?= e(status_label($report['status'])) ?></span>
            </div>

            <?php if ($report['status'] === 'rejected'): ?>
                <div class="alert alert-secondary mt-3 mb-0 small">Laporan ini ditutup oleh admin tanpa tindak lanjut.</div>
            <?php endif; ?>

            <hr class="my-4">
            <div class="row g-3 small">
                <div class="col-md-4"><span class="text-muted d-block">Kategori</span><strong><?= e($report['category_name']) ?></strong></div>
                <div class="col-md-4"><span class="text-muted d-block">Wilayah</span><strong><?= e($report['region_name']) ?></strong></div>
                <div class="col-md-4"><span class="text-muted d-block">Tingkat keparahan</span><span class="priority-pill severity-<?= e($report['severity']) ?>"><?= e(severity_label($report['severity'])) ?></span></div>
                <div class="col-12"><span class="text-muted d-block">Judul kejadian</span><strong><?= e($report['title']) ?></strong></div>
            </div>

            <div class="timeline-stepper" aria-label="Tahapan status laporan">
                <?php foreach ($steps as $index => [$label, $hint]): ?>
                    <?php
                    $isDone = $index <= $current;
                    $isCurrent = $index === $current && $report['status'] !== 'resolved' && $report['status'] !== 'rejected';
                    ?>
                    <div class="timeline-step <?= $isDone ? 'done' : '' ?> <?= $isCurrent ? 'is-current' : '' ?>">
                        <span class="step-num">
                            <?php if ($isDone && !$isCurrent): ?>
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                            <?php else: ?>
                                <?= $index + 1 ?>
                            <?php endif; ?>
                        </span>
                        <strong><?= e($label) ?></strong>
                        <div class="text-muted" style="font-size:.76rem"><?= e($hint) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
