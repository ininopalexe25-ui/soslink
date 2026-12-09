import fx from '../fx/fx.js';

const THEME_FX = {
    daylight: {
        id: 'contour-lines',
        seed: 119,
        palette: {
            bg: '#F6F5F1',
            surface: '#EAE7DD',
            ink: '#111318',
            muted: '#575C68',
            accent: '#1D4ED8',
            accentInk: '#FFFFFF',
        },
        params: {
            levels: 20,
            scale: 1.55,
            lineWidth: 1.0,
            indexEvery: 5,
            opacity: 0.42,
            speed: 0.022,
            octaves: 3,
            tint: 0.68,
            shade: 0.45,
            edge: 0.55,
            calm: 0.72,
            calmX: 0.24,
            calmY: 0.50,
        },
        dynamic: {
            speed: 0.078,
            opacity: 0.54,
            tint: 0.82,
        },
    },
    obsidian: {
        id: 'grain-gradient',
        seed: 113,
        palette: {
            bg: '#09090B',
            surface: '#16161B',
            ink: '#F4F4F6',
            muted: '#8F909E',
            accent: '#E11D48',
            accentInk: '#FFFFFF',
        },
        params: {
            speed: 0.42,
            softness: 0.54,
            warp: 0.55,
            grain: 0.56,
            scatter: 0.46,
            tint: 0.56,
            contrast: 0.58,
            calm: 0.58,
            calmX: 0.24,
            calmY: 0.52,
            grainMotion: 1,
        },
        dynamic: {
            speed: 1.25,
            warp: 0.78,
            contrast: 0.72,
            tint: 0.68,
        },
    },
    navy: {
        id: 'grid-pulse',
        seed: 110,
        palette: {
            bg: '#07101F',
            surface: '#0F1E36',
            ink: '#E8F0FC',
            muted: '#8BA3C7',
            accent: '#38BDF8',
            accentInk: '#041222',
        },
        params: {
            cell: 46,
            lineOpacity: 0.14,
            pulses: 9,
            tail: 3.0,
            speed: 135,
            turnChance: 0.28,
            mask: 0,
            glow: 0.76,
            trace: 0.68,
            calm: 0.64,
            calmX: 0.24,
            calmY: 0.50,
        },
        dynamic: {
            pulses: 12,
            speed: 295,
            glow: 0.94,
            trace: 0.85,
            lineOpacity: 0.19,
        },
    },
    forest: {
        id: 'aurora-curtains',
        seed: 134,
        palette: {
            bg: '#05130E',
            surface: '#0B2018',
            ink: '#E6F5EE',
            muted: '#86B4A1',
            accent: '#10B981',
            accentInk: '#03150E',
        },
        params: {
            speed: 0.055,
            bands: 3,
            height: 0.68,
            rayDetail: 0.64,
            waviness: 0.58,
            intensity: 1.38,
            stars: 0.24,
            calm: 0.62,
            calmX: 0.24,
            calmY: 0.56,
        },
        dynamic: {
            speed: 0.16,
            waviness: 0.78,
            intensity: 1.72,
            rayDetail: 0.82,
        },
    },
};

const host = document.querySelector('[data-hero-fx]');
if (host) {
    let activeController = null;
    let activeThemeKey = null;
    let mountSeq = 0;
    let userPaused = false;

    const pauseBtn = document.querySelector('[data-fx-pause]');
    const reducedMedia = window.matchMedia('(prefers-reduced-motion: reduce)');

    function currentMotion() {
        return document.documentElement.getAttribute('data-motion') || 'smooth';
    }

    function motionAllowsFx() {
        const m = currentMotion();
        return m !== 'reduced' && m !== 'minimal' && !reducedMedia.matches;
    }

    function paramsForMotion(themeKey) {
        const cfg = THEME_FX[themeKey] || THEME_FX.daylight;
        return currentMotion() === 'dynamic'
            ? { ...cfg.params, ...(cfg.dynamic || {}) }
            : { ...cfg.params };
    }

    function syncPauseBtn() {
        const paused = userPaused || !motionAllowsFx();
        host.setAttribute('data-fx-mode', currentMotion());
        host.setAttribute('data-fx-running', paused ? 'false' : 'true');
        if (!pauseBtn) return;
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        const icon = pauseBtn.querySelector('i');
        if (icon) icon.className = paused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
        const label = pauseBtn.querySelector('[data-fx-pause-label]');
        if (label) label.textContent = paused ? 'Play scene' : 'Pause scene';
    }

    function syncMotionState() {
        if (!activeController || !activeThemeKey) {
            syncPauseBtn();
            return;
        }
        const allowed = motionAllowsFx();
        if (allowed && typeof activeController.set === 'function') {
            try { activeController.set(paramsForMotion(activeThemeKey)); } catch (e) {}
        }
        if (userPaused || !allowed) activeController.pause?.();
        else activeController.resume?.();
        syncPauseBtn();
    }

    async function mountForTheme(themeKey) {
        const key = THEME_FX[themeKey] ? themeKey : 'daylight';
        if (key === activeThemeKey && activeController) {
            syncMotionState();
            return;
        }

        const seq = ++mountSeq;
        host.classList.add('is-swapping');

        if (activeController) {
            try { activeController.destroy(); } catch (e) {}
            activeController = null;
        }
        host.innerHTML = '';
        delete host.dataset.fxOwnBg;
        host.style.backgroundColor = '';

        const cfg = THEME_FX[key];
        try {
            const ctrl = await fx.mount(host, cfg.id, {
                palette: cfg.palette,
                seed: cfg.seed,
                params: paramsForMotion(key),
            });
            if (seq !== mountSeq) {
                try { ctrl.destroy(); } catch (e) {}
                return;
            }
            activeController = ctrl;
            activeThemeKey = key;
            host.setAttribute('data-active-fx', cfg.id);
            if (userPaused || !motionAllowsFx()) {
                activeController.pause?.();
            }
            requestAnimationFrame(() => host.classList.remove('is-swapping'));
            syncPauseBtn();
        } catch (err) {
            host.classList.remove('is-swapping');
            console.warn('SOSLINK FX fallback:', err);
        }
    }

    if (pauseBtn) {
        pauseBtn.addEventListener('click', () => {
            userPaused = !userPaused;
            if (activeController) {
                if (userPaused) activeController.pause?.();
                else if (motionAllowsFx()) activeController.resume?.();
            }
            syncPauseBtn();
        });
    }

    window.addEventListener('soslink:themechange', (ev) => {
        const nextTheme = ev?.detail?.theme || document.documentElement.getAttribute('data-theme') || 'daylight';
        mountForTheme(nextTheme);
    });

    window.addEventListener('soslink:motionchange', () => {
        if (motionAllowsFx()) userPaused = false;
        syncMotionState();
    });

    const initialTheme = document.documentElement.getAttribute('data-theme') || 'daylight';
    mountForTheme(initialTheme);
}
