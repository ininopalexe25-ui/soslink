<section class="hero" id="home">
    <div class="container hero-inner">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6">
                <div class="hero-kicker" data-hero-anim>
                    <span>Informasi &amp; pelaporan darurat · terbuka 24/7</span>
                </div>

                <h1 class="hero-title">
                    <span class="hero-brand" data-hero-anim><span class="brand-sos">SOS</span><span class="brand-link">LINK</span></span>
                    <span class="hero-line hero-line-mask"><span class="hero-line-inner">Menghubungkan warga</span></span>
                    <span class="hero-line hero-line-mask"><span class="hero-line-inner">dengan <span class="accent">bantuan darurat,</span></span></span>
                    <span class="hero-line hero-line-mask"><span class="hero-line-inner">dalam hitungan detik.</span></span>
                </h1>

                <p class="hero-subtitle" data-hero-anim>
                    <strong><?= e($slogan) ?></strong> Akses nomor publik terverifikasi tanpa login, temukan titik fasilitas terdekat pada peta interaktif, dan kirim laporan kejadian yang dapat dipantau lewat satu kode lacak.
                </p>

                <div class="hero-actions" data-hero-anim>
                    <a class="btn btn-soslink" href="<?= url('login') ?>">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Masuk &amp; Lapor
                    </a>
                    <button class="btn btn-soslink-outline" type="button" data-bs-toggle="modal" data-bs-target="#sosEmergencyModal">
                        <i class="bi bi-telephone-fill me-1 text-danger" aria-hidden="true"></i>Lihat Nomor Darurat
                    </button>
                </div>

                <div class="hero-metrics" aria-label="Ringkasan layanan" data-hero-anim>
                    <div class="hero-metric">
                        <span class="hero-metric-value">24/7</span>
                        <span class="hero-metric-label">Akses informasi darurat</span>
                    </div>
                    <div class="hero-metric">
                        <span class="hero-metric-value"><?= (int) $serviceCount ?></span>
                        <span class="hero-metric-label">Layanan terdaftar</span>
                    </div>
                    <div class="hero-metric">
                        <span class="hero-metric-value">1 kode</span>
                        <span class="hero-metric-label">Lacak status laporan</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hero-app-frame" data-hero-frame aria-label="Pratinjau direktori panggilan darurat SOSLINK">
                    <div class="hero-app-head">
                        <div class="hero-app-title">
                            <span class="hero-app-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            <span>Nomor Darurat Publik</span>
                        </div>
                        <span class="hero-app-meta"><?= (int) $serviceCount ?> layanan terdaftar</span>
                    </div>

                    <div class="hero-app-list">
                        <?php foreach (array_slice($contacts, 0, 4) as $contact): ?>
                            <?php
                            $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $contact['phone']);
                            $lowerName = strtolower((string) $contact['name'] . ' ' . (string) ($contact['category_name'] ?? ''));
                            $rowIcon = 'bi-life-preserver';
                            $rowTone = 'is-cyan';
                            if (str_contains($lowerName, 'ambulans') || str_contains($lowerName, 'medis')) {
                                $rowIcon = 'bi-heart-pulse-fill';
                                $rowTone = 'is-red';
                            } elseif (str_contains($lowerName, 'pemadam') || str_contains($lowerName, 'bakar')) {
                                $rowIcon = 'bi-fire';
                                $rowTone = 'is-orange';
                            } elseif (str_contains($lowerName, 'polisi') || str_contains($lowerName, 'keamanan')) {
                                $rowIcon = 'bi-shield-fill';
                                $rowTone = 'is-blue';
                            }
                            ?>
                            <a class="hero-app-row"
                               href="tel:<?= e($cleanPhone) ?>"
                               aria-label="Panggil <?= e($contact['name']) ?> di <?= e($contact['phone']) ?>">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="hero-app-row-icon <?= $rowTone ?>" aria-hidden="true">
                                        <i class="bi <?= $rowIcon ?>"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="hero-app-row-name"><?= e($contact['name']) ?></div>
                                        <div class="hero-app-row-sub"><?= e($contact['category_name'] ?? 'Layanan publik 24/7') ?></div>
                                    </div>
                                </div>
                                <div class="hero-app-row-dial">
                                    <span class="hero-app-row-num"><?= e($contact['phone']) ?></span>
                                    <span class="hero-app-row-cta">Panggil</span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="hero-app-foot" data-hero-loop>
                        <div class="hero-loop-head">
                            <div class="min-w-0">
                                <span class="hero-status-label">Alur 1 kode lacak</span>
                                <span class="hero-loop-caption" data-hero-loop-caption>Penanganan selesai tercatat</span>
                            </div>
                            <button class="btn-loop-pause" type="button" data-loop-pause aria-pressed="false"
                                    aria-label="Jeda atau lanjutkan animasi status" title="Jeda atau lanjutkan animasi">
                                <i class="bi bi-pause-fill" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div class="hero-loop-track" aria-hidden="true">
                            <div class="hero-loop-fill" data-hero-loop-fill></div>
                        </div>

                        <div class="hero-status-strip" aria-label="Tahapan pemantauan laporan">
                            <div class="hero-status-steps">
                                <span class="hero-status-chip is-done" data-loop-step="0">Baru</span>
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                <span class="hero-status-chip is-done" data-loop-step="1">Antrean</span>
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                <span class="hero-status-chip is-done" data-loop-step="2">Diproses</span>
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                <span class="hero-status-chip is-active" data-loop-step="3">Selesai</span>
                            </div>
                            <a class="hero-app-link" href="<?= url('services') ?>">
                                <span>Semua layanan</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-grey">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <div class="section-kicker">Alur tanggap cepat</div>
                <h2 class="section-title">Empat langkah yang terukur saat kondisi mendesak</h2>
            </div>
            <p class="text-muted small mb-0" style="max-width: 360px">
                Dirancang agar informasi penting langsung terlihat tanpa hambatan formulir berlapis.
            </p>
        </div>

        <div class="sos-flow-diagram mb-4" data-flow-diagram>
            <div class="sos-flow-head">
                <div class="sos-flow-title">
                    <i class="bi bi-diagram-3-fill text-primary" aria-hidden="true"></i>
                    <span>Alur Koordinasi Respons SOSLINK</span>
                </div>
                <button class="btn-diagram-pause" type="button" data-diagram-pause aria-pressed="false"
                        aria-label="Jeda atau lanjutkan animasi alur" title="Jeda atau lanjutkan animasi">
                    <i class="bi bi-pause-fill" aria-hidden="true"></i>
                </button>
            </div>
            <div class="sos-flow-stage">
                <svg class="sos-flow-svg" viewBox="0 0 840 190" fill="none" xmlns="http://www.w3.org/2000/svg"
                     role="img" aria-label="Diagram alur laporan warga menuju SOSLINK lalu terhubung ke panggilan publik, peta fasilitas, dan kode lacak">
                    <!-- Base hairline paths -->
                    <path class="flow-base-path" d="M 192 95 L 312 95"/>
                    <path class="flow-base-path" d="M 488 95 L 534 95 Q 546 95 546 83 L 546 46 Q 546 34 558 34 L 602 34"/>
                    <path class="flow-base-path" d="M 488 95 L 602 95"/>
                    <path class="flow-base-path" d="M 488 95 L 534 95 Q 546 95 546 107 L 546 144 Q 546 156 558 156 L 602 156"/>

                    <!-- Animated luminous comet pulses -->
                    <path class="flow-comet flow-comet--input" data-flow-comet="0" d="M 192 95 L 312 95"/>
                    <path class="flow-comet flow-comet--red" data-flow-comet="1" d="M 488 95 L 534 95 Q 546 95 546 83 L 546 46 Q 546 34 558 34 L 602 34"/>
                    <path class="flow-comet flow-comet--primary" data-flow-comet="2" d="M 488 95 L 602 95"/>
                    <path class="flow-comet flow-comet--success" data-flow-comet="3" d="M 488 95 L 534 95 Q 546 95 546 107 L 546 144 Q 546 156 558 156 L 602 156"/>

                    <!-- Input Node -->
                    <g class="flow-node-box" data-flow-node="0">
                        <rect x="14" y="57" width="178" height="76" rx="12" class="flow-card-bg"/>
                        <rect x="14" y="69" width="4" height="52" rx="2" class="flow-bar-red"/>
                        <text x="32" y="90" class="flow-node-title">Laporan Warga</text>
                        <text x="32" y="110" class="flow-node-sub">GPS, wilayah &amp; urgensi</text>
                    </g>

                    <!-- Core Hub Node -->
                    <g class="flow-node-box flow-node-hub" data-flow-node="hub">
                        <rect x="312" y="52" width="176" height="86" rx="14" class="flow-hub-bg"/>
                        <text x="400" y="90" text-anchor="middle" class="flow-hub-title">SOSLINK</text>
                        <text x="400" y="110" text-anchor="middle" class="flow-hub-sub">Pusat Koordinasi</text>
                    </g>

                    <!-- Output Lane 1 -->
                    <g class="flow-node-box" data-flow-node="1">
                        <rect x="602" y="10" width="224" height="48" rx="10" class="flow-card-bg"/>
                        <circle cx="622" cy="34" r="5" class="flow-dot-red"/>
                        <text x="636" y="31" class="flow-node-title">Panggilan Publik</text>
                        <text x="636" y="47" class="flow-node-sub">119 · 113 · 110 · 134</text>
                    </g>

                    <!-- Output Lane 2 -->
                    <g class="flow-node-box" data-flow-node="2">
                        <rect x="602" y="71" width="224" height="48" rx="10" class="flow-card-bg"/>
                        <circle cx="622" cy="95" r="5" class="flow-dot-primary"/>
                        <text x="636" y="92" class="flow-node-title">Peta Fasilitas</text>
                        <text x="636" y="108" class="flow-node-sub">Titik &amp; jalur tercepat</text>
                    </g>

                    <!-- Output Lane 3 -->
                    <g class="flow-node-box" data-flow-node="3">
                        <rect x="602" y="132" width="224" height="48" rx="10" class="flow-card-bg"/>
                        <circle cx="622" cy="156" r="5" class="flow-dot-success"/>
                        <text x="636" y="153" class="flow-node-title">Kode Lacak</text>
                        <text x="636" y="169" class="flow-node-sub">Pantau progres real-time</text>
                    </g>
                </svg>
            </div>
        </div>

        <div class="process-band">
            <div class="process-card">
                <div class="process-head">
                    <span class="process-index">01 · PANGGIL</span>
                    <span class="process-icon is-red"><i class="bi bi-telephone-fill" aria-hidden="true"></i></span>
                </div>
                <h3>Hubungi nomor darurat publik</h3>
                <p>Nomor penting seperti ambulans, pemadam, dan polisi selalu terbuka untuk semua warga tanpa perlu login.</p>
            </div>

            <div class="process-card">
                <div class="process-head">
                    <span class="process-index">02 · TEMUKAN</span>
                    <span class="process-icon is-blue"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i></span>
                </div>
                <h3>Petakan fasilitas terdekat</h3>
                <p>Kenali lokasi layanan sekitar dan lihat jalur terpendek dari titik posisi Anda di peta.</p>
            </div>

            <div class="process-card">
                <div class="process-head">
                    <span class="process-index">03 · LAPORKAN</span>
                    <span class="process-icon is-cyan"><i class="bi bi-send-fill" aria-hidden="true"></i></span>
                </div>
                <h3>Catat detail kejadian</h3>
                <p>Kirim laporan terstruktur lengkap dengan tingkat keparahan, deskripsi, dan titik koordinat.</p>
            </div>

            <div class="process-card">
                <div class="process-head">
                    <span class="process-index">04 · PANTAU</span>
                    <span class="process-icon is-green"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                </div>
                <h3>Lacak dengan satu kode</h3>
                <p>Pantau setiap perubahan status penanganan laporan secara transparan menggunakan kode lacak.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" id="about">
    <div class="container">
        <div class="mb-5">
            <div class="section-kicker">Tentang SOSLINK</div>
            <p class="word-highlight-statement mb-0" data-word-highlight>
                Satu platform terpadu untuk <strong>nomor darurat publik</strong>, pemetaan fasilitas sekitar, dan pelaporan warga dengan <strong>kode lacak transparan</strong>.
            </p>
        </div>

        <div class="row g-5 align-items-start">
            <div class="col-lg-5">
                <h2 class="section-title mb-3">Satu tempat untuk informasi dan pelaporan darurat</h2>
                <p class="lead-muted mb-3">
                    SOSLINK menyatukan nomor layanan publik, titik fasilitas pada peta, serta pencatatan laporan warga agar informasi penting lebih mudah dicari dan dipantau.
                </p>
                <div class="about-goal">
                    <div class="small fw-800 text-danger text-uppercase mb-1" style="letter-spacing:.06em">Tujuan kami</div>
                    <p class="text-muted small mb-0">
                        Mempercepat akses informasi darurat bagi masyarakat, mempermudah pelaporan dengan kode lacak yang jelas, dan menjaga urutan penanganan laporan berdasarkan urgensi.
                    </p>
                </div>
                <a class="btn btn-soslink-outline mt-4" href="<?= url('about') ?>">
                    <span>Pelajari lebih lanjut</span>
                    <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>

            <div class="col-lg-7">
                <div class="mb-3">
                    <h3 class="h5 fw-800 mb-1">Permasalahan yang ingin diselesaikan</h3>
                    <p class="text-muted small mb-0">Empat hambatan utama yang sering menghambat warga saat kejadian darurat.</p>
                </div>
                <div class="problem-list">
                    <?php
                    $problems = [
                        ['01', 'Informasi tersebar di banyak kanal', 'Nomor dan layanan darurat sering kali harus dicari satu per satu saat waktu sangat terbatas.'],
                        ['02', 'Lokasi kejadian dan fasilitas belum terpetakan', 'Menentukan titik lokasi akurat serta jalur menuju fasilitas terdekat kerap membingungkan warga.'],
                        ['03', 'Laporan tidak memiliki jejak status', 'Tanpa kode lacak yang tercatat rapi, pelapor kesulitan mengetahui sejauh mana laporannya ditindaklanjuti.'],
                        ['04', 'Urutan prioritas penanganan tidak konsisten', 'Kejadian dengan tingkat urgensi tinggi perlu diurutkan secara jelas agar segera diproses lebih dahulu.'],
                    ];
                    foreach ($problems as [$num, $cardTitle, $text]): ?>
                        <div class="problem-row">
                            <div class="problem-num"><?= $num ?></div>
                            <div>
                                <h3><?= e($cardTitle) ?></h3>
                                <p><?= e($text) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="cta-band">
            <div class="cta-band-inner row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="section-kicker cta-band-kicker">Mulai sekarang</div>
                    <h2 class="section-title mb-2">Siap memakai SOSLINK untuk kebutuhan darurat Anda?</h2>
                    <p class="lead-muted mb-0">
                        Masuk untuk membuka peta layanan, mengirim laporan bertahap, serta menyimpan kontak darurat dan lokasi penting pribadi Anda.
                    </p>
                </div>
                <div class="col-lg-4 d-flex gap-2 flex-wrap justify-content-lg-end">
                    <a class="btn btn-soslink" href="<?= url('login') ?>">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Masuk &amp; Lapor
                    </a>
                    <a class="btn btn-soslink-outline" href="<?= url('register') ?>">Buat Akun</a>
                </div>
            </div>
        </div>
    </div>
</section>
