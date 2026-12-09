<?php
$footerContacts = \App\Models\EmergencyContact::globalContacts();
$isAppShell = !empty($isAdmin) || !empty($isUserApp);
?>
<footer class="soslink-footer <?= $isAppShell ? 'soslink-footer--compact' : '' ?> mt-auto">
    <div class="container">
        <?php if ($isAppShell): ?>
            <div class="footer-compact-row">
                <div class="footer-brand">
                    <span class="footer-wordmark d-inline-flex align-items-center gap-2">
                        <span class="brand-mark brand-mark--xs" aria-hidden="true">
                            <?php
                            $brandMarkId = 'footer-compact';
                            $brandMarkSize = 24;
                            $brandMarkClass = '';
                            require __DIR__ . '/brand_mark.php';
                            ?>
                        </span>
                        <span><span class="brand-sos">SOS</span><span class="brand-link">LINK</span></span>
                    </span>
                    <span class="footer-tagline">Help Is Just One Tap Away.</span>
                </div>
                <div class="footer-contacts">
                    <span class="footer-contacts-label">Darurat</span>
                    <?php foreach ($footerContacts as $contact): ?>
                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contact['phone'])) ?>"
                           aria-label="<?= e($contact['name']) ?> — <?= e($contact['phone']) ?>"><?= e($contact['phone']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="footer-grid">
                <div class="footer-col-brand">
                    <div class="footer-wordmark d-inline-flex align-items-center gap-2 mb-2">
                        <span class="brand-mark brand-mark--sm" aria-hidden="true">
                            <?php
                            $brandMarkId = 'footer-full';
                            $brandMarkSize = 30;
                            $brandMarkClass = '';
                            require __DIR__ . '/brand_mark.php';
                            ?>
                        </span>
                        <span><span class="brand-sos">SOS</span><span class="brand-link">LINK</span></span>
                    </div>
                    <p class="footer-tagline mb-3">Help Is Just One Tap Away.</p>
                    <p class="footer-note mb-0">
                        Platform informasi dan pelaporan bantuan darurat untuk membantu warga menemukan kontak layanan, memetakan lokasi, dan memantau laporan.
                    </p>
                </div>

                <div>
                    <div class="footer-heading">Navigasi</div>
                    <ul class="footer-links">
                        <li><a href="<?= url('home') ?>">Beranda</a></li>
                        <li><a href="<?= url('services') ?>">Layanan Darurat</a></li>
                        <li><a href="<?= url('about') ?>">Tentang SOSLINK</a></li>
                        <li><a href="<?= url('login') ?>">Masuk Akun</a></li>
                    </ul>
                </div>

                <div>
                    <div class="footer-heading">Nomor Darurat Publik</div>
                    <div class="footer-tel-list">
                        <?php foreach ($footerContacts as $contact): ?>
                            <a class="footer-tel-row"
                               href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contact['phone'])) ?>"
                               aria-label="<?= e($contact['name']) ?> — <?= e($contact['phone']) ?>">
                                <span class="footer-tel-name"><?= e($contact['name']) ?></span>
                                <span class="footer-tel-num font-mono"><?= e($contact['phone']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="footer-bottom">
            <span>© <?= date('Y') ?> SOSLINK</span>
            <span>Informasi bantu; verifikasi ke sumber resmi setempat.</span>
        </div>
    </div>
</footer>
