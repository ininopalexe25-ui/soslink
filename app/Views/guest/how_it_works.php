<div class="container py-5">
    <header class="editorial-page-head mb-5" data-animate>
        <div class="section-kicker">Panduan penggunaan</div>
        <h1 class="editorial-page-title mb-2">Cara Kerja SOSLINK</h1>
        <p class="editorial-page-lead mb-0">
            Empat tahapan langsung untuk mengakses bantuan darurat dan memantau laporan kejadian dengan jelas.
        </p>
    </header>

    <div class="dispatch-ledger mb-5">
        <?php
        $steps = [
            ['01', 'PANGGIL', 'Pilih layanan darurat', 'Buka direktori Layanan Darurat dan filter berdasarkan kategori atau wilayah. Nomor publik dapat dihubungi tanpa login.'],
            ['02', 'MASUK', 'Akses akun pribadi', 'Masuk dengan akun terdaftar atau buat akun baru untuk membuka peta fasilitas, pelaporan, dan kontak pribadi.'],
            ['03', 'PETAKAN', 'Cek rute & kirim laporan', 'Temukan fasilitas terdekat, hitung rute tercepat dari posisi GPS, lalu kirim laporan lengkap beserta titik kejadian.'],
            ['04', 'PANTAU', 'Lacak dengan satu kode', 'Simpan kode lacak yang terbit otomatis untuk memantau setiap tahapan penanganan hingga selesai.'],
        ];
        foreach ($steps as [$num, $tag, $stepTitle, $text]): ?>
            <article class="dispatch-step">
                <div class="dispatch-step-top">
                    <span class="dispatch-step-num font-mono"><?= $num ?></span>
                    <span class="dispatch-step-tag font-mono"><?= $tag ?></span>
                </div>
                <h3><?= e($stepTitle) ?></h3>
                <p><?= e($text) ?></p>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pt-4 border-top">
        <div>
            <div class="fw-600 mb-1">Siap menggunakan SOSLINK?</div>
            <div class="small text-muted">Masuk sekarang untuk membuka peta fasilitas dan fitur pelaporan bertahap.</div>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-soslink btn-sm" href="<?= url('login') ?>">
                <span>Masuk Akun</span>
                <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </a>
            <a class="btn btn-soslink-outline btn-sm" href="<?= url('services') ?>">Buka Direktori</a>
        </div>
    </div>
</div>
