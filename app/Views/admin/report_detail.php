<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Manajemen laporan</div>
        <h1 class="admin-page-title mb-1">Detail Laporan</h1>
    </div>
    <a class="btn btn-soslink-outline btn-sm" href="<?= url('admin/reports', ['sort' => 'latest']) ?>">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar
    </a>
</div>

<?php require __DIR__ . '/partials/report_detail.php'; ?>
