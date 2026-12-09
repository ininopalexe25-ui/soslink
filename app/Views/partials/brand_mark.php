<?php
$markId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($brandMarkId ?? 'nav'));
$markSize = (int) ($brandMarkSize ?? 36);
$markClass = trim('brand-mark-svg ' . (string) ($brandMarkClass ?? ''));
?>
<svg class="<?= e($markClass) ?>" width="<?= $markSize ?>" height="<?= $markSize ?>" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="sl-bg-<?= $markId ?>" x1="8" y1="2" x2="58" y2="62" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#222634"/>
            <stop offset="54%" stop-color="#12141C"/>
            <stop offset="100%" stop-color="#090A0E"/>
        </linearGradient>
        <radialGradient id="sl-glow-<?= $markId ?>" cx="45" cy="48" r="30" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#F43F5E" stop-opacity=".36"/>
            <stop offset="68%" stop-color="#E11D48" stop-opacity=".10"/>
            <stop offset="100%" stop-color="#E11D48" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="sl-white-<?= $markId ?>" x1="15" y1="12" x2="38" y2="40" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#FFFFFF"/>
            <stop offset="100%" stop-color="#DFE5F2"/>
        </linearGradient>
        <linearGradient id="sl-red-<?= $markId ?>" x1="16" y1="26" x2="50" y2="54" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#FF5572"/>
            <stop offset="52%" stop-color="#E11D48"/>
            <stop offset="100%" stop-color="#BE123C"/>
        </linearGradient>
        <linearGradient id="sl-rim-<?= $markId ?>" x1="32" y1="1" x2="32" y2="63" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#FFFFFF" stop-opacity=".30"/>
            <stop offset="48%" stop-color="#FFFFFF" stop-opacity=".07"/>
            <stop offset="100%" stop-color="#FF4764" stop-opacity=".32"/>
        </linearGradient>
    </defs>
    <rect x="1" y="1" width="62" height="62" rx="16" fill="url(#sl-bg-<?= $markId ?>)"/>
    <rect x="1" y="1" width="62" height="62" rx="16" fill="url(#sl-glow-<?= $markId ?>)"/>
    <rect x="1.5" y="1.5" width="61" height="61" rx="15.5" stroke="url(#sl-rim-<?= $markId ?>)" stroke-width="1.2"/>
    <path class="brand-link-upper" d="M35.6 16H26C20.201 16 15.5 20.701 15.5 26.5C15.5 32.299 20.201 37 26 37H30.5"
          stroke="url(#sl-white-<?= $markId ?>)" stroke-width="6.8" stroke-linecap="round" stroke-linejoin="round"/>
    <path class="brand-link-lower" d="M16.6 48H38C43.799 48 48.5 43.299 48.5 37.5C48.5 31.701 43.799 27 38 27H33.5"
          stroke="url(#sl-red-<?= $markId ?>)" stroke-width="6.8" stroke-linecap="round" stroke-linejoin="round"/>
    <circle class="brand-beacon-halo" cx="46.8" cy="16" r="6.8" fill="#FF4764" fill-opacity=".22"/>
    <circle class="brand-beacon-dot" cx="46.8" cy="16" r="4.1" fill="#FF4764"/>
    <circle cx="46.8" cy="16" r="1.65" fill="#FFFFFF"/>
</svg>
