<?php if ($selected === null): ?>
    <div class="admin-card" data-animate-scroll>
        <div class="empty-state-sos">
            <i class="bi bi-file-earmark-x d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Laporan tidak ditemukan</div>
            <div class="small text-muted">Laporan mungkin bukan data operasional atau sudah tidak tersedia.</div>
        </div>
    </div>
<?php else: ?>
    <div class="admin-card mb-3" data-animate-scroll>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <div class="section-kicker">Detail laporan warga</div>
                <h2 class="h5 fw-800 mb-1"><?= e($selected['code']) ?> — <?= e($selected['title']) ?></h2>
                <div class="small text-muted">
                    <?= e($selected['category_name']) ?> · <?= e($selected['region_name']) ?> ·
                    <?= e(date('d M Y H:i', strtotime($selected['created_at']))) ?>
                </div>
            </div>
            <span class="status-badge status-<?= e($selected['status']) ?>"><?= e(status_label($selected['status'])) ?></span>
        </div>

        <p class="small report-description"><?= nl2br(e($selected['description'])) ?></p>

        <div class="row g-3 small mb-3 pt-2 border-top">
            <div class="col-md-4"><span class="text-muted d-block">Pelapor</span><strong><?= e($selected['reporter_name'] ?: ($selected['user_name'] ?? 'Anonim')) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Telepon pelapor</span><strong><?= e($selected['reporter_phone'] ?: '-') ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Kategori kejadian</span><strong><?= e($selected['category_name']) ?></strong></div>
            <div class="col-md-6"><span class="text-muted d-block">Lokasi kejadian</span><strong><?= e($selected['location_name'] ?: ($selected['address_text'] ?: $selected['region_name'])) ?></strong></div>
            <div class="col-md-6"><span class="text-muted d-block">Alamat rinci</span><strong><?= e($selected['address_text'] ?: '-') ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Waktu laporan</span><strong><?= e(date('d M Y H:i', strtotime($selected['created_at']))) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Prioritas laporan</span><span class="priority-pill severity-<?= e($selected['severity']) ?>"><?= e(severity_label($selected['severity'])) ?></span></div>
            <div class="col-md-4"><span class="text-muted d-block">Prioritas antrean</span><span class="priority-pill priority-<?= (int) ($selected['priority'] ?? 4) ?>"><?= e(priority_label((int) ($selected['priority'] ?? 4))) ?></span></div>
            <div class="col-md-4"><span class="text-muted d-block">Status laporan</span><strong><?= e(status_label($selected['status'])) ?></strong></div>
            <div class="col-md-8"><span class="text-muted d-block">Koordinat</span><strong><?= $selected['latitude'] !== null && $selected['longitude'] !== null ? e($selected['latitude'] . ', ' . $selected['longitude']) : '-' ?></strong></div>
        </div>

        <p class="form-hint mb-3">
            <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
            Detail pribadi pelapor hanya tersedia untuk Administrator yang berwenang.
        </p>

        <form method="post" action="<?= url('admin/report/status') ?>" class="row g-2 align-items-end pt-3 border-top">
            <?= $csrfField ?>
            <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
            <div class="col-md-3">
                <label class="form-label" for="detail_status">Status administrasi</label>
                <select class="form-select" id="detail_status" name="status" required>
                    <?php foreach (['new', 'queued', 'in_progress', 'resolved', 'rejected'] as $value): ?>
                        <option value="<?= $value ?>" <?= $selected['status'] === $value ? 'selected' : '' ?>><?= e(status_label($value)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7">
                <label class="form-label" for="detail_note">Catatan administrasi</label>
                <input class="form-control" id="detail_note" name="note" maxlength="255" placeholder="Catatan proses internal (opsional)">
            </div>
            <div class="col-md-2"><button class="btn btn-soslink w-100" type="submit"><span>Simpan</span></button></div>
            <div class="col-12">
                <p class="form-hint mb-0 mt-1">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Perubahan status hanya mencatat proses di dalam platform SOSLINK, bukan pengiriman ambulans, polisi, atau petugas lapangan.
                </p>
            </div>
        </form>
    </div>

    <?php if ($mapConfig !== null): ?>
        <div class="admin-card mb-3" data-animate-scroll>
            <div class="admin-card-title">Lokasi Kejadian</div>
            <div class="map-shell">
                <div id="soslink-map" class="map-panel report-map"></div>
            </div>
            <p class="form-hint mb-0 mt-2">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                Peta menggunakan OpenStreetMap sebagai bantu visual; koordinat berasal dari data laporan.
            </p>
        </div>
        <script>
            window.SOSLINK_MAP = <?= json_encode($mapConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        </script>
    <?php endif; ?>

    <div class="admin-card" data-animate-scroll>
        <div class="admin-card-title">Riwayat Perubahan Status</div>
        <?php if ($history === []): ?>
            <div class="empty-state-sos">
                <i class="bi bi-clock-history d-block mb-2" aria-hidden="true"></i>
                <div class="fw-700 mb-1">Belum ada perubahan status</div>
                <div class="small text-muted">Riwayat penindaklanjutan internal akan muncul di sini.</div>
            </div>
        <?php else: ?>
            <?php foreach ($history as $entry): ?>
                <div class="activity-item">
                    <div>
                        <span class="fw-700 small">
                            <?= e(!empty($entry['from_status']) ? status_label($entry['from_status']) : 'Baru') ?>
                            → <?= e(status_label($entry['to_status'])) ?>
                        </span>
                        <?php if ($entry['note'] !== null && $entry['note'] !== ''): ?>
                            <div class="text-muted" style="font-size:.8rem"><?= e($entry['note']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="text-end text-muted" style="font-size:.76rem">
                        <?= e($entry['admin_name'] ?? 'Sistem') ?><br>
                        <?= e(date('d M Y H:i', strtotime($entry['created_at']))) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
