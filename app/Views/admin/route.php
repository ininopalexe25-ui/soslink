<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Jaringan rute</div>
        <h1 class="admin-page-title mb-1">Kelola Rute</h1>
        <p class="text-muted small mb-0">Kelola jalur dua arah antarlokasi dan uji perhitungan rute pada peta.</p>
    </div>
    <a class="btn btn-soslink-outline btn-sm" href="<?= url('admin/locations') ?>">
        <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Kelola Lokasi
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-7" data-animate-scroll>
        <div class="map-shell">
            <div class="map-shell-head">
                <div class="map-shell-title"><i class="bi bi-signpost-split text-primary" aria-hidden="true"></i>Peta Jaringan Rute</div>
                <div class="map-shell-meta"><?= (int) $nodeCount ?> titik · <?= (int) $edgeCount ?> jalur</div>
            </div>
            <div id="soslink-map" class="map-panel" style="height:440px;min-height:420px"></div>
        </div>

        <?php if ($result !== null): ?>
            <div class="alert alert-success mt-3 mb-0 small">
                <strong>Rute ditemukan.</strong>
                <?php if ($result['distance'] !== null): ?>Jarak <?= e(number_format((float) $result['distance'], 2)) ?> km · <?php endif; ?>
                melewati <?= (int) $result['hops'] ?> titik · <?= e(route_mode_label($result['mode'])) ?>
            </div>
        <?php elseif ($searched): ?>
            <div class="alert alert-warning mt-3 mb-0 small">Rute tidak ditemukan antara kedua lokasi.</div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5" data-animate-scroll>
        <?php if ($locations === []): ?>
            <div class="admin-card">
                <div class="empty-state-sos py-4">
                    <i class="bi bi-geo d-block mb-2" aria-hidden="true"></i>
                    <div class="fw-700 mb-1">Belum ada titik lokasi</div>
                    <div class="small text-muted">Tambahkan lokasi terverifikasi sebelum membuat jalur atau mencari rute.</div>
                    <a class="btn btn-soslink-outline btn-sm mt-3" href="<?= url('admin/locations') ?>">
                        <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>Kelola Lokasi
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="admin-card">
                <div class="admin-card-title">Cari Rute</div>
                <form method="get" action="<?= url('admin/route') ?>">
                    <input type="hidden" name="route" value="admin/route">
                    <div class="mb-2">
                        <label class="form-label">Dari</label>
                        <select class="form-select" name="start" required>
                            <option value="">Pilih lokasi</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= (int) $location['id'] ?>" <?= $start === (int) $location['id'] ? 'selected' : '' ?>><?= e($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Ke</label>
                        <select class="form-select" name="end" required>
                            <option value="">Pilih lokasi</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= (int) $location['id'] ?>" <?= $end === (int) $location['id'] ? 'selected' : '' ?>><?= e($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Preferensi rute</label>
                        <select class="form-select" name="mode">
                            <option value="distance" <?= $mode === 'distance' ? 'selected' : '' ?>>Jarak terpendek</option>
                            <option value="hops" <?= $mode === 'hops' ? 'selected' : '' ?>>Jumlah titik paling sedikit</option>
                        </select>
                    </div>
                    <button class="btn btn-soslink w-100" type="submit"><span>Lihat Rute</span></button>
                </form>

                <?php if ($result !== null): ?>
                    <div class="border-top mt-3 pt-3">
                        <div class="small fw-700 mb-2">Urutan jalur:</div>
                        <?php foreach ($result['locations'] as $index => $location): ?>
                            <div class="d-flex align-items-center gap-2 small mb-1">
                                <span class="priority-pill"><?= $index + 1 ?></span>
                                <span><?= e($location['name']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="admin-card">
                <div class="admin-card-title">Tambah Jalur</div>
                <form method="post" action="<?= url('admin/edge/store') ?>">
                    <?= $csrfField ?>
                    <div class="mb-2">
                        <label class="form-label">Dari lokasi</label>
                        <select class="form-select" name="from_location_id" required>
                            <option value="">Pilih lokasi</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Ke lokasi</label>
                        <select class="form-select" name="to_location_id" required>
                            <option value="">Pilih lokasi</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Jarak (km)</label>
                            <input class="form-control" type="number" step="0.01" min="0.01" name="distance_km" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Waktu (menit)</label>
                            <input class="form-control" type="number" min="1" name="travel_minutes" required>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-soslink w-100" type="submit"><span>Simpan Jalur</span></button>
                </form>
                <p class="form-hint mt-2 mb-0">Jalur berlaku dua arah.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="admin-card mt-4" data-animate-scroll>
    <div class="admin-card-title">Daftar Jalur (<?= count($edges) ?>)</div>
    <?php if ($edges === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-signpost-split d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Belum ada jalur</div>
            <div class="small text-muted">Tambahkan jalur agar rute dapat dihitung.</div>
        </div>
    <?php else: ?>
        <div class="table-responsive-sos">
            <table class="table-soslink">
                <thead><tr><th>Dari</th><th>Ke</th><th>Jarak</th><th>Waktu</th></tr></thead>
                <tbody>
                    <?php foreach ($edges as $edge): ?>
                        <tr>
                            <td><?= e($edge['from_name']) ?></td>
                            <td><?= e($edge['to_name']) ?></td>
                            <td><?= e($edge['distance_km']) ?> km</td>
                            <td><?= (int) $edge['travel_minutes'] ?> menit</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
    window.SOSLINK_MAP = <?= json_encode($mapConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
