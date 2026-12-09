<section class="hero" id="home" data-enter>
    <div class="hero-fx-layer" data-hero-fx aria-hidden="true"></div>
    <div class="hero-theme-veil" aria-hidden="true"></div>

    <div class="container hero-inner">
        <div class="row align-items-center g-4 g-xl-5">
            <div class="col-lg-6">
                <div class="hero-eyebrow" data-hero-anim>
                    <span class="hero-eyebrow-rule" aria-hidden="true"></span>
                    <span>SOSLINK · Bantuan Darurat Terpadu 24/7</span>
                </div>

                <h1 class="hero-title">
                    <span class="hero-line hero-line-mask"><span class="hero-line-inner">Menghubungkan warga</span></span>
                    <span class="hero-line hero-line-mask"><span class="hero-line-inner">dengan bantuan darurat,</span></span>
                    <span class="hero-line hero-line-mask"><span class="hero-line-inner"><span class="accent">dalam hitungan detik.</span></span></span>
                </h1>

                <p class="hero-subtitle" data-hero-anim>
                    <strong><?= e($slogan) ?></strong> Akses nomor publik terverifikasi tanpa login, petakan fasilitas sekitar di peta interaktif, dan pantau penanganan laporan dengan satu kode lacak.
                </p>

                <div class="hero-actions" data-hero-anim>
                    <a class="btn btn-soslink" href="<?= url('login') ?>">
                        <span>Masuk &amp; Kirim Laporan</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <button class="btn btn-soslink-outline" type="button" data-bs-toggle="modal" data-bs-target="#sosEmergencyModal">
                        <i class="bi bi-telephone-fill text-danger" aria-hidden="true"></i>
                        <span>Lihat Nomor Darurat</span>
                    </button>
                </div>

                <dl class="hero-ledger" aria-label="Ringkasan layanan" data-hero-anim>
                    <div class="hero-ledger-item">
                        <dt class="hero-ledger-val">24/7</dt>
                        <dd class="hero-ledger-lbl">Akses nomor publik</dd>
                    </div>
                    <div class="hero-ledger-item">
                        <dt class="hero-ledger-val" data-count-to="<?= (int) $serviceCount ?>"><?= (int) $serviceCount ?></dt>
                        <dd class="hero-ledger-lbl">Layanan terdaftar</dd>
                    </div>
                    <div class="hero-ledger-item">
                        <dt class="hero-ledger-val">1 kode</dt>
                        <dd class="hero-ledger-lbl">Jejak status laporan</dd>
                    </div>
                </dl>
            </div>

            <div class="col-lg-6">
                <div class="hero-app-frame hero-console" data-hero-frame aria-label="Konsol panggilan darurat publik SOSLINK">
                    <span class="hud-corner hud-corner--tl" aria-hidden="true"></span>
                    <span class="hud-corner hud-corner--tr" aria-hidden="true"></span>
                    <span class="hud-corner hud-corner--bl" aria-hidden="true"></span>
                    <span class="hud-corner hud-corner--br" aria-hidden="true"></span>

                    <div class="hero-app-head">
                        <div class="hero-app-title">
                            <span class="console-signal" aria-hidden="true"></span>
                            <span>Saluran Darurat Publik</span>
                        </div>
                        <span class="hero-app-meta"><?= (int) $serviceCount ?> terverifikasi</span>
                    </div>

                    <div class="hero-app-list">
                        <?php foreach (array_slice($contacts, 0, 4) as $idx => $contact): ?>
                            <?php
                            $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $contact['phone']);
                            $lowerName = strtolower((string) $contact['name'] . ' ' . (string) ($contact['category_name'] ?? ''));
                            $rowTone = 'is-cyan';
                            if (str_contains($lowerName, 'ambulans') || str_contains($lowerName, 'medis')) {
                                $rowTone = 'is-red';
                            } elseif (str_contains($lowerName, 'pemadam') || str_contains($lowerName, 'bakar')) {
                                $rowTone = 'is-orange';
                            } elseif (str_contains($lowerName, 'polisi') || str_contains($lowerName, 'keamanan')) {
                                $rowTone = 'is-blue';
                            }
                            ?>
                            <a class="hero-app-row <?= $rowTone ?>"
                               href="tel:<?= e($cleanPhone) ?>"
                               aria-label="Panggil <?= e($contact['name']) ?> di <?= e($contact['phone']) ?>">
                                <div class="d-flex align-items-baseline gap-3 min-w-0">
                                    <span class="hero-app-row-idx" aria-hidden="true">0<?= (int) $idx + 1 ?></span>
                                    <div class="min-w-0">
                                        <div class="hero-app-row-name"><?= e($contact['name']) ?></div>
                                        <div class="hero-app-row-sub"><?= e($contact['category_name'] ?? 'Layanan publik 24/7') ?></div>
                                    </div>
                                </div>
                                <div class="hero-app-row-dial">
                                    <span class="hero-app-row-num"><?= e($contact['phone']) ?></span>
                                    <span class="hero-app-row-cta">
                                        <span>Panggil</span>
                                        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="hero-app-foot" data-hero-loop>
                        <div class="hero-loop-head">
                            <div class="min-w-0">
                                <span class="hero-status-label">Jejak 1 kode</span>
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

    <button class="hero-fx-pause" type="button" data-fx-pause aria-pressed="false"
            aria-label="Jeda atau jalankan latar visual tema" title="Jeda atau jalankan latar tema">
        <i class="bi bi-pause-fill" aria-hidden="true"></i>
        <span class="visually-hidden" data-fx-pause-label>Pause scene</span>
    </button>
</section>

<section class="section section-band">
    <div class="container">
        <div class="section-header-split mb-5">
            <div>
                <div class="section-kicker">01 · Alur tanggap cepat</div>
                <h2 class="section-title">Empat tahapan terukur saat kondisi mendesak</h2>
            </div>
            <p class="section-header-aside mb-0">
                Informasi panggilan publik, pemetaan fasilitas, dan pencatatan laporan tersusun langsung tanpa hambatan formulir berlapis.
            </p>
        </div>

        <div class="sos-flow-diagram mb-5" data-flow-diagram>
            <span class="hud-corner hud-corner--tl" aria-hidden="true"></span>
            <span class="hud-corner hud-corner--tr" aria-hidden="true"></span>
            <div class="sos-flow-head">
                <div class="sos-flow-title">
                    <span class="console-signal" aria-hidden="true"></span>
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
                    <path class="flow-base-path" d="M 192 95 L 312 95"/>
                    <path class="flow-base-path" d="M 488 95 L 534 95 Q 546 95 546 83 L 546 46 Q 546 34 558 34 L 602 34"/>
                    <path class="flow-base-path" d="M 488 95 L 602 95"/>
                    <path class="flow-base-path" d="M 488 95 L 534 95 Q 546 95 546 107 L 546 144 Q 546 156 558 156 L 602 156"/>

                    <path class="flow-comet flow-comet--input" data-flow-comet="0" d="M 192 95 L 312 95"/>
                    <path class="flow-comet flow-comet--red" data-flow-comet="1" d="M 488 95 L 534 95 Q 546 95 546 83 L 546 46 Q 546 34 558 34 L 602 34"/>
                    <path class="flow-comet flow-comet--primary" data-flow-comet="2" d="M 488 95 L 602 95"/>
                    <path class="flow-comet flow-comet--success" data-flow-comet="3" d="M 488 95 L 534 95 Q 546 95 546 107 L 546 144 Q 546 156 558 156 L 602 156"/>

                    <g class="flow-node-box" data-flow-node="0">
                        <rect x="14" y="57" width="178" height="76" rx="10" class="flow-card-bg"/>
                        <rect x="14" y="69" width="3.5" height="52" rx="1.75" class="flow-bar-red"/>
                        <text x="32" y="90" class="flow-node-title">Laporan Warga</text>
                        <text x="32" y="110" class="flow-node-sub">GPS, wilayah &amp; urgensi</text>
                    </g>

                    <g class="flow-node-box flow-node-hub" data-flow-node="hub">
                        <rect x="312" y="52" width="176" height="86" rx="12" class="flow-hub-bg"/>
                        <text x="400" y="90" text-anchor="middle" class="flow-hub-title">SOSLINK</text>
                        <text x="400" y="110" text-anchor="middle" class="flow-hub-sub">Pusat Koordinasi</text>
                    </g>

                    <g class="flow-node-box" data-flow-node="1">
                        <rect x="602" y="10" width="224" height="48" rx="9" class="flow-card-bg"/>
                        <circle cx="622" cy="34" r="4.5" class="flow-dot-red"/>
                        <text x="636" y="31" class="flow-node-title">Panggilan Publik</text>
                        <text x="636" y="47" class="flow-node-sub">119 · 113 · 110 · 134</text>
                    </g>

                    <g class="flow-node-box" data-flow-node="2">
                        <rect x="602" y="71" width="224" height="48" rx="9" class="flow-card-bg"/>
                        <circle cx="622" cy="95" r="4.5" class="flow-dot-primary"/>
                        <text x="636" y="92" class="flow-node-title">Peta Fasilitas</text>
                        <text x="636" y="108" class="flow-node-sub">Titik &amp; jalur tercepat</text>
                    </g>

                    <g class="flow-node-box" data-flow-node="3">
                        <rect x="602" y="132" width="224" height="48" rx="9" class="flow-card-bg"/>
                        <circle cx="622" cy="156" r="4.5" class="flow-dot-success"/>
                        <text x="636" y="153" class="flow-node-title">Kode Lacak</text>
                        <text x="636" y="169" class="flow-node-sub">Pantau progres real-time</text>
                    </g>
                </svg>
            </div>
        </div>

        <ol class="dispatch-ledger" aria-label="Empat langkah alur bantuan">
            <li class="dispatch-step">
                <div class="dispatch-step-top">
                    <span class="dispatch-step-num">01</span>
                    <span class="dispatch-step-verb">Panggil</span>
                </div>
                <h3>Hubungi nomor darurat publik</h3>
                <p>Nomor ambulans, pemadam, dan polisi selalu terbuka untuk semua warga tanpa perlu masuk akun.</p>
            </li>

            <li class="dispatch-step">
                <div class="dispatch-step-top">
                    <span class="dispatch-step-num">02</span>
                    <span class="dispatch-step-verb">Temukan</span>
                </div>
                <h3>Petakan fasilitas terdekat</h3>
                <p>Kenali titik layanan sekitar dan jalur terpendek langsung dari posisi kejadian Anda di peta.</p>
            </li>

            <li class="dispatch-step">
                <div class="dispatch-step-top">
                    <span class="dispatch-step-num">03</span>
                    <span class="dispatch-step-verb">Laporkan</span>
                </div>
                <h3>Catat detail kejadian</h3>
                <p>Kirim laporan terstruktur beserta tingkat urgensi, deskripsi singkat, dan titik koordinat GPS.</p>
            </li>

            <li class="dispatch-step">
                <div class="dispatch-step-top">
                    <span class="dispatch-step-num">04</span>
                    <span class="dispatch-step-verb">Pantau</span>
                </div>
                <h3>Lacak dengan satu kode</h3>
                <p>Ikuti setiap perubahan status penanganan laporan secara transparan memakai satu kode unik.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section section-editorial" id="about">
    <div class="container">
        <div class="editorial-statement-wrap mb-5">
            <div class="section-kicker">02 · Tentang SOSLINK</div>
            <p class="word-highlight-statement mb-0" data-word-highlight>
                Satu platform terpadu untuk <strong>nomor darurat publik</strong>, pemetaan fasilitas sekitar, dan pelaporan warga dengan <strong>kode lacak transparan</strong>.
            </p>
        </div>

        <div class="row g-5 align-items-start pt-3">
            <div class="col-lg-5">
                <h2 class="section-title mb-3">Dirancang untuk kejelasan saat waktu terbatas</h2>
                <p class="lead-muted mb-4">
                    SOSLINK menyatukan nomor layanan publik, titik fasilitas pada peta, serta pencatatan laporan warga agar informasi penting langsung terbaca dalam situasi mendesak.
                </p>
                <div class="about-goal">
                    <div class="about-goal-kicker">Tujuan utama</div>
                    <p class="mb-0">
                        Mempercepat akses informasi darurat bagi masyarakat, mempermudah pelaporan dengan kode lacak yang jelas, dan menjaga urutan penanganan berdasarkan urgensi.
                    </p>
                </div>
                <a class="btn btn-soslink-outline mt-4" href="<?= url('about') ?>">
                    <span>Pelajari arsitektur layanan</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="col-lg-7">
                <div class="problem-head mb-3">
                    <h3 class="h5 mb-1">Empat hambatan yang diselesaikan</h3>
                    <p class="text-muted small mb-0">Masalah lapangan yang paling sering memperlambat penanganan warga.</p>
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

<section class="closing-band">
    <div class="closing-band-atmosphere" aria-hidden="true"></div>
    <div class="container closing-band-inner">
        <div class="row align-items-end g-4">
            <div class="col-lg-8">
                <div class="section-kicker closing-kicker">03 · Mulai sekarang</div>
                <h2 class="closing-title mb-3">Siap memakai SOSLINK untuk kebutuhan darurat Anda?</h2>
                <p class="closing-lead mb-0">
                    Masuk untuk membuka peta layanan, mengirim laporan bertahap dengan deteksi wilayah GPS, serta menyimpan kontak darurat pribadi Anda.
                </p>
            </div>
            <div class="col-lg-4 d-flex gap-2 flex-wrap justify-content-lg-end">
                <a class="btn btn-soslink" href="<?= url('login') ?>">
                    <span>Masuk &amp; Kirim Laporan</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
                <a class="btn btn-soslink-outline" href="<?= url('services') ?>">
                    <span>Buka Direktori</span>
                </a>
            </div>
        </div>
    </div>
</section>
