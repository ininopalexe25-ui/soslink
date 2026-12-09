<?php
$isAppShell = !empty($isAdmin) || !empty($isUserApp);
?>
<!doctype html>
<html lang="id" data-type="software" data-theme="daylight" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="SOSLINK — platform informasi dan pelaporan bantuan darurat.">
    <title><?= e($title) ?> — SOSLINK</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg?v=2">
    <link rel="alternate icon" href="favicon.ico?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=2">

    <script>
    (function () {
        try {
            var legacyMap = { light: 'daylight', amber: 'daylight', dark: 'obsidian', contrast: 'obsidian', ocean: 'navy', emerald: 'forest' };
            var themes = ['daylight', 'obsidian', 'navy', 'forest'];
            var raw = localStorage.getItem('soslink.theme') || 'daylight';
            var mapped = legacyMap[raw] || raw;
            var t = themes.indexOf(mapped) !== -1 ? mapped : 'daylight';
            if (t !== raw) { try { localStorage.setItem('soslink.theme', t); } catch (e) {} }
            var bsTheme = (t === 'daylight') ? 'light' : 'dark';
            var m = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'reduced' : 'dynamic';
            var root = document.documentElement;
            root.setAttribute('data-theme', t);
            root.setAttribute('data-bs-theme', bsTheme);
            root.setAttribute('data-motion', m);
            if (m !== 'reduced') {
                root.classList.add('sos-motion');
                root.classList.add('sos-motion-dynamic');
            }
        } catch (e) {
            document.documentElement.setAttribute('data-motion', 'dynamic');
            document.documentElement.classList.add('sos-motion', 'sos-motion-dynamic');
        }
    })();
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400..700&family=Geist+Mono:wght@400..600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="<?= $isAppShell ? 'has-app-shell' : 'is-public-page' ?>">

<div class="site-ambient-bg" aria-hidden="true">
    <div class="site-ambient-fx" data-ambient-fx></div>
    <div class="site-ambient-veil"></div>
</div>

<?php require __DIR__ . '/../partials/navbar.php'; ?>

<?php require __DIR__ . '/../partials/alert.php'; ?>

<?php if ($isAppShell): ?>
    <div class="app-shell" data-app-shell>
        <div class="sidebar-overlay" data-sidebar-overlay hidden></div>
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <main class="app-content">
            <?= $content ?>
        </main>
    </div>
<?php else: ?>
    <main class="public-main">
        <?= $content ?>
    </main>
<?php endif; ?>

<?php require __DIR__ . '/../partials/footer.php'; ?>

<!-- Modal konfirmasi aksi penting (data-confirm) -->
<div class="modal fade" id="sosConfirmModal" tabindex="-1" aria-labelledby="sosConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sosConfirmTitle">
                    <i class="bi bi-exclamation-circle text-danger me-2" aria-hidden="true"></i>Konfirmasi Tindakan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="sosConfirmMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-soslink-outline btn-sm" type="button" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-soslink btn-sm" type="button" id="sosConfirmOk">Lanjutkan</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<script type="module" src="<?= asset('js/theme-fx.js') ?>"></script>
</body>
</html>
