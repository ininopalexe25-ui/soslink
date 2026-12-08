<?php
$flashes = flash_messages();
if ($flashes === []):
    return;
endif;

$toastIcons = [
    'success' => 'bi-check-circle-fill',
    'error' => 'bi-exclamation-triangle-fill',
    'warning' => 'bi-exclamation-circle-fill',
    'info' => 'bi-info-circle-fill',
];
?>
<div class="sos-toast-stack" data-toast-stack aria-live="polite" aria-atomic="false">
    <?php foreach ($flashes as $type => $messages): ?>
        <?php
        $type = in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info';
        foreach ((array) $messages as $message):
            ?>
            <div class="sos-toast sos-toast--<?= e($type) ?>" role="status" data-toast data-toast-delay="5000">
                <i class="bi <?= $toastIcons[$type] ?> sos-toast-icon" aria-hidden="true"></i>
                <span class="sos-toast-message"><?= e($message) ?></span>
                <button class="sos-toast-close" type="button" data-toast-close aria-label="Tutup notifikasi">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
                <span class="sos-toast-progress" aria-hidden="true"></span>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
