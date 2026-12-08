<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Laporan warga</div>
        <h1 class="admin-page-title mb-1">Laporan Masuk</h1>
        <p class="text-muted small mb-0">Daftar triase laporan baru dan menunggu antrean yang siap ditindaklanjuti.</p>
    </div>
    <a class="btn btn-soslink btn-sm" href="<?= url('admin/queue') ?>">
        <i class="bi bi-list-ol me-1" aria-hidden="true"></i>Buka Antrean
    </a>
</div>

<div class="admin-card" data-animate-scroll>
    <div class="table-toolbar">
        <div class="admin-card-title mb-0">Laporan Perlu Triase (<?= count($reports) ?>)</div>
        <?php if ($reports !== []): ?>
            <div class="table-search-wrap">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control form-control-sm" type="search" data-table-search="#adminIncomingTable" placeholder="Cari kode, pelapor, lokasi..." aria-label="Cari laporan masuk">
            </div>
        <?php endif; ?>
    </div>

    <?php if ($reports === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-inbox d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Belum ada laporan masuk</div>
            <div class="small text-muted">Laporan yang dikirim User akan tampil di sini secara otomatis.</div>
        </div>
    <?php else: ?>
        <div class="table-responsive-sos">
            <table class="table-soslink" id="adminIncomingTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelapor</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Waktu</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Deskripsi</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                        <?php
                        $location = $report['location_name'] ?: ($report['address_text'] ?: $report['region_name']);
                        $reporter = $report['reporter_name'] ?: ($report['user_name'] ?? 'Anonim');
                        ?>
                        <tr>
                            <td class="fw-700"><?= e($report['code']) ?></td>
                            <td><?= e($reporter) ?></td>
                            <td><?= e($report['category_name']) ?></td>
                            <td><?= e($location) ?></td>
                            <td class="text-muted"><?= e(date('d M Y H:i', strtotime($report['created_at']))) ?></td>
                            <td><span class="priority-pill severity-<?= e($report['severity']) ?>"><?= e(severity_label($report['severity'])) ?></span></td>
                            <td><span class="status-badge status-<?= e($report['status']) ?>"><?= e(status_label($report['status'])) ?></span></td>
                            <td><div class="report-excerpt"><?= e($report['description']) ?></div></td>
                            <td><a class="btn btn-sm btn-soslink-outline" href="<?= url('admin/report/detail', ['id' => $report['id']]) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="form-hint mb-0 mt-3">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Status hanya menggambarkan proses internal platform dan bukan pengiriman petugas lapangan.
    </p>
</div>
