<div class="auth-stage">
    <div class="auth-panel" data-animate>
        <div class="auth-panel-head">
            <div class="auth-brand-row mb-3">
                <span class="brand-mark brand-mark--lg" aria-hidden="true">
                    <?php
                    $brandMarkId = 'auth-login';
                    $brandMarkSize = 40;
                    $brandMarkClass = 'brand-mark-svg--live';
                    require __DIR__ . '/../partials/brand_mark.php';
                    ?>
                </span>
                <div>
                    <div class="section-kicker mb-0">Akses akun</div>
                    <h1 class="auth-panel-title mb-0">Masuk ke SOSLINK</h1>
                </div>
            </div>
            <p class="text-muted small mb-0">
                <?= $mode === 'admin'
                    ? 'Masuk ke panel operasional administrator.'
                    : 'Akses peta fasilitas, pelaporan darurat, dan kontak pribadi Anda.' ?>
            </p>
        </div>

        <nav class="auth-segment mb-4" aria-label="Pilih jenis akses">
            <a class="auth-segment-tab <?= $mode === 'user' ? 'is-active' : '' ?>"
               href="<?= url('login') ?>" <?= $mode === 'user' ? 'aria-current="page"' : '' ?>>
                Warga
            </a>
            <a class="auth-segment-tab <?= $mode === 'admin' ? 'is-active' : '' ?>"
               href="<?= url('login/admin') ?>" <?= $mode === 'admin' ? 'aria-current="page"' : '' ?>>
                Administrator
            </a>
        </nav>

        <?php if ($mode === 'admin'): ?>
            <form method="post" action="<?= url('login/admin/store') ?>">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label" for="admin_password">Password Administrator</label>
                    <input class="form-control" type="password" id="admin_password" name="password"
                           autocomplete="current-password" placeholder="Masukkan password admin" required autofocus>
                </div>
                <button class="btn btn-soslink w-100" type="submit">
                    <span>Masuk Panel Admin</span>
                    <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= url('login/store') ?>">
                <?= $csrfField ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email"
                           value="<?= old('email') ?>" placeholder="nama@email.com" autocomplete="email" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password"
                           placeholder="Masukkan password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-soslink w-100" type="submit">
                    <span>Masuk</span>
                    <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </button>
            </form>
        <?php endif; ?>

        <div class="auth-panel-foot">
            <?php if ($mode === 'user'): ?>
                <span>Belum punya akun? <a class="fw-600" href="<?= url('register') ?>">Buat akun</a></span>
            <?php else: ?>
                <span>Bukan administrator? <a class="fw-600" href="<?= url('login') ?>">Masuk sebagai warga</a></span>
            <?php endif; ?>
        </div>
    </div>
</div>
