<?php
$role = $currentUser['role_name'] ?? null;
$isAppShell = !empty($isAdmin) || !empty($isUserApp);
$sosContacts = \App\Models\EmergencyContact::globalContacts();
$routeNow = (string) ($currentRoute ?? 'home');
?>
<nav class="navbar soslink-navbar sticky-top" data-navbar>
    <div class="container-fluid soslink-nav-container">
        <div class="sos-nav-left">
            <?php if ($isAppShell): ?>
                <button class="btn app-sidebar-trigger" type="button"
                        data-sidebar-toggle aria-controls="appSidebar" aria-expanded="true"
                        aria-label="Buka atau tutup menu">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
            <?php else: ?>
                <button class="btn app-sidebar-trigger d-lg-none" type="button"
                        data-bs-toggle="collapse" data-bs-target="#soslinkNav"
                        aria-controls="soslinkNav" aria-expanded="false"
                        aria-label="Buka atau tutup menu">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
            <?php endif; ?>

            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('home') ?>" aria-label="SOSLINK beranda">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 3C8.686 3 6 5.686 6 9c0 4.35 5.1 10.2 5.45 10.6a.73.73 0 0 0 1.1 0C12.9 19.2 18 13.35 18 9c0-3.314-2.686-6-6-6Z" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
                        <circle cx="12" cy="9" r="2.2" fill="#E34B4B"/>
                        <path d="M4.2 5.8A9.5 9.5 0 0 1 7.2 3.3M19.8 5.8a9.5 9.5 0 0 0-3-2.5" stroke="#E34B4B" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="brand-wordmark"><span class="brand-sos">SOS</span><span class="brand-link">LINK</span></span>
            </a>

            <?php if (!$isAppShell): ?>
                <div class="collapse sos-public-menu" id="soslinkNav">
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <a class="nav-link <?= $routeNow === 'home' ? 'active' : '' ?>"
                               href="<?= url('home') ?>" <?= $routeNow === 'home' ? 'aria-current="page"' : '' ?>>Beranda</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $routeNow === 'services' ? 'active' : '' ?>"
                               href="<?= url('services') ?>" <?= $routeNow === 'services' ? 'aria-current="page"' : '' ?>>Layanan</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $routeNow === 'about' ? 'active' : '' ?>"
                               href="<?= url('about') ?>" <?= $routeNow === 'about' ? 'aria-current="page"' : '' ?>>Tentang</a>
                        </li>
                        <?php if ($role === null): ?>
                            <li class="nav-item nav-item-auth">
                                <a class="nav-link <?= ($routeNow === 'login' || $routeNow === 'login/admin') ? 'active' : '' ?>"
                                   href="<?= url('login') ?>" <?= $routeNow === 'login' ? 'aria-current="page"' : '' ?>>Login</a>
                            </li>
                            <li class="nav-item nav-item-cta">
                                <a class="btn btn-sm btn-soslink-primary" href="<?= url('register') ?>">Register</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item nav-item-cta">
                                <a class="btn btn-sm btn-soslink-outline" href="<?= url($role === 'admin' ? 'admin/overview' : 'user/dashboard') ?>">
                                    <i class="bi bi-grid me-1" aria-hidden="true"></i><?= $role === 'admin' ? 'Panel Admin' : 'Ruang Pengguna' ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <div class="sos-header-actions">
            <div class="pref-controls" aria-label="Preferensi tampilan">
                <div class="dropdown theme-picker-dropdown">
                    <button class="btn btn-theme-picker" type="button"
                            data-bs-toggle="dropdown" data-bs-auto-close="true"
                            aria-expanded="false" aria-label="Choose theme" title="Choose theme">
                        <span class="theme-active-dot" data-theme-dot aria-hidden="true"></span>
                        <i class="bi bi-sun-fill" data-theme-icon aria-hidden="true"></i>
                        <span class="theme-picker-label" data-theme-label>Daylight</span>
                        <i class="bi bi-chevron-down theme-picker-caret" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end theme-picker-menu" role="menu" aria-label="Theme selection">
                        <div class="theme-picker-head">
                            <div>
                                <div class="theme-picker-title">Appearance</div>
                                <div class="theme-picker-sub">4 signature atmospheres</div>
                            </div>
                            <button class="btn-theme-cycle" type="button" data-theme-toggle
                                    aria-label="Switch to next theme" title="Next theme">
                                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="theme-option-list">
                            <button class="theme-option" type="button" data-theme-set="daylight" role="menuitemradio" aria-checked="true">
                                <span class="theme-swatches" aria-hidden="true">
                                    <span style="background:#F6F5F1"></span>
                                    <span style="background:#1D4ED8"></span>
                                    <span style="background:#D92D20"></span>
                                </span>
                                <span class="theme-option-copy">
                                    <span class="theme-option-row">
                                        <span class="theme-option-name">Daylight</span>
                                        <span class="theme-option-tag">Topographic</span>
                                    </span>
                                    <span class="theme-option-desc">Warm drafting paper &amp; contour lines</span>
                                </span>
                                <i class="bi bi-check2 theme-option-check" aria-hidden="true"></i>
                            </button>
                            <button class="theme-option" type="button" data-theme-set="obsidian" role="menuitemradio" aria-checked="false">
                                <span class="theme-swatches" aria-hidden="true">
                                    <span style="background:#09090B"></span>
                                    <span style="background:#E11D48"></span>
                                    <span style="background:#F97316"></span>
                                </span>
                                <span class="theme-option-copy">
                                    <span class="theme-option-row">
                                        <span class="theme-option-name">Obsidian</span>
                                        <span class="theme-option-tag">Film Grain</span>
                                    </span>
                                    <span class="theme-option-desc">Smoked carbon &amp; crimson rim light</span>
                                </span>
                                <i class="bi bi-check2 theme-option-check" aria-hidden="true"></i>
                            </button>
                            <button class="theme-option" type="button" data-theme-set="navy" role="menuitemradio" aria-checked="false">
                                <span class="theme-swatches" aria-hidden="true">
                                    <span style="background:#07101F"></span>
                                    <span style="background:#38BDF8"></span>
                                    <span style="background:#F43F5E"></span>
                                </span>
                                <span class="theme-option-copy">
                                    <span class="theme-option-row">
                                        <span class="theme-option-name">Midnight Navy</span>
                                        <span class="theme-option-tag">Signal Grid</span>
                                    </span>
                                    <span class="theme-option-desc">Command radar &amp; telemetry pulses</span>
                                </span>
                                <i class="bi bi-check2 theme-option-check" aria-hidden="true"></i>
                            </button>
                            <button class="theme-option" type="button" data-theme-set="forest" role="menuitemradio" aria-checked="false">
                                <span class="theme-swatches" aria-hidden="true">
                                    <span style="background:#05130E"></span>
                                    <span style="background:#10B981"></span>
                                    <span style="background:#34D399"></span>
                                </span>
                                <span class="theme-option-copy">
                                    <span class="theme-option-row">
                                        <span class="theme-option-name">Deep Forest</span>
                                        <span class="theme-option-tag">Aurora</span>
                                    </span>
                                    <span class="theme-option-desc">Nocturnal pine &amp; emerald curtains</span>
                                </span>
                                <i class="bi bi-check2 theme-option-check" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <label class="motion-select-wrap">
                    <span class="visually-hidden">Mode animasi</span>
                    <select class="motion-select" data-motion-select aria-label="Mode animasi" title="Mode animasi: Smooth, Dynamic, Minimal, atau Reduced">
                        <option value="smooth">Smooth</option>
                        <option value="dynamic">Dynamic</option>
                        <option value="minimal">Minimal</option>
                        <option value="reduced">Reduced</option>
                    </select>
                </label>
            </div>

            <button class="btn btn-sm btn-soslink sos-emergency-btn" type="button"
                    data-bs-toggle="modal" data-bs-target="#sosEmergencyModal"
                    aria-label="Buka nomor SOS dan panggilan darurat">
                <i class="bi bi-telephone-fill" aria-hidden="true"></i>
                <span class="sos-btn-full">Nomor Darurat</span>
                <span class="sos-btn-short">SOS</span>
            </button>

            <?php if ($isAppShell && $currentUser !== null): ?>
                <div class="dropdown">
                    <a class="nav-link dropdown-toggle account-toggle" href="#" data-bs-toggle="dropdown"
                       aria-expanded="false" aria-label="Menu akun <?= e($currentUser['name']) ?>">
                        <span class="account-avatar" aria-hidden="true"><?= e(strtoupper(substr(trim((string) $currentUser['name']), 0, 1) ?: 'U')) ?></span>
                        <span class="account-full"><?= e($currentUser['name']) ?></span>
                        <span class="account-short">Akun</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header">
                            <div class="fw-700 text-body"><?= e($currentUser['name']) ?></div>
                            <div class="small text-muted"><?= e(role_label((string) $role)) ?></div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($role === 'user'): ?>
                            <li><a class="dropdown-item" href="<?= url('user/profile') ?>"><i class="bi bi-person me-2" aria-hidden="true"></i>Profil</a></li>
                        <?php endif; ?>
                        <li>
                            <form method="post" action="<?= url('logout') ?>">
                                <?= $csrfField ?>
                                <button class="dropdown-item text-danger" type="submit">
                                    <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Nomor darurat publik: dapat dipakai tanpa login -->
<div class="modal fade" id="sosEmergencyModal" tabindex="-1" aria-labelledby="sosEmergencyLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sos-modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="sos-modal-badge" aria-hidden="true"><i class="bi bi-telephone-fill"></i></span>
                    <div>
                        <h5 class="modal-title mb-0" id="sosEmergencyLabel">Nomor Telepon Darurat</h5>
                        <div class="small text-muted">Akses terbuka 24/7 tanpa login</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Ketuk layanan yang dibutuhkan untuk langsung membuka panggilan dari perangkat Anda.</p>
                <div class="sos-contact-list">
                    <?php foreach ($sosContacts as $contact): ?>
                        <?php $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $contact['phone']); ?>
                        <div class="sos-contact-item">
                            <div class="sos-contact-info">
                                <div class="sos-contact-name">
                                    <span class="official-dot" aria-hidden="true"></span><?= e($contact['name']) ?>
                                </div>
                                <div class="small text-muted"><?= e($contact['category_name'] ?? 'Layanan darurat') ?></div>
                            </div>
                            <a class="sos-dial-btn" href="tel:<?= e($cleanPhone) ?>" data-sos-dial="<?= e($contact['phone']) ?>">
                                <span class="sos-dial-number"><?= e($contact['phone']) ?></span>
                                <span class="sos-dial-action"><i class="bi bi-telephone-fill me-1" aria-hidden="true"></i><span data-dial-label>Panggil</span></span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="form-hint mb-0 mt-3">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Informasi bantu; verifikasi ke sumber resmi setempat.
                </p>
            </div>
            <div class="modal-footer">
                <a class="btn btn-soslink-outline btn-sm me-auto" href="<?= url('services') ?>">Lihat direktori layanan</a>
                <button class="btn btn-soslink-outline btn-sm" type="button" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
