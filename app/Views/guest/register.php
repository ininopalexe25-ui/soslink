<div class="container py-4 py-lg-5" style="max-width: 980px">
    <div class="auth-split" data-animate>
        <div class="auth-brand-panel">
            <div class="auth-brand-inner">
                <div class="section-kicker" style="color:#7CE4F0">Pendaftaran Akun</div>
                <h2 class="mb-3">Siapkan akses bantuan darurat pribadi lebih awal.</h2>
                <p class="mb-0">
                    Dengan akun SOSLINK, Anda dapat melaporkan kejadian darurat, menyimpan kontak keluarga, menandai layanan favorit, serta menyimpan alamat penting.
                </p>
                <ul class="auth-highlights">
                    <li><i class="bi bi-clipboard2-check" aria-hidden="true"></i><span>Riwayat seluruh laporan beserta kode lacak tersimpan otomatis.</span></li>
                    <li><i class="bi bi-telephone-plus" aria-hidden="true"></i><span>Gabungkan nomor publik dengan kontak darurat pribadi Anda.</span></li>
                    <li><i class="bi bi-bookmark-check" aria-hidden="true"></i><span>Simpan lokasi rumah, kantor, atau fasilitas rujukan pilihan.</span></li>
                </ul>
            </div>
            <div class="auth-brand-inner small" style="color:#8FA5BC">
                Help Is Just One Tap Away.
            </div>
        </div>

        <div class="auth-form-panel">
            <div class="mb-4">
                <div class="section-kicker">Bergabung</div>
                <h1 class="h3 fw-800 mb-1">Buat Akun SOSLINK</h1>
                <p class="text-muted small mb-0">Lengkapi data singkat di bawah ini untuk memulai.</p>
            </div>

            <form method="post" action="<?= url('register/store') ?>">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label" for="name">Nama lengkap <span class="text-danger">*</span></label>
                    <input class="form-control" id="name" name="name" value="<?= old('name') ?>" placeholder="Nama lengkap Anda" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="nama@email.com" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Telepon <span class="text-muted fw-normal">(opsional)</span></label>
                    <input class="form-control" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="Nomor aktif yang dapat dihubungi">
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                        <input class="form-control" type="password" id="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Konfirmasi password <span class="text-danger">*</span></label>
                        <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="6" placeholder="Ulangi password" required>
                    </div>
                </div>
                <button class="btn btn-soslink w-100 mt-4" type="submit">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i><span>Daftar</span>
                </button>
            </form>

            <p class="text-center small text-muted mt-4 mb-0">
                Sudah punya akun? <a class="fw-600" href="<?= url('login') ?>">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
