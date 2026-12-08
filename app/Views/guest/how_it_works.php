<div class="container py-4 py-lg-5">
    <div class="mb-5" data-animate>
        <div class="section-kicker">Panduan penggunaan</div>
        <h1 class="section-title mb-2">Cara Kerja SOSLINK</h1>
        <p class="lead-muted mb-0">
            Empat tahapan sederhana untuk mengakses informasi darurat dan menyampaikan laporan kejadian dengan jelas.
        </p>
    </div>

    <div class="process-band">
        <?php
        $steps = [
            ['01', 'bi-telephone-fill', 'Pilih layanan', 'Buka halaman Layanan Darurat, lalu filter berdasarkan kategori dan wilayah. Nomor publik dapat langsung dipanggil tanpa login.', true],
            ['02', 'bi-box-arrow-in-right', 'Masuk ke akun', 'Gunakan Login untuk akun yang sudah terdaftar, atau buat akun baru untuk menyimpan data pribadi.', false],
            ['03', 'bi-geo-alt-fill', 'Cek peta & isi laporan', 'Lihat titik fasilitas terdekat, hitung jalur rute, lalu kirim laporan lengkap beserta titik koordinat kejadian.', false],
            ['04', 'bi-clipboard2-check', 'Simpan kode lacak', 'Setelah laporan masuk antrean, simpan kode lacak yang tampil untuk memantau setiap perubahan status.', false],
        ];
        foreach ($steps as [$num, $icon, $cardTitle, $text, $featured]): ?>
            <div class="process-card <?= $featured ? 'process-card--featured' : '' ?>" data-animate-scroll>
                <div class="process-head">
                    <span class="process-index">LANGKAH <?= $num ?></span>
                    <span class="process-icon"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                </div>
                <h3><?= e($cardTitle) ?></h3>
                <p><?= e($text) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="cta-band mt-5" data-animate-scroll>
        <div class="cta-band-inner d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="h4 fw-800 text-white mb-1">Siap mulai menggunakan SOSLINK?</h2>
                <p class="lead-muted small mb-0">Masuk sekarang untuk membuka peta interaktif dan fitur pelaporan.</p>
            </div>
            <a class="btn btn-soslink" href="<?= url('login') ?>">
                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Masuk untuk Memulai
            </a>
        </div>
    </div>
</div>
