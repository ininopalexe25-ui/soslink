<div class="page-header" data-animate>
    <div>
        <div class="section-kicker">Akses pengguna</div>
        <h1 class="admin-page-title mb-1">Kelola Pengguna</h1>
        <p class="text-muted small mb-0">Atur hak akses dan status aktif akun terdaftar pada platform.</p>
    </div>
</div>

<div class="admin-card" data-animate-scroll>
    <div class="table-toolbar">
        <div class="admin-card-title mb-0">Daftar Akun (<?= count($users) ?>)</div>
        <div class="d-flex gap-2 align-items-end flex-wrap">
            <?php if ($users !== []): ?>
                <div class="table-search-wrap">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="form-control form-control-sm" type="search" data-table-search="#adminUsersTable" placeholder="Saring cepat di tabel..." aria-label="Saring cepat daftar akun">
                </div>
            <?php endif; ?>
            <form method="get" action="<?= url('admin/users') ?>" class="d-flex gap-2 align-items-end flex-wrap">
                <input type="hidden" name="route" value="admin/users">
                <div>
                    <label class="visually-hidden" for="user_role_filter">Peran</label>
                    <select class="form-select form-select-sm" id="user_role_filter" name="role">
                        <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>User</option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="" <?= $role === '' ? 'selected' : '' ?>>Semua peran</option>
                    </select>
                </div>
                <div>
                    <label class="visually-hidden" for="user_search_q">Cari</label>
                    <input class="form-control form-control-sm" id="user_search_q" type="search" name="q" value="<?= e($search) ?>" placeholder="Nama, email, atau telepon">
                </div>
                <button class="btn btn-sm btn-soslink-outline" type="submit">Cari</button>
            </form>
        </div>
    </div>

    <?php if ($users === []): ?>
        <div class="empty-state-sos">
            <i class="bi bi-people d-block mb-2" aria-hidden="true"></i>
            <div class="fw-700 mb-1">Tidak ada akun yang cocok</div>
            <div class="small text-muted">Ubah kata kunci pencarian atau filter peran.</div>
        </div>
    <?php else: ?>
        <div class="table-responsive-sos">
            <table class="table-soslink" id="adminUsersTable">
                <thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Hak akses</th><th>Status</th><th>Bergabung</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="fw-700"><?= e($user['name']) ?></td>
                            <td><?= e($user['email']) ?></td>
                            <td><?= e($user['phone'] ?: '-') ?></td>
                            <td>
                                <form method="post" action="<?= url('admin/user/role') ?>" class="d-flex gap-1">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <select class="form-select form-select-sm" name="role_id" style="width:auto">
                                        <?php foreach ($roles as $roleItem): ?>
                                            <option value="<?= (int) $roleItem['id'] ?>" <?= (int) $user['role_id'] === (int) $roleItem['id'] ? 'selected' : '' ?>><?= e(role_label($roleItem['name'])) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-soslink-outline" type="submit">Ubah</button>
                                </form>
                            </td>
                            <td>
                                <form method="post" action="<?= url('admin/user/active') ?>">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="active" value="<?= (int) $user['is_active'] === 1 ? '0' : '1' ?>">
                                    <button class="status-badge <?= (int) $user['is_active'] === 1 ? 'status-resolved' : 'status-rejected' ?>" type="submit" style="border:0;cursor:pointer">
                                        <?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="text-muted small"><?= e(date('d M Y', strtotime($user['created_at']))) ?></td>
                            <td>
                                <?php if ((int) $user['id'] === (int) ($currentUser['id'] ?? 0)): ?>
                                    <span class="status-badge status-new">Akun Anda</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
