<div class="container-fluid px-0" data-auto-locate>
    <div class="page-header" data-animate>
        <div>
            <div class="section-kicker">Peta interaktif</div>
            <h1 class="admin-page-title mb-1">Layanan Terdekat</h1>
            <p class="text-muted small mb-0">Temukan posisi Anda, lihat titik fasilitas pada peta, dan hitung rute tercepat antarlokasi.</p>
        </div>
        <a class="btn btn-soslink-outline btn-sm" href="<?= url('report') ?>">
            <i class="bi bi-send me-1" aria-hidden="true"></i>Buat Laporan
        </a>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8" data-animate-scroll>
            <div class="map-shell">
                <div class="map-shell-head">
                    <div class="map-shell-title">
                        <i class="bi bi-geo-alt-fill text-danger" aria-hidden="true"></i>
                        <span>Peta Fasilitas Darurat</span>
                    </div>
                    <div class="map-shell-meta">
                        <span class="map-live-dot" aria-hidden="true"></span>
                        <span>OpenStreetMap</span>
                    </div>
                </div>

                <div class="map-overlay-bar">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button class="btn btn-soslink btn-sm" type="button" data-locate>
                            <i class="bi bi-crosshair me-1" aria-hidden="true"></i>Gunakan Lokasi Saya
                        </button>
                        <span class="map-area-chip" data-map-area hidden></span>
                    </div>
                    <span class="form-hint mb-0 locate-status" data-locate-status role="status" aria-live="polite">
                        Izinkan akses lokasi agar posisi Anda tampil otomatis.
                    </span>
                </div>

                <div id="soslink-map" class="map-panel" role="region" aria-label="Peta lokasi layanan darurat"></div>
            </div>

            <p class="form-hint mt-2 mb-0">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                Titik biru menandakan posisi perangkat Anda (jika izin lokasi aktif). Informasi bantu; verifikasi ke sumber resmi setempat.
            </p>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-3" data-animate-scroll>
            <!-- Panel Detail Lokasi Terpilih -->
            <div class="map-detail-panel">
                <div class="admin-card-title mb-2">
                    <i class="bi bi-info-circle text-primary" aria-hidden="true"></i>
                    <span>Detail Lokasi</span>
                </div>
                <div id="map-detail">
                    <div class="small text-muted">
                        Pilih titik pada peta atau dari daftar fasilitas di bawah untuk melihat detail dan nomor panggilan.
                    </div>
                </div>
            </div>

            <!-- Form Cari Jalur -->
            <div class="admin-card mb-0">
                <div class="admin-card-title">
                    <i class="bi bi-sign-turn-right text-danger" aria-hidden="true"></i>
                    <span>Cari Jalur</span>
                </div>
                <?php if ($locations === []): ?>
                    <div class="empty-state-sos py-4">
                        <i class="bi bi-geo d-block mb-2" aria-hidden="true"></i>
                        <div class="fw-700 mb-1">Belum ada titik lokasi</div>
                        <div class="small text-muted">Pencarian jalur tersedia setelah titik lokasi terverifikasi ditambahkan.</div>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-3">Pilih titik asal &amp; tujuan (atau klik pin di peta) untuk menggambar rute tercepat antar fasilitas.</p>
                    <form id="route-form" method="post" action="<?= url('map/route') ?>">
                        <?= $csrfField ?>
                        <input type="hidden" id="route_start_lat" name="start_lat" value="">
                        <input type="hidden" id="route_start_lng" name="start_lng" value="">
                        <div class="mb-2">
                            <label class="form-label" for="route_start">Dari</label>
                            <select class="form-select form-select-sm" id="route_start" name="start" required>
                                <option value="">Pilih lokasi awal</option>
                                <option value="gps" data-gps-option hidden>Posisi Saya (GPS)</option>
                                <?php foreach ($locations as $location): ?>
                                    <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="route_end">Ke</label>
                            <select class="form-select form-select-sm" id="route_end" name="end" required>
                                <option value="">Pilih lokasi tujuan</option>
                                <?php foreach ($locations as $location): ?>
                                    <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="route_mode">Preferensi rute</label>
                            <select class="form-select form-select-sm" id="route_mode" name="mode">
                                <option value="distance">Jarak terpendek</option>
                                <option value="hops">Jumlah titik paling sedikit</option>
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-soslink btn-sm flex-grow-1" type="submit">
                                <i class="bi bi-sign-turn-right me-1" aria-hidden="true"></i>Tampilkan Rute
                            </button>
                            <button class="btn btn-soslink-outline btn-sm" type="button" data-route-clear hidden title="Hapus garis rute">
                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                            </button>
                        </div>
                    </form>
                    <div id="route-result" class="mt-3"></div>
                <?php endif; ?>
            </div>

            <!-- Daftar Fasilitas dengan Koordinat -->
            <div class="admin-card mb-0">
                <div class="admin-card-title mb-2">
                    <i class="bi bi-pin-map text-primary" aria-hidden="true"></i>
                    <span>Daftar Fasilitas (<?= count($mapConfig['markers'] ?? []) ?>)</span>
                </div>
                <div id="map-list" class="map-facility-list">
                    <div class="small text-muted">Belum ada fasilitas dengan koordinat yang terdaftar.</div>
                </div>
            </div>

            <!-- Legenda -->
            <div class="admin-card mb-0">
                <div class="admin-card-title mb-2">Legenda</div>
                <div class="small text-muted d-grid gap-2">
                    <div><i class="bi bi-geo-alt-fill text-danger me-2" aria-hidden="true"></i>Fasilitas dengan koordinat</div>
                    <div><i class="bi bi-circle-fill text-primary me-2" style="font-size:.6rem" aria-hidden="true"></i>Posisi perangkat Anda</div>
                    <div><i class="bi bi-sign-turn-right text-primary me-2" aria-hidden="true"></i>Jalur rute antarlokasi</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.SOSLINK_MAP = <?= json_encode($mapConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
