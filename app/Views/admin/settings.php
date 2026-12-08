<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Preferensi aplikasi</div>
        <h1 class="admin-page-title mb-1">Pengaturan</h1>
        <p class="text-muted small mb-0">Kelola konfigurasi umum dan parameter tampilan aplikasi SOSLINK.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Daftar Pengaturan (<?= count($settings) ?>)</div>
            <?php if ($settings === []): ?>
                <div class="empty-state-sos">
                    <i class="bi bi-sliders d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada pengaturan</div>
                    <div class="small text-muted">Tambahkan pengaturan untuk menyesuaikan tampilan aplikasi.</div>
                </div>
            <?php else: ?>
                <div class="table-responsive-sos">
                    <table class="table-soslink">
                        <thead><tr><th>Pengaturan</th><th>Nilai</th><th>Kategori</th></tr></thead>
                        <tbody>
                            <?php foreach ($settings as $setting): ?>
                                <tr>
                                    <td class="fw-700"><?= e(setting_label($setting['setting_key'])) ?></td>
                                    <td><?= e($setting['setting_value'] ?? '') ?></td>
                                    <td><span class="status-badge status-new"><?= e(ucfirst($setting['setting_group'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Tambah / Perbarui</div>
            <form method="post" action="<?= url('admin/settings/store') ?>">
                <?= $csrfField ?>
                <div class="mb-2">
                    <label class="form-label">Pengaturan *</label>
                    <input class="form-control" name="setting_key" required maxlength="80" placeholder="Masukkan kunci pengaturan">
                </div>
                <div class="mb-2">
                    <label class="form-label">Nilai</label>
                    <input class="form-control" name="setting_value">
                </div>
                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <input class="form-control" name="setting_group" value="umum">
                </div>
                <button class="btn btn-soslink w-100" type="submit"><span>Simpan Pengaturan</span></button>
            </form>
            <p class="form-hint mt-3 mb-0">
                Gunakan kunci pengaturan yang sudah ada untuk memperbarui nilainya.
            </p>
        </div>
    </div>
</div>
