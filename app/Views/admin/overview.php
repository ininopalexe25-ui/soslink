<?php
$statusTotal = max(0, array_sum($status));
$statusOrder = ['new', 'queued', 'in_progress', 'resolved', 'rejected'];
?>
<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Panel kontrol</div>
        <h1 class="admin-page-title mb-1">Ringkasan SOSLINK</h1>
        <p class="text-muted small mb-0">Pemantauan operasional laporan warga, status penanganan, dan aktivitas terkini.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-soslink-outline btn-sm" href="<?= url('admin/incoming') ?>">
            <i class="bi bi-inbox me-1" aria-hidden="true"></i>Laporan Masuk
        </a>
        <a class="btn btn-soslink btn-sm" href="<?= url('admin/queue') ?>">
            <i class="bi bi-list-ol me-1" aria-hidden="true"></i>Buka Antrean
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        [
            'label' => 'Menunggu diproses',
            'value' => $waiting,
            'icon' => 'bi-hourglass-split',
            'tone' => '',
            'href' => url('admin/reports', ['status' => 'queued']),
            'hint' => 'Lihat antrean',
        ],
        [
            'label' => 'Sedang diproses',
            'value' => $processing,
            'icon' => 'bi-gear',
            'tone' => 'navy',
            'href' => url('admin/reports', ['status' => 'in_progress']),
            'hint' => 'Lihat progres',
        ],
        [
            'label' => 'Laporan baru',
            'value' => $totalReports,
            'icon' => 'bi-file-earmark-plus',
            'tone' => '',
            'href' => url('admin/reports', ['sort' => 'latest']),
            'hint' => 'Lihat terbaru',
        ],
        [
            'label' => 'Pengguna terdaftar',
            'value' => $totalUsers,
            'icon' => 'bi-people',
            'tone' => 'navy',
            'href' => url('admin/users', ['role' => 'user']),
            'hint' => 'Kelola User',
        ],
    ];
    foreach ($cards as $card): ?>
        <div class="col-6 col-lg-3" data-animate-scroll>
            <a class="stat-card-link" href="<?= e($card['href']) ?>" aria-label="<?= e($card['label']) ?>: <?= (int) $card['value'] ?>. <?= e($card['hint']) ?>">
                <div class="stat-card stat-card-clickable">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="stat-value"><?= (int) $card['value'] ?></div>
                            <div class="stat-label"><?= e($card['label']) ?></div>
                        </div>
                        <div class="stat-icon <?= $card['tone'] === 'navy' ? 'navy' : '' ?>"><i class="bi <?= e($card['icon']) ?>" aria-hidden="true"></i></div>
                    </div>
                    <div class="stat-open"><i class="bi bi-arrow-up-right" aria-hidden="true"></i><span><?= e($card['hint']) ?></span></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="admin-card h-100 mb-0">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="admin-card-title mb-0">
                    <i class="bi bi-bar-chart-line text-primary" aria-hidden="true"></i>
                    <span>Tren Laporan 7 Hari Terakhir</span>
                </div>
                <span class="small text-muted"><?= count($daily) ?> hari aktif</span>
            </div>

            <?php if ($daily === []): ?>
                <div class="empty-state-sos py-4">
                    <i class="bi bi-bar-chart d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada data grafik</div>
                    <div class="small text-muted">Grafik harian muncul otomatis setelah laporan operasional tercatat.</div>
                </div>
            <?php else: ?>
                <div class="chart-wrap is-loading">
                    <canvas data-chart-data="<?= e($dailyChart) ?>" aria-label="Grafik tren laporan 7 hari terakhir"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <div class="admin-card h-100 mb-0">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="admin-card-title mb-0">
                    <i class="bi bi-pie-chart text-primary" aria-hidden="true"></i>
                    <span>Distribusi Status</span>
                </div>
                <span class="small text-muted"><?= $statusTotal ?> total</span>
            </div>

            <div class="status-dist">
                <?php foreach ($statusOrder as $st): ?>
                    <?php
                    $cnt = (int) ($status[$st] ?? 0);
                    $pct = $statusTotal > 0 ? round(($cnt / $statusTotal) * 100) : 0;
                    ?>
                    <div class="status-dist-row">
                        <div class="status-dist-head">
                            <span class="status-badge status-<?= e($st) ?>"><?= e(status_label($st)) ?></span>
                            <span class="fw-700 small"><?= $cnt ?> <span class="text-muted fw-normal">(<?= $pct ?>%)</span></span>
                        </div>
                        <div class="status-bar-track">
                            <div class="status-bar-fill status-<?= e($st) ?>" style="width: <?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="admin-card" data-animate-scroll>
    <div class="table-toolbar">
        <div>
            <div class="admin-card-title mb-0">Perlu Perhatian</div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($attention !== []): ?>
                <div class="table-search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="form-control form-control-sm" type="search" data-table-search="#overviewAttentionTable" placeholder="Cari kode, judul, wilayah..." aria-label="Cari laporan perlu perhatian">
                </div>
            <?php endif; ?>
            <a class="small fw-600" href="<?= url('admin/reports', ['sort' => 'latest']) ?>">Lihat semua laporan</a>
        </div>
    </div>

    <?php if ($attention === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-check2-circle d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Belum ada laporan masuk</div>
            <div class="small text-muted">Laporan warga yang baru dikirim akan muncul di sini.</div>
        </div>
    <?php else: ?>
        <div class="table-responsive-sos">
            <table class="table-soslink" id="overviewAttentionTable">
                <thead><tr><th>Kode</th><th>Judul</th><th>Wilayah</th><th>Status</th><th>Waktu</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($attention as $report): ?>
                        <tr>
                            <td class="fw-700"><?= e($report['code']) ?></td>
                            <td><?= e($report['title']) ?></td>
                            <td><?= e($report['region_name']) ?></td>
                            <td><span class="status-badge status-<?= e($report['status']) ?>"><?= e(status_label($report['status'])) ?></span></td>
                            <td class="text-muted"><?= e(date('d M H:i', strtotime($report['created_at']))) ?></td>
                            <td><a class="btn btn-sm btn-soslink-outline" href="<?= url('admin/report/detail', ['id' => $report['id']]) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="form-hint mb-0 mt-3">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Status hanya mencatat proses di dalam platform SOSLINK dan tidak menyatakan petugas darurat telah dikirim.
    </p>
</div>
