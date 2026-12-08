<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Manajemen laporan</div>
        <h1 class="admin-page-title mb-1">Kelola Laporan</h1>
        <p class="text-muted small mb-0">Filter, cari, dan perbarui status seluruh laporan warga yang tercatat.</p>
    </div>
</div>

<?php if ($selected !== null): ?>
    <?php require __DIR__ . '/partials/report_detail.php'; ?>
<?php endif; ?>

<div class="admin-card" data-animate-scroll>
    <div class="table-toolbar">
        <div class="admin-card-title mb-0">Daftar Laporan (<?= count($reports) ?>)</div>
        <div class="d-flex gap-2 align-items-end flex-wrap">
            <?php if ($reports !== []): ?>
                <div class="table-search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="form-control form-control-sm" type="search" data-table-search="#adminReportsTable" placeholder="Cari kode, judul, pelapor..." aria-label="Cari daftar laporan">
                </div>
            <?php endif; ?>
            <form method="get" action="<?= url('admin/reports') ?>" class="d-flex gap-2 align-items-end flex-wrap">
                <input type="hidden" name="route" value="admin/reports">
                <div>
                    <label class="visually-hidden" for="rep_status">Status</label>
                    <select class="form-select form-select-sm" id="rep_status" name="status">
                        <option value="">Semua status</option>
                        <?php foreach (['new', 'queued', 'in_progress', 'resolved', 'rejected'] as $value): ?>
                            <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= e(status_label($value)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="visually-hidden" for="rep_sort">Urutan</label>
                    <select class="form-select form-select-sm" id="rep_sort" name="sort">
                        <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Terlama</option>
                    </select>
                </div>
                <button class="btn btn-sm btn-soslink-outline" type="submit">Filter</button>
            </form>
        </div>
    </div>

    <?php if ($reports === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-inbox d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Belum ada laporan masuk</div>
            <div class="small text-muted">Coba ubah filter status atau tunggu laporan baru dari User.</div>
        </div>
    <?php else: ?>
        <div class="table-responsive-sos">
            <table class="table-soslink" id="adminReportsTable">
                <thead><tr><th>Kode</th><th>Judul</th><th>Pelapor</th><th>Status</th><th>Waktu</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <td class="fw-700"><?= e($report['code']) ?></td>
                            <td><?= e($report['title']) ?></td>
                            <td><?= e($report['reporter_name'] ?: ($report['user_name'] ?? 'Anonim')) ?></td>
                            <td><span class="status-badge status-<?= e($report['status']) ?>"><?= e(status_label($report['status'])) ?></span></td>
                            <td class="text-muted"><?= e(date('d M Y H:i', strtotime($report['created_at']))) ?></td>
                            <td><a class="btn btn-sm btn-soslink-outline" href="<?= url('admin/report/detail', ['id' => $report['id']]) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="form-hint mb-0 mt-3">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Status mencatat proses internal SOSLINK dan bukan konfirmasi penanganan lapangan oleh instansi darurat.
    </p>
</div>
