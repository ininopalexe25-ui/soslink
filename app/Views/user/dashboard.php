<?php
$totalUserReports = array_sum($counts);
$activeReports = (int) ($counts['new'] ?? 0) + (int) ($counts['queued'] ?? 0) + (int) ($counts['in_progress'] ?? 0);
$quickContacts = \App\Models\EmergencyContact::globalContacts();
$statusKeys = ['new', 'queued', 'in_progress', 'resolved', 'rejected'];
$legendColors = [
    'new' => 'var(--c-primary)',
    'queued' => 'var(--c-warning)',
    'in_progress' => 'var(--c-cyan)',
    'resolved' => 'var(--c-success)',
    'rejected' => 'var(--c-slate)',
];
?>
<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Ruang pengguna · <?= e(date('d M Y')) ?></div>
        <h1 class="admin-page-title mb-1">Halo, <?= e($currentUser['name']) ?></h1>
        <p class="text-muted small mb-0">Ringkasan laporan, kontak pribadi, dan pintasan cepat layanan darurat Anda.</p>
    </div>
    <a class="btn btn-soslink btn-sm" href="<?= url('report') ?>">
        <i class="bi bi-send me-1" aria-hidden="true"></i>Buat Laporan Darurat
    </a>
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-8 d-flex flex-column gap-4">
        <!-- Ringkasan Laporan + Bar Status Tersegmen -->
        <div class="admin-card mb-0" data-animate-scroll>
            <div class="user-summary-hero">
                <div>
                    <div class="small text-muted fw-600 mb-1">Total Laporan Tercatat</div>
                    <div class="user-total-num stat-value mb-0"><?= (int) $totalUserReports ?></div>
                </div>
                <div class="d-flex gap-3">
                    <div>
                        <div class="small text-muted">Dalam penanganan</div>
                        <div class="h5 fw-800 mb-0 stat-value" style="font-size:1.35rem"><?= (int) $activeReports ?></div>
                    </div>
                    <div>
                        <div class="small text-muted">Selesai</div>
                        <div class="h5 fw-800 mb-0 text-success stat-value" style="font-size:1.35rem"><?= (int) ($counts['resolved'] ?? 0) ?></div>
                    </div>
                </div>
            </div>

            <div class="segmented-bar" aria-label="Proporsi status laporan">
                <?php if ($totalUserReports > 0): ?>
                    <?php foreach ($statusKeys as $key): ?>
                        <?php $val = (int) ($counts[$key] ?? 0); if ($val <= 0) continue; ?>
                        <div class="segmented-bar-seg status-<?= e($key) ?>"
                             style="width: <?= round(($val / $totalUserReports) * 100, 1) ?>%"
                             title="<?= e(status_label($key)) ?>: <?= $val ?>"></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="segmented-legend">
                <?php foreach ($statusKeys as $key): ?>
                    <span class="segmented-legend-item">
                        <span class="legend-dot" style="background: <?= $legendColors[$key] ?>"></span>
                        <span><?= e(status_label($key)) ?>: <strong class="text-body"><?= (int) ($counts[$key] ?? 0) ?></strong></span>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Grafik Distribusi Laporan -->
        <div class="admin-card mb-0" data-animate-scroll>
            <div class="admin-card-title">
                <i class="bi bi-pie-chart text-primary" aria-hidden="true"></i>
                <span>Visualisasi Status Laporan</span>
            </div>
            <?php if ($totalUserReports === 0): ?>
                <div class="empty-state-sos py-4">
                    <i class="bi bi-graph-up d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada grafik status</div>
                    <div class="small text-muted">Grafik akan tampil otomatis setelah Anda mengirim laporan pertama.</div>
                </div>
            <?php else: ?>
                <div class="chart-wrap chart-wrap--sm is-loading">
                    <canvas data-chart-data="<?= e($chartData) ?>" aria-label="Grafik distribusi status laporan Anda"></canvas>
                </div>
            <?php endif; ?>
        </div>

        <!-- Laporan Terbaru -->
        <div class="admin-card mb-0" data-animate-scroll>
            <div class="table-toolbar">
                <div class="admin-card-title mb-0">Laporan Terbaru</div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($reports !== []): ?>
                        <div class="table-search-wrap">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input class="form-control form-control-sm" type="search" data-table-search="#userRecentReports" placeholder="Cari laporan..." aria-label="Cari laporan terbaru">
                        </div>
                    <?php endif; ?>
                    <a class="small fw-600" href="<?= url('user/reports') ?>">Lihat semua</a>
                </div>
            </div>

            <?php if ($reports === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-inbox d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada laporan tercatat</div>
                    <div class="small text-muted mb-3">Laporkan kejadian darurat di sekitar Anda untuk mendapatkan kode lacak.</div>
                    <a class="btn btn-soslink-outline btn-sm" href="<?= url('report') ?>">Buat laporan pertama</a>
                </div>
            <?php else: ?>
                <div class="table-responsive-sos">
                    <table class="table-soslink" id="userRecentReports">
                        <thead><tr><th>Kode</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Tanggal</th></tr></thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td class="fw-700">
                                        <a href="<?= url('report/track', ['code' => $report['code']]) ?>"><?= e($report['code']) ?></a>
                                    </td>
                                    <td><?= e($report['title']) ?></td>
                                    <td><?= e($report['category_name']) ?></td>
                                    <td><span class="status-badge status-<?= e($report['status']) ?>"><?= e(status_label($report['status'])) ?></span></td>
                                    <td class="text-muted"><?= e(date('d M Y', strtotime($report['created_at']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        <!-- Aksi Cepat -->
        <div class="admin-card mb-0" data-animate-scroll>
            <div class="admin-card-title">Aksi Cepat</div>
            <div class="quick-actions-grid">
                <a class="quick-action-tile quick-action-tile--emergency" href="<?= url('report') ?>">
                    <span class="quick-action-icon"><i class="bi bi-send-fill" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-700 small">Lapor Darurat Baru</div>
                        <div class="text-muted" style="font-size:.75rem">Kirim kejadian dengan GPS &amp; peta</div>
                    </div>
                </a>
                <a class="quick-action-tile" href="<?= url('map') ?>">
                    <span class="quick-action-icon"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-700 small">Peta &amp; Rute Fasilitas</div>
                        <div class="text-muted" style="font-size:.75rem">Cek titik terdekat dari posisi Anda</div>
                    </div>
                </a>
                <a class="quick-action-tile" href="<?= url('report/track') ?>">
                    <span class="quick-action-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-700 small">Lacak Kode Laporan</div>
                        <div class="text-muted" style="font-size:.75rem">Pantau progres dengan kode lacak</div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Ringkasan Data Pribadi -->
        <div class="admin-card mb-0" data-animate-scroll>
            <div class="admin-card-title">Data Pribadi Anda</div>
            <div class="mini-stat-grid">
                <a class="mini-stat-card" href="<?= url('user/saved') ?>">
                    <span class="mini-stat-num stat-value"><?= (int) $savedCount ?></span>
                    <span class="mini-stat-lbl">Tempat tersimpan</span>
                </a>
                <a class="mini-stat-card" href="<?= url('user/favorites') ?>">
                    <span class="mini-stat-num stat-value"><?= (int) $favoriteCount ?></span>
                    <span class="mini-stat-lbl">Layanan favorit</span>
                </a>
                <a class="mini-stat-card" href="<?= url('user/contacts') ?>">
                    <span class="mini-stat-num stat-value"><?= (int) $contactCount ?></span>
                    <span class="mini-stat-lbl">Kontak darurat</span>
                </a>
            </div>
        </div>

        <!-- Nomor Darurat Ringkas -->
        <div class="admin-card mb-0" data-animate-scroll>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="admin-card-title mb-0">Nomor Darurat Cepat</div>
                <a class="small" href="<?= url('user/contacts') ?>">Kelola</a>
            </div>
            <div class="d-grid gap-2">
                <?php foreach ($quickContacts as $contact): ?>
                    <div class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom">
                        <div class="min-w-0">
                            <div class="fw-700 small text-truncate"><?= e($contact['name']) ?></div>
                            <div class="text-muted" style="font-size:.74rem"><?= e($contact['category_name'] ?? 'Publik') ?></div>
                        </div>
                        <a class="btn btn-sm btn-soslink" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contact['phone'])) ?>">
                            <i class="bi bi-telephone me-1" aria-hidden="true"></i><?= e($contact['phone']) ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
