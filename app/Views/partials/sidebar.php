<?php
$sidebarRole = $currentUser['role_name'] ?? null;
$sidebarTitle = $sidebarRole === 'admin' ? 'Panel Admin' : 'Ruang Pengguna';

$sidebarGroups = $sidebarRole === 'admin'
    ? [
        'Operasional' => [
            'admin/overview' => ['bi-speedometer2', 'Ringkasan'],
            'admin/incoming' => ['bi-inbox', 'Laporan Masuk'],
            'admin/queue' => ['bi-list-ol', 'Antrean'],
            'admin/reports' => ['bi-clipboard-data', 'Kelola Laporan'],
        ],
        'Data' => [
            'admin/services' => ['bi-life-preserver', 'Layanan Darurat'],
            'admin/locations' => ['bi-geo-alt', 'Lokasi & Wilayah'],
            'admin/route' => ['bi-signpost-split', 'Kelola Rute'],
        ],
        'Sistem' => [
            'admin/users' => ['bi-people', 'Pengguna'],
            'admin/activity' => ['bi-clock-history', 'Riwayat Aktivitas'],
            'admin/settings' => ['bi-sliders2', 'Pengaturan'],
        ],
    ]
    : [
        'Utama' => [
            'user/dashboard' => ['bi-speedometer2', 'Ringkasan'],
            'user/reports' => ['bi-clipboard2', 'Laporan Saya'],
            'map' => ['bi-geo-alt', 'Peta'],
            'report' => ['bi-send', 'Lapor Baru'],
        ],
        'Pribadi' => [
            'user/contacts' => ['bi-telephone', 'Kontak Saya'],
            'user/saved' => ['bi-bookmark', 'Tempat Tersimpan'],
            'user/favorites' => ['bi-star', 'Layanan Favorit'],
            'user/profile' => ['bi-person', 'Profil'],
        ],
    ];

$userInitial = strtoupper(substr(trim((string) ($currentUser['name'] ?? 'S')), 0, 1) ?: 'S');
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Navigasi <?= e($sidebarTitle) ?>">
    <div class="sidebar-head">
        <span class="sidebar-title"><?= e($sidebarTitle) ?></span>
        <button class="sidebar-icon-btn sidebar-close" type="button" data-sidebar-close
                aria-label="Tutup menu">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($sidebarGroups as $groupLabel => $links): ?>
            <div class="sidebar-group">
                <div class="sidebar-group-label"><?= e($groupLabel) ?></div>
                <div class="nav flex-column">
                    <?php foreach ($links as $route => [$icon, $label]): ?>
                        <?php
                        $isActive = $currentRoute === $route
                            || ($route === 'admin/reports' && $currentRoute === 'admin/report/detail')
                            || ($route === 'user/reports' && $currentRoute === 'report/track');
                        ?>
                        <a class="nav-link <?= $isActive ? 'active' : '' ?>"
                           href="<?= url($route) ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i class="bi <?= $icon ?>" aria-hidden="true"></i>
                            <span class="sidebar-label"><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-foot">
        <div class="sidebar-user">
            <span class="sidebar-user-avatar" aria-hidden="true"><?= e($userInitial) ?></span>
            <div class="sidebar-user-meta">
                <div class="sidebar-user-name"><?= e($currentUser['name'] ?? 'SOSLINK') ?></div>
                <div class="sidebar-user-role"><?= e($sidebarRole !== null ? role_label($sidebarRole) : 'SOSLINK') ?></div>
            </div>
        </div>
    </div>
</aside>
