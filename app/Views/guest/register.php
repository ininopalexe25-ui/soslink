<div class="auth-stage">
    <div class="auth-panel auth-panel--wide" data-animate>
        <div class="auth-panel-head">
            <div class="auth-brand-row mb-3">
                <span class="brand-mark brand-mark--lg" aria-hidden="true">
                    <?php
                    $brandMarkId = 'auth-register';
                    $brandMarkSize = 40;
                    $brandMarkClass = 'brand-mark-svg--live';
                    require __DIR__ . '/../partials/brand_mark.php';
                    ?>
                </span>
                <div>
                    <div class="section-kicker mb-0">Pendaftaran warga</div>
                    <h1 class="auth-panel-title mb-0">Buat Akun SOSLINK</h1>
                </div>
            </div>
            <p class="text-muted small mb-0">
                Catat laporan dengan kode lacak, akses peta rute fasilitas, dan simpan kontak keluarga.
            </p>
        </div>

        <form method="post" action="<?= url('register/store') ?>">
            <?= $csrfField ?>
            <div class="mb-3">
                <label class="form-label" for="name">Nama lengkap <span class="text-danger">*</span></label>
                <input class="form-control" id="name" name="name" value="<?= old('name') ?>" placeholder="Nama lengkap Anda" required autofocus>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="nama@email.com" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="phone">Telepon <span class="text-muted fw-normal">(opsional)</span></label>
                    <input class="form-control" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="08xxxxxxxxxx">
                </div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                    <input class="form-control" type="password" id="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">Konfirmasi password <span class="text-danger">*</span></label>
                    <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="6" placeholder="Ulangi password" required>
                </div>
            </div>
            <button class="btn btn-soslink w-100" type="submit">
                <span>Buat Akun</span>
                <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </button>
        </form>

        <div class="auth-panel-foot">
            <span>Sudah punya akun? <a class="fw-600" href="<?= url('login') ?>">Masuk di sini</a></span>
        </div>
    </div>
</div>
