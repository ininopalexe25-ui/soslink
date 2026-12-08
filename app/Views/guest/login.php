<div class="container py-4 py-lg-5" style="max-width: 980px">
    <div class="auth-split" data-animate>
        <div class="auth-brand-panel">
            <div class="auth-brand-inner">
                <div class="section-kicker" style="color:#7CE4F0">Akses Platform</div>
                <h2 class="mb-3">Satu akun untuk peta, pelaporan, dan kontak darurat Anda.</h2>
                <p class="mb-0">
                    Masuk ke SOSLINK untuk melaporkan kejadian secara terstruktur, melacak status tindak lanjut, dan menyimpan kontak maupun lokasi penting.
                </p>

                <ul class="auth-highlights">
                    <li><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Nomor darurat publik tetap terbuka kapan saja melalui tombol SOS di bagian atas.</span></li>
                    <li><i class="bi bi-geo-alt" aria-hidden="true"></i><span>Peta fasilitas dan pencarian jalur terpendek siap diakses setelah masuk.</span></li>
                    <li><i class="bi bi-shield-lock" aria-hidden="true"></i><span>Percobaan masuk dibatasi per sesi untuk menjaga keamanan akun Anda.</span></li>
                </ul>
            </div>

            <div class="auth-brand-inner small" style="color:#8FA5BC">
                Help Is Just One Tap Away.
            </div>
        </div>

        <div class="auth-form-panel">
            <div class="mb-4">
                <div class="section-kicker">Selamat datang kembali</div>
                <h1 class="h3 fw-800 mb-1">Masuk ke SOSLINK</h1>
                <p class="text-muted small mb-0">Pilih jenis akses, lalu masukkan kredensial akun Anda.</p>
            </div>

            <div class="login-choice mb-4" role="group" aria-label="Jenis akses">
                <a class="login-choice-item <?= $mode === 'user' ? 'active' : '' ?>"
                   href="<?= url('login') ?>" <?= $mode === 'user' ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-person-circle d-block mb-1" aria-hidden="true"></i>
                    <strong>Login sebagai User</strong>
                    <span>Email dan password pribadi</span>
                </a>
                <a class="login-choice-item <?= $mode === 'admin' ? 'active' : '' ?>"
                   href="<?= url('login/admin') ?>" <?= $mode === 'admin' ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-shield-lock d-block mb-1" aria-hidden="true"></i>
                    <strong>Login sebagai Admin</strong>
                    <span>Password akun administrator</span>
                </a>
            </div>

            <?php if ($mode === 'admin'): ?>
                <h2 class="h5 fw-800 mb-1">Masuk sebagai Admin</h2>
                <p class="text-muted small mb-3">
                    Identitas administrator ditentukan konfigurasi server. Masukkan password admin Anda.
                </p>
                <form method="post" action="<?= url('login/admin/store') ?>">
                    <?= $csrfField ?>
                    <div class="mb-3">
                        <label class="form-label" for="admin_password">Password Admin</label>
                        <input class="form-control" type="password" id="admin_password" name="password"
                               autocomplete="current-password" placeholder="Masukkan password admin" required autofocus>
                    </div>
                    <button class="btn btn-soslink w-100" type="submit">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i><span>Masuk Admin</span>
                    </button>
                </form>
            <?php else: ?>
                <h2 class="h5 fw-800 mb-1">Masuk sebagai User</h2>
                <p class="text-muted small mb-3">Gunakan email dan password akun yang sudah terdaftar.</p>
                <form method="post" action="<?= url('login/store') ?>">
                    <?= $csrfField ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email"
                               value="<?= old('email') ?>" placeholder="nama@email.com" autocomplete="email" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" type="password" id="password" name="password"
                               placeholder="Masukkan password" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-soslink w-100" type="submit">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i><span>Masuk User</span>
                    </button>
                </form>
                <p class="text-muted small text-center mt-4 mb-0">
                    Belum punya akun? <a class="fw-600" href="<?= url('register') ?>">Daftar di sini</a>.
                </p>
            <?php endif; ?>

            <p class="form-hint text-center mt-4 mb-0">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                Percobaan masuk dibatasi untuk menjaga keamanan akun.
            </p>
        </div>
    </div>
</div>
