<div class="container-fluid px-0" data-auto-locate>
    <div class="page-header" data-animate>
        <div>
            <div class="section-kicker">Pelaporan kejadian</div>
            <h1 class="admin-page-title mb-1">Buat Laporan Darurat</h1>
            <p class="text-muted small mb-0">Lengkapi informasi kejadian, verifikasi titik lokasi pada peta, lalu konfirmasi pengiriman untuk menerima kode lacak.</p>
        </div>
        <a class="btn btn-soslink-outline btn-sm" href="<?= url('report/track') ?>">
            <i class="bi bi-search me-1" aria-hidden="true"></i>Lacak Laporan
        </a>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <div class="report-progress" aria-label="Tahapan pengisian laporan" data-animate>
                <button class="report-step-btn is-active" type="button" data-report-step="incident" data-step-target="step-incident">
                    <span class="report-step-num">1</span>
                    <span>
                        <span class="report-step-title">Kejadian</span>
                        <span class="report-step-sub">Wajib diisi</span>
                    </span>
                </button>
                <button class="report-step-btn" type="button" data-report-step="location" data-step-target="step-location">
                    <span class="report-step-num">2</span>
                    <span>
                        <span class="report-step-title">Lokasi</span>
                        <span class="report-step-sub">GPS / peta</span>
                    </span>
                </button>
                <button class="report-step-btn" type="button" data-report-step="reporter" data-step-target="step-reporter">
                    <span class="report-step-num">3</span>
                    <span>
                        <span class="report-step-title">Pelapor</span>
                        <span class="report-step-sub">Opsional</span>
                    </span>
                </button>
            </div>

            <form class="admin-card" method="post" action="<?= url('report/store') ?>" data-report-form>
                <?= $csrfField ?>
                <input type="hidden" id="report_latitude" name="latitude" value="<?= e(old('latitude')) ?>">
                <input type="hidden" id="report_longitude" name="longitude" value="<?= e(old('longitude')) ?>">
                <input type="hidden" id="region_manual" name="region_manual" value="<?= e(old('region_manual', '0')) ?>">

                <!-- Tahap 1: Kejadian -->
                <fieldset class="report-fieldset" id="step-incident">
                    <div class="report-fieldset-head">
                        <span class="report-fieldset-idx">01</span>
                        <legend class="report-fieldset-legend">Apa yang terjadi?</legend>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="title">Judul Kejadian <span class="text-danger">*</span></label>
                            <input class="form-control" id="title" name="title" value="<?= old('title') ?>"
                                   minlength="5" maxlength="150"
                                   placeholder="Contoh: Kecelakaan di persimpangan utama" required>
                            <div class="form-hint mt-1">Minimal 5 karakter agar ringkas dan jelas saat ditinjau.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categoryOptions as $option): ?>
                                    <option value="<?= (int) $option['id'] ?>" <?= old('category_id') == (string) $option['id'] ? 'selected' : '' ?>>
                                        <?= e($option['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="severity">Tingkat Keparahan <span class="text-danger">*</span></label>
                            <?php $severityOld = $_SESSION['_old']['severity'] ?? 'medium'; ?>
                            <select class="visually-hidden" id="severity" name="severity" required tabindex="-1" aria-hidden="true">
                                <?php foreach (['low', 'medium', 'high', 'critical'] as $value): ?>
                                    <option value="<?= $value ?>" <?= $severityOld === $value ? 'selected' : '' ?>><?= e(severity_label($value)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="severity-segmented" role="group" aria-label="Pilih tingkat keparahan">
                                <?php foreach (['low', 'medium', 'high', 'critical'] as $value): ?>
                                    <button class="severity-choice <?= $severityOld === $value ? 'is-selected' : '' ?>"
                                            type="button"
                                            data-severity-choice="<?= $value ?>"
                                            aria-pressed="<?= $severityOld === $value ? 'true' : 'false' ?>">
                                        <?= e(severity_label($value)) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-baseline">
                                <label class="form-label" for="description">Deskripsi Kejadian <span class="text-danger">*</span></label>
                                <span class="char-counter" data-desc-counter>0 karakter (minimal 10)</span>
                            </div>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                      minlength="10"
                                      placeholder="Jelaskan kondisi di lokasi, jumlah orang yang terdampak, atau risiko yang terlihat..." required><?= old('description') ?></textarea>
                        </div>
                    </div>
                </fieldset>

                <!-- Tahap 2: Lokasi -->
                <fieldset class="report-fieldset" id="step-location">
                    <div class="report-fieldset-head">
                        <span class="report-fieldset-idx">02</span>
                        <legend class="report-fieldset-legend">Di mana lokasinya?</legend>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <div class="location-detect-card" data-location-card>
                                <div class="location-detect-head">
                                    <div>
                                        <div class="location-detect-kicker">Deteksi GPS &amp; Wilayah</div>
                                        <div class="location-detect-status" data-location-state>
                                            <span class="location-state-dot is-loading" aria-hidden="true"></span>
                                            <span data-location-state-text>Menyiapkan deteksi lokasi...</span>
                                        </div>
                                    </div>
                                    <div class="location-detect-actions">
                                        <button class="btn btn-soslink-outline btn-sm" type="button" data-locate>
                                            <i class="bi bi-crosshair me-1" aria-hidden="true"></i>Deteksi Lokasi Saya
                                        </button>
                                        <button class="btn btn-soslink-outline btn-sm" type="button" data-locate-refresh>
                                            <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i>Perbarui
                                        </button>
                                    </div>
                                </div>

                                <div class="location-detect-grid">
                                    <div class="location-field">
                                        <label class="form-label" for="region_province">Provinsi</label>
                                        <input class="form-control" id="region_province" name="detected_province" type="text" value="<?= e(old('detected_province')) ?>" placeholder="Otomatis dari GPS" readonly data-region-display="provinsi">
                                    </div>
                                    <div class="location-field">
                                        <label class="form-label" for="region_city">Kabupaten/Kota</label>
                                        <input class="form-control" id="region_city" name="detected_city" type="text" value="<?= e(old('detected_city')) ?>" placeholder="Otomatis dari GPS" readonly data-region-display="kabupaten">
                                    </div>
                                    <div class="location-field">
                                        <label class="form-label" for="region_district">Kecamatan</label>
                                        <input class="form-control" id="region_district" name="detected_district" type="text" value="<?= e(old('detected_district')) ?>" placeholder="Otomatis dari GPS" readonly data-region-display="kecamatan">
                                    </div>
                                    <div class="location-field">
                                        <label class="form-label" for="region_village">Kelurahan/Desa</label>
                                        <input class="form-control" id="region_village" name="detected_village" type="text" value="<?= e(old('detected_village')) ?>" placeholder="Otomatis jika tersedia" readonly data-region-display="kelurahan">
                                    </div>
                                </div>

                                <div class="location-meta" aria-label="Detail koordinat">
                                    <span><i class="bi bi-geo-alt" aria-hidden="true"></i> <span data-location-latlng>Koordinat belum tersedia</span></span>
                                    <span><i class="bi bi-bullseye" aria-hidden="true"></i> <span data-location-accuracy>Akurasi belum diketahui</span></span>
                                </div>

                                <div class="mt-3">
                                    <label class="form-label" for="region_id">Wilayah Laporan <span class="text-danger">*</span></label>
                                    <div class="selected-region-pill is-empty" data-selected-region>Belum ada wilayah dipilih. Aktifkan GPS atau pilih manual.</div>
                                    <?php $oldRegionId = (string) old('region_id', ''); ?>
                                    <select class="form-select" id="region_id" name="region_id" data-region-select>
                                        <option value="">Pilih wilayah</option>
                                        <?php foreach ($regionOptions as $option): ?>
                                            <option value="<?= (int) $option['id'] ?>"
                                                    data-region-name="<?= e((string) ($option['name'] ?? '')) ?>"
                                                    data-region-level="<?= e((string) ($option['level'] ?? '')) ?>"
                                                    <?= ($oldRegionId !== '' && $oldRegionId === (string) $option['id']) ? 'selected' : '' ?>>
                                                <?= e((string) ($option['label'] ?? $option['name'] ?? 'Wilayah')) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-hint mt-2" data-region-help>Wilayah disesuaikan otomatis berdasarkan GPS. Anda tetap bisa memilih secara manual.</div>
                                </div>

                                <div class="location-manual-toggle mt-3">
                                    <button class="btn btn-link-clean small" type="button" data-manual-location-toggle aria-expanded="false">
                                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Ubah lokasi manual
                                    </button>
                                    <button class="btn btn-link-clean small" type="button" data-focus-map>
                                        <i class="bi bi-map me-1" aria-hidden="true"></i>Pilih lewat peta
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="address_text">Alamat Lengkap / Detail Alamat</label>
                            <input class="form-control" id="address_text" name="address_text" value="<?= old('address_text') ?>"
                                   placeholder="Nama jalan, patokan, atau detail lokasi" data-address-input>
                            <div class="form-hint mt-1">Alamat terisi otomatis saat lokasi terdeteksi dan tetap dapat disunting.</div>
                        </div>

                        <div class="col-12">
                            <div class="live-location-box">
                                <button class="btn btn-soslink-outline btn-sm live-location-btn" type="button" data-locate>
                                    <i class="bi bi-crosshair me-1" aria-hidden="true"></i>Gunakan Lokasi Saya
                                </button>
                                <div>
                                    <span class="form-hint mb-0 locate-status d-block" data-locate-status role="status" aria-live="polite">
                                        Izinkan akses lokasi agar alamat dan wilayah terisi otomatis, atau klik titik pada peta.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <!-- Tahap 3: Pelapor -->
                <fieldset class="report-fieldset" id="step-reporter">
                    <div class="report-fieldset-head">
                        <span class="report-fieldset-idx">03</span>
                        <legend class="report-fieldset-legend">Siapa yang melapor? <span class="text-muted fw-normal small">(opsional)</span></legend>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="reporter_name">Nama Pelapor</label>
                            <input class="form-control" id="reporter_name" name="reporter_name" value="<?= old('reporter_name', $currentUser['name'] ?? '') ?>" placeholder="Nama Anda (opsional)">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="reporter_phone">Telepon Pelapor</label>
                            <input class="form-control" id="reporter_phone" name="reporter_phone" value="<?= old('reporter_phone', $currentUser['phone'] ?? '') ?>" placeholder="Nomor yang dapat dihubungi">
                        </div>
                    </div>
                </fieldset>

                <div class="d-flex gap-3 flex-wrap align-items-center justify-content-between pt-2 border-top">
                    <span class="form-hint"><i class="bi bi-shield-check me-1" aria-hidden="true"></i>Ringkasan akan ditampilkan untuk konfirmasi sebelum dikirim.</span>
                    <button class="btn btn-soslink" type="submit" data-submit-label="Kirim Laporan">
                        <i class="bi bi-send me-1" aria-hidden="true"></i><span>Kirim Laporan</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="report-map-sticky">
                <div class="map-shell">
                    <div class="map-shell-head">
                        <div class="map-shell-title"><i class="bi bi-geo-alt-fill text-danger" aria-hidden="true"></i>Titik Kejadian</div>
                        <div class="map-shell-meta"><span class="map-live-dot" aria-hidden="true"></span>Pilih di peta</div>
                    </div>
                    <div id="soslink-map" class="map-panel report-map" role="region" aria-label="Peta lokasi kejadian"></div>
                </div>
                <p class="form-hint mt-2 mb-0">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Klik pada peta untuk meletakkan penanda titik kejadian, atau geser penanda untuk koreksi koordinat.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Sebelum Mengirim Laporan -->
<div class="modal fade" id="reportConfirmModal" tabindex="-1" aria-labelledby="reportConfirmLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reportConfirmLabel">
                    <i class="bi bi-clipboard2-check text-primary me-2" aria-hidden="true"></i>Konfirmasi Pengiriman Laporan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Periksa kembali ringkasan berikut sebelum laporan dicatat dan masuk antrean:</p>
                <dl class="report-confirm-dl">
                    <dt>Judul</dt><dd data-confirm-field="title">-</dd>
                    <dt>Keparahan</dt><dd data-confirm-field="severity">-</dd>
                    <dt>Kategori</dt><dd data-confirm-field="category">-</dd>
                    <dt>Wilayah</dt><dd data-confirm-field="region">-</dd>
                    <dt>Alamat</dt><dd data-confirm-field="address">-</dd>
                    <dt>Koordinat</dt><dd data-confirm-field="coords">-</dd>
                </dl>
                <p class="form-hint mt-3 mb-0">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Untuk kondisi kritis yang mengancam jiwa, hubungi langsung nomor darurat publik setempat.
                </p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-soslink-outline btn-sm" type="button" data-bs-dismiss="modal">Periksa lagi</button>
                <button class="btn btn-soslink btn-sm" type="button" id="reportConfirmSubmit">
                    <i class="bi bi-send-check me-1" aria-hidden="true"></i>Ya, kirim laporan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.SOSLINK_MAP = <?= json_encode($mapConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
