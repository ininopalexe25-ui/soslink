import fx from '../fx/fx.js';

const THEME_FX = {
    daylight: {
        id: 'contour-lines',
        seed: 119,
        palette: {
            bg: '#F6F4EE',
            surface: '#FFFFFF',
            ink: '#111318',
            muted: '#575C68',
            accent: '#1D4ED8',
            accentInk: '#FFFFFF',
        },
        heroParams: {
            levels: 22,
            scale: 1.5,
            lineWidth: 1.05,
            indexEvery: 5,
            opacity: 0.54,
            speed: 0.095,
            octaves: 3,
            tint: 0.84,
            shade: 0.56,
            edge: 0.52,
            calm: 0.64,
            calmX: 0.23,
            calmY: 0.50,
        },
        ambientParams: {
            levels: 18,
            scale: 1.35,
            lineWidth: 1.0,
            indexEvery: 5,
            opacity: 0.44,
            speed: 0.055,
            octaves: 3,
            tint: 0.72,
            shade: 0.44,
            edge: 0.35,
            calm: 0.18,
            calmX: 0.5,
            calmY: 0.5,
        },
        consolePalette: {
            bg: '#F6F4EE',
            surface: '#FFFFFF',
            ink: '#111318',
            muted: '#575C68',
            accent: '#1D4ED8',
            accentInk: '#FFFFFF',
        },
        consoleGlow: { bloom: 0.64, wash: 0.36, idle: 0.26 },
    },
    obsidian: {
        id: 'silk-folds',
        seed: 113,
        palette: {
            bg: '#161316',
            surface: '#141418',
            ink: '#F4F4F7',
            muted: '#9697A3',
            accent: '#C83246',
            accentInk: '#FFFFFF',
        },
        heroParams: {
            tone: 2,
            scale: 1.08,
            folds: 0.74,
            sheen: 0.48,
            speed: 0.17,
            grain: 0.025,
            angle: 26,
            calm: 0.46,
            calmX: 0.22,
            calmY: 0.52,
        },
        ambientParams: {
            tone: 2,
            scale: 1.25,
            folds: 0.66,
            sheen: 0.38,
            speed: 0.105,
            grain: 0.02,
            angle: 22,
            calm: 0.15,
            calmX: 0.5,
            calmY: 0.5,
        },
        consolePalette: {
            bg: '#0B0B0F',
            surface: '#131318',
            ink: '#F4F4F7',
            muted: '#9697A3',
            accent: '#C83246',
            accentInk: '#FFFFFF',
        },
        consoleGlow: { bloom: 0.44, wash: 0.22, idle: 0.18 },
    },
    navy: {
        id: 'caustics',
        seed: 110,
        palette: {
            bg: '#081529',
            surface: '#0E203C',
            ink: '#ECF3FC',
            muted: '#8FA9CC',
            accent: '#38BDF8',
            accentInk: '#041222',
        },
        heroParams: {
            scale: 4.6,
            sharpness: 3.3,
            speed: 0.48,
            intensity: 1.0,
            distortion: 0.60,
            depth: 0.72,
            calm: 0.48,
            calmX: 0.22,
            calmY: 0.52,
        },
        ambientParams: {
            scale: 4.2,
            sharpness: 2.8,
            speed: 0.30,
            intensity: 0.72,
            distortion: 0.56,
            depth: 0.68,
            calm: 0.15,
            calmX: 0.5,
            calmY: 0.5,
        },
        consolePalette: {
            bg: '#081529',
            surface: '#0E203C',
            ink: '#ECF3FC',
            muted: '#8FA9CC',
            accent: '#38BDF8',
            accentInk: '#041222',
        },
        consoleGlow: { bloom: 0.62, wash: 0.36, idle: 0.26 },
    },
    forest: {
        id: 'aurora-curtains',
        seed: 134,
        palette: {
            bg: '#05140F',
            surface: '#0A2119',
            ink: '#E7F6EF',
            muted: '#87B6A2',
            accent: '#10B981',
            accentInk: '#03150E',
        },
        heroParams: {
            speed: 0.175,
            bands: 3,
            height: 0.72,
            rayDetail: 0.82,
            waviness: 0.76,
            intensity: 1.74,
            stars: 0.34,
            calm: 0.54,
            calmX: 0.22,
            calmY: 0.56,
        },
        ambientParams: {
            speed: 0.115,
            bands: 3,
            height: 0.78,
            rayDetail: 0.72,
            waviness: 0.70,
            intensity: 1.42,
            stars: 0.26,
            calm: 0.16,
            calmX: 0.5,
            calmY: 0.5,
        },
        consolePalette: {
            bg: '#05140F',
            surface: '#0A2119',
            ink: '#E7F6EF',
            muted: '#87B6A2',
            accent: '#10B981',
            accentInk: '#03150E',
        },
        consoleGlow: { bloom: 0.64, wash: 0.38, idle: 0.26 },
    },
};

const CONSOLE_GLOW_BASE = {
    radius: 14,
    width: 1.5,
    glow: 22,
    segment: 0.36,
    speed: 255,
    count: 2,
    inset: 0,
    fill: 1,
};

const heroHost = document.querySelector('[data-hero-fx]');
const consoleHost = document.querySelector('[data-console-fx]');
const ambientHost = document.querySelector('[data-ambient-fx]');
const primaryHost = heroHost || ambientHost;
const isHeroMode = !!heroHost;

if (primaryHost) {
    let activeController = null;
    let consoleController = null;
    let activeThemeKey = null;
    let mountSeq = 0;
    let userPaused = false;

    const pauseBtn = document.querySelector('[data-fx-pause]');
    const reducedMedia = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (isHeroMode && ambientHost) {
        const ambientBg = ambientHost.closest('.site-ambient-bg');
        if (ambientBg) ambientBg.classList.add('is-hero-page');
    }

    function motionAllowsFx() {
        const m = document.documentElement.getAttribute('data-motion') || 'dynamic';
        return m !== 'reduced' && !reducedMedia.matches;
    }

    function syncPauseBtn() {
        const paused = userPaused || !motionAllowsFx();
        primaryHost.setAttribute('data-fx-running', paused ? 'false' : 'true');
        if (!pauseBtn) return;
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        const icon = pauseBtn.querySelector('i');
        if (icon) icon.className = paused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
        const label = pauseBtn.querySelector('[data-fx-pause-label]');
        if (label) label.textContent = paused ? 'Play scene' : 'Pause scene';
    }

    async function syncConsoleGlow(cfg) {
        if (!consoleHost) return;
        const glowParams = { ...CONSOLE_GLOW_BASE, ...(cfg.consoleGlow || {}) };
        try {
            if (consoleController && typeof consoleController.setPalette === 'function') {
                consoleController.setPalette(cfg.consolePalette || cfg.palette);
                if (typeof consoleController.set === 'function') consoleController.set(glowParams);
            } else {
                consoleController = await fx.mount(consoleHost, 'edge-glow', {
                    palette: cfg.consolePalette || cfg.palette,
                    seed: cfg.seed,
                    params: glowParams,
                });
            }
            if (userPaused || !motionAllowsFx()) consoleController.pause?.();
            else consoleController.resume?.();
        } catch (err) {
            console.warn('SOSLINK console FX fallback:', err);
        }
    }

    let pendingThemeKey = null;
    let pendingMountPromise = null;

    async function mountForTheme(themeKey) {
        const key = THEME_FX[themeKey] ? themeKey : 'daylight';
        const cfg = THEME_FX[key];

        if (key === pendingThemeKey && pendingMountPromise) {
            return pendingMountPromise;
        }

        if (key === activeThemeKey && activeController) {
            if (userPaused || !motionAllowsFx()) {
                activeController.pause?.();
                consoleController?.pause?.();
            } else {
                activeController.resume?.();
                consoleController?.resume?.();
            }
            syncPauseBtn();
            return;
        }

        const seq = ++mountSeq;
        pendingThemeKey = key;
        primaryHost.classList.add('is-swapping');

        if (activeController) {
            try { activeController.destroy(); } catch (e) {}
            activeController = null;
        }
        primaryHost.innerHTML = '';
        delete primaryHost.dataset.fxOwnBg;
        primaryHost.style.backgroundColor = '';

        pendingMountPromise = (async () => {
            try {
                const ctrl = await fx.mount(primaryHost, cfg.id, {
                    palette: cfg.palette,
                    seed: cfg.seed,
                    params: isHeroMode ? cfg.heroParams : cfg.ambientParams,
                });
                if (seq !== mountSeq) {
                    try { ctrl.destroy(); } catch (e) {}
                    return;
                }
                activeController = ctrl;
                activeThemeKey = key;
                primaryHost.setAttribute('data-active-fx', cfg.id);
                if (userPaused || !motionAllowsFx()) {
                    activeController.pause?.();
                }
                if (isHeroMode) await syncConsoleGlow(cfg);
                requestAnimationFrame(() => primaryHost.classList.remove('is-swapping'));
                syncPauseBtn();
            } catch (err) {
                primaryHost.classList.remove('is-swapping');
                console.warn('SOSLINK FX fallback:', err);
            } finally {
                if (seq === mountSeq) {
                    pendingThemeKey = null;
                    pendingMountPromise = null;
                }
            }
        })();
        return pendingMountPromise;
    }

    window.soslinkMountThemeFx = mountForTheme;

    if (pauseBtn) {
        pauseBtn.addEventListener('click', () => {
            userPaused = !userPaused;
            if (userPaused) {
                activeController?.pause?.();
                consoleController?.pause?.();
            } else if (motionAllowsFx()) {
                activeController?.resume?.();
                consoleController?.resume?.();
            }
            syncPauseBtn();
        });
    }

    window.addEventListener('soslink:themechange', (ev) => {
        const nextTheme = ev?.detail?.theme || document.documentElement.getAttribute('data-theme') || 'daylight';
        mountForTheme(nextTheme);
    });

    reducedMedia.addEventListener?.('change', () => {
        if (userPaused || !motionAllowsFx()) {
            activeController?.pause?.();
            consoleController?.pause?.();
        } else {
            activeController?.resume?.();
            consoleController?.resume?.();
        }
        syncPauseBtn();
    });

    const initialTheme = document.documentElement.getAttribute('data-theme') || 'daylight';
    mountForTheme(initialTheme);
}
