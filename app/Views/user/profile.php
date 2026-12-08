<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Akun</div>
        <h1 class="admin-page-title mb-1">Profil &amp; Pengaturan</h1>
        <p class="text-muted small mb-0">Perbarui identitas pribadi serta keamanan kata sandi akun Anda.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Data Pribadi</div>
            <form method="post" action="<?= url('user/profile/store') ?>">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label" for="profile_name">Nama lengkap <span class="text-danger">*</span></label>
                    <input class="form-control" id="profile_name" name="name" value="<?= e($profile['name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="profile_email">Email</label>
                    <input class="form-control" id="profile_email" value="<?= e($profile['email']) ?>" disabled>
                    <div class="form-hint mt-1">Email akun tidak dapat diubah melalui halaman ini.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="profile_phone">Telepon</label>
                    <input class="form-control" id="profile_phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>" placeholder="Nomor yang dapat dihubungi">
                </div>
                <button class="btn btn-soslink" type="submit">
                    <i class="bi bi-check2 me-1" aria-hidden="true"></i><span>Simpan Perubahan</span>
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <div class="admin-card">
            <div class="admin-card-title">Ubah Password</div>
            <form method="post" action="<?= url('user/profile/store') ?>">
                <?= $csrfField ?>
                <input type="hidden" name="name" value="<?= e($profile['name']) ?>">
                <input type="hidden" name="phone" value="<?= e($profile['phone'] ?? '') ?>">
                <div class="mb-3">
                    <label class="form-label" for="new_password">Password baru</label>
                    <input class="form-control" id="new_password" type="password" name="password" minlength="6" placeholder="Minimal 6 karakter">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="confirm_password">Konfirmasi password</label>
                    <input class="form-control" id="confirm_password" type="password" name="password_confirmation" minlength="6" placeholder="Ulangi password baru">
                </div>
                <button class="btn btn-soslink-outline w-100" type="submit"><span>Perbarui Password</span></button>
            </form>
            <p class="form-hint mt-3 mb-0">Kosongkan kedua kolom jika tidak ingin mengganti password.</p>
        </div>
    </div>
</div>
