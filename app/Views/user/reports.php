<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Riwayat pribadi</div>
        <h1 class="admin-page-title mb-1">Laporan Saya</h1>
        <p class="text-muted small mb-0">Daftar seluruh laporan yang pernah Anda kirim beserta status penanganannya.</p>
    </div>
    <a class="btn btn-soslink btn-sm" href="<?= url('report') ?>">
        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Buat Laporan
    </a>
</div>

<form class="admin-card mb-3" method="get" action="<?= url('user/reports') ?>" data-animate>
    <input type="hidden" name="route" value="user/reports">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="filter_status">Filter status</label>
            <select class="form-select form-select-sm" id="filter_status" name="status">
                <option value="">Semua status</option>
                <?php foreach (['new', 'queued', 'in_progress', 'resolved', 'rejected'] as $value): ?>
                    <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= e(status_label($value)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-soslink btn-sm w-100" type="submit">Filter</button></div>
    </div>
</form>

<div class="admin-card" data-animate-scroll>
    <div class="table-toolbar">
        <div class="admin-card-title mb-0">Daftar Laporan (<?= count($reports) ?>)</div>
        <?php if ($reports !== []): ?>
            <div class="table-search-wrap">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input class="form-control form-control-sm" type="search" data-table-search="#userReportsTable" placeholder="Cari kode, judul, wilayah..." aria-label="Cari laporan saya">
            </div>
        <?php endif; ?>
    </div>

    <?php if ($reports === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-clipboard2 d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Tidak ada laporan pada filter ini</div>
            <div class="small text-muted mb-3">Ubah filter status atau buat laporan darurat baru.</div>
            <a class="btn btn-soslink-outline btn-sm" href="<?= url('report') ?>">Buat Laporan Baru</a>
        </div>
    <?php else: ?>
        <div class="table-responsive-sos">
            <table class="table-soslink" id="userReportsTable">
                <thead><tr><th>Kode</th><th>Judul</th><th>Kategori</th><th>Wilayah</th><th>Status</th><th>Tanggal</th></tr></thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <td class="fw-700"><a href="<?= url('report/track', ['code' => $report['code']]) ?>"><?= e($report['code']) ?></a></td>
                            <td><?= e($report['title']) ?></td>
                            <td><?= e($report['category_name']) ?></td>
                            <td><?= e($report['region_name']) ?></td>
                            <td><span class="status-badge status-<?= e($report['status']) ?>"><?= e(status_label($report['status'])) ?></span></td>
                            <td class="text-muted"><?= e(date('d M Y H:i', strtotime($report['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
