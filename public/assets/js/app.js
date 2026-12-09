/* SOSLINK — interaksi frontend (animasi, peta, grafik, geolokasi, dan UX) */
(function () {
    'use strict';

    var reducedMedia = window.matchMedia('(prefers-reduced-motion: reduce)');
    var hasGsap = !!window.gsap;
    var chartInstances = [];
    var routeLayerGroup = null;

    function motionMode() {
        return reducedMedia.matches ? 'reduced' : (document.documentElement.getAttribute('data-motion') || 'dynamic');
    }

    function motionAllowed() {
        return motionMode() !== 'reduced' && !reducedMedia.matches;
    }

    function ensureMotionClass() {
        if (motionAllowed()) {
            document.documentElement.classList.add('sos-motion', 'sos-motion-dynamic');
        }
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    /* ========================================================
       1. Titik lokasi laporan (peta & Geolocation API)
       ======================================================== */
    var reportPin = null;

    function setLocateStatus(message, tone) {
        var statusEl = document.querySelector('[data-locate-status]');
        if (!statusEl) return;
        statusEl.textContent = message;
        statusEl.className = 'form-hint mb-0 locate-status' + (tone ? ' locate-status--' + tone : '');
        if (tone === 'loading') statusEl.classList.add('is-loading');
    }

    function validCoordinates(lat, lng) {
        return Number.isFinite(lat) && Number.isFinite(lng)
            && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
    }

    function currentReportCoordinates() {
        var latInput = document.getElementById('report_latitude');
        var lngInput = document.getElementById('report_longitude');
        if (!latInput || !lngInput || latInput.value === '' || lngInput.value === '') return null;
        var lat = Number(latInput.value);
        var lng = Number(lngInput.value);
        return validCoordinates(lat, lng) ? { lat: lat, lng: lng } : null;
    }

    function writeReportCoordinates(lat, lng) {
        var latInput = document.getElementById('report_latitude');
        var lngInput = document.getElementById('report_longitude');
        if (!latInput || !lngInput) return;
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        latInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function createCustomPinIcon(iconName) {
        var icon = iconName || 'bi-geo-alt-fill';
        return L.divIcon({
            className: 'sos-pin-wrap',
            html: '<div class="sos-pin"><i class="bi ' + escapeHtml(icon) + '"></i></div>',
            iconSize: [34, 34],
            iconAnchor: [17, 34],
            popupAnchor: [0, -32]
        });
    }

    function showReportPoint(lat, lng, label) {
        var map = window.soslinkMap;
        if (!map || !window.L || !validCoordinates(lat, lng)) return;
        if (reportPin) {
            map.removeLayer(reportPin);
            reportPin = null;
        }
        var text = label || 'Titik kejadian';
        reportPin = L.marker([lat, lng], {
            draggable: true,
            icon: createCustomPinIcon('bi-exclamation-lg')
        }).addTo(map).bindPopup(text);
        reportPin.on('dragend', function (event) {
            var point = event.target.getLatLng();
            var dLat = Number(point.lat.toFixed(7));
            var dLng = Number(point.lng.toFixed(7));
            writeReportCoordinates(dLat, dLng);
            setLocateStatus('Titik disesuaikan. Mencari alamat dan wilayah...', 'loading');
            if (window.soslinkResolvePoint) window.soslinkResolvePoint(dLat, dLng, 'manual');
        });
        map.setView([lat, lng], Math.max(map.getZoom(), 15), { animate: motionAllowed() });
        reportPin.openPopup();
    }

    /* ========================================================
       2. Hero Entrance, Live Product Loop, Flow Diagram & Word Highlight
       ======================================================== */
    function showAllReveals() {
        document.querySelectorAll('[data-animate], [data-animate-scroll]').forEach(function (el) {
            el.classList.add('is-visible');
        });
    }

    function initReveal() {
        showAllReveals();
        if (!hasGsap || !motionAllowed()) return;

        var staggerGroups = [
            { parent: '.dispatch-ledger',     child: '.dispatch-step',     from: { y: 24, opacity: 0 }, stagger: 0.075 },
            { parent: '.problem-list',        child: '.problem-row',       from: { x: -16, opacity: 0 }, stagger: 0.065 },
            { parent: '.hotline-strip',       child: '.hotline-cell',      from: { y: 18, opacity: 0 }, stagger: 0.07 },
            { parent: '.dir-ledger',          child: '.dir-row',           from: { y: 16, opacity: 0 }, stagger: 0.05 },
            { parent: '.kpi-strip',           child: '.kpi-cell',          from: { y: 16, opacity: 0 }, stagger: 0.065 },
            { parent: '.kpi-mini-strip',      child: '.kpi-mini-cell',     from: { y: 14, opacity: 0 }, stagger: 0.055 },
            { parent: '.editorial-rule-list', child: 'li',                 from: { x: -12, opacity: 0 }, stagger: 0.05 },
            { parent: '.action-ledger',       child: '.action-ledger-row', from: { x: -10, opacity: 0 }, stagger: 0.055 }
        ];

        var pendingEntries = [];

        function playGroup(entry) {
            if (entry.done) return;
            entry.done = true;
            gsap.to(entry.targets, {
                x: 0,
                y: 0,
                opacity: 1,
                duration: 0.52,
                stagger: entry.stagger,
                ease: 'power4.out',
                clearProps: 'transform,opacity'
            });
        }

        function registerReveal(triggerEl, targets, fromVars, stagger) {
            if (!triggerEl || !targets.length) return;
            var rect = triggerEl.getBoundingClientRect();
            var alreadyVisible = rect.top < window.innerHeight * 0.96;
            var entry = { el: triggerEl, targets: targets, stagger: stagger || 0, done: false };
            if (alreadyVisible) {
                var initialVars = Object.assign({}, fromVars, { opacity: 0.35 });
                gsap.set(targets, initialVars);
                playGroup(entry);
            } else {
                gsap.set(targets, fromVars);
                pendingEntries.push(entry);
            }
        }

        staggerGroups.forEach(function (cfg) {
            document.querySelectorAll(cfg.parent).forEach(function (container) {
                var items = container.querySelectorAll(cfg.child);
                if (items.length) registerReveal(container, items, cfg.from, cfg.stagger);
            });
        });

        document.querySelectorAll('.editorial-page-head, .auth-panel, .sos-flow-diagram, .closing-band-inner').forEach(function (el) {
            registerReveal(el, [el], { y: 18, opacity: 0 }, 0);
        });

        function sweepPending() {
            var vh = window.innerHeight || 900;
            pendingEntries.forEach(function (entry) {
                if (entry.done) return;
                if (entry.el.getBoundingClientRect().top <= vh * 0.96) {
                    playGroup(entry);
                }
            });
        }

        if (pendingEntries.length) {
            if ('IntersectionObserver' in window) {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (ie) {
                        if (!ie.isIntersecting) return;
                        pendingEntries.forEach(function (p) {
                            if (p.el === ie.target) playGroup(p);
                        });
                        io.unobserve(ie.target);
                    });
                }, { rootMargin: '0px 0px -20px 0px', threshold: 0.01 });
                pendingEntries.forEach(function (p) { io.observe(p.el); });
            }
            window.addEventListener('scroll', sweepPending, { passive: true });
            window.addEventListener('resize', sweepPending, { passive: true });
        }

        /* Subtle scroll parallax on Closing Band atmosphere (pure scroll listener, zero ScrollTrigger lock) */
        var closingAtmo = document.querySelector('.closing-band-atmosphere');
        var closingBand = document.querySelector('.closing-band');
        if (closingAtmo && closingBand) {
            var pTick = false;
            var updateParallax = function () {
                pTick = false;
                var r = closingBand.getBoundingClientRect();
                var vh = window.innerHeight || 900;
                if (r.bottom < 0 || r.top > vh) return;
                var progress = (vh - r.top) / Math.max(1, vh + r.height);
                var shift = ((progress - 0.5) * 10).toFixed(2);
                closingAtmo.style.transform = 'translateY(' + shift + '%)';
            };
            window.addEventListener('scroll', function () {
                if (!pTick) { pTick = true; requestAnimationFrame(updateParallax); }
            }, { passive: true });
        }
    }

    function initHeroIntro() {
        var lineInners = document.querySelectorAll('.hero-line-inner');
        var items = document.querySelectorAll('[data-hero-anim]');
        var frame = document.querySelector('[data-hero-frame]');
        var consoleRows = document.querySelectorAll('.hero-console .hero-app-row');
        if (!lineInners.length && !items.length && !frame) return;
        if (!hasGsap || !motionAllowed()) return;

        var tl = gsap.timeline({ defaults: { ease: 'power4.out' } });
        if (lineInners.length) {
            tl.from(lineInners, {
                yPercent: 108,
                duration: 0.62,
                stagger: 0.07,
                clearProps: 'transform'
            }, 0.03);
        }
        if (items.length) {
            tl.from(items, {
                y: 16,
                opacity: 0,
                duration: 0.48,
                stagger: 0.055,
                clearProps: 'transform,opacity'
            }, 0.14);
        }
        if (frame) {
            tl.from(frame, {
                scale: 0.96,
                y: 18,
                opacity: 0,
                duration: 0.68,
                clearProps: 'transform,opacity'
            }, 0.12);
        }
        if (consoleRows.length) {
            tl.from(consoleRows, {
                x: 16,
                opacity: 0,
                duration: 0.42,
                stagger: 0.055,
                clearProps: 'transform,opacity'
            }, 0.24);
        }
    }

    function initInteractivePolish() {
        if (!motionAllowed()) return;

        /* 1. Tactile click ink ripple on primary interactive controls */
        var rippleSel = '.btn-soslink, .btn-soslink-primary, .dir-dial-link, .hotline-cell, .kpi-cell';
        document.addEventListener('pointerdown', function (e) {
            var el = e.target && e.target.closest ? e.target.closest(rippleSel) : null;
            if (!el || el.disabled) return;
            var r = el.getBoundingClientRect();
            var size = Math.max(r.width, r.height) * 1.45;
            var dot = document.createElement('span');
            dot.className = 'sos-ripple';
            dot.style.width = size + 'px';
            dot.style.height = size + 'px';
            dot.style.left = (e.clientX - r.left - size / 2) + 'px';
            dot.style.top = (e.clientY - r.top - size / 2) + 'px';
            el.appendChild(dot);
            window.setTimeout(function () {
                if (dot.parentNode) dot.parentNode.removeChild(dot);
            }, 560);
        }, { passive: true });

        var hasPointer = !window.matchMedia || window.matchMedia('(any-pointer: fine)').matches || window.innerWidth >= 992;
        if (!hasPointer) return;

        /* 2. Subtle 3D perspective tilt on Hero Dispatch Console */
        var frame = document.querySelector('[data-hero-frame]');
        if (frame) {
            frame.addEventListener('pointermove', function (e) {
                var r = frame.getBoundingClientRect();
                var nx = ((e.clientX - r.left) / Math.max(1, r.width) - 0.5) * 2;
                var ny = ((e.clientY - r.top) / Math.max(1, r.height) - 0.5) * 2;
                frame.style.transform = 'perspective(1100px) rotateY(' + (nx * 2.4).toFixed(2) + 'deg) rotateX(' + (-ny * 1.9).toFixed(2) + 'deg)';
            }, { passive: true });
            frame.addEventListener('pointerleave', function () {
                frame.style.transform = '';
            });
        }

        /* 3. Cursor-tracking accent spotlight sheen across cards & ledger cells */
        var selector = '.dispatch-step, .stat-card, .card-soslink, .problem-row, .kpi-cell, .hotline-cell, .dir-row, .auth-panel';
        document.addEventListener('pointermove', function (e) {
            var target = e.target && e.target.closest ? e.target.closest(selector) : null;
            if (!target) return;
            var r = target.getBoundingClientRect();
            target.style.setProperty('--mx', (e.clientX - r.left).toFixed(1) + 'px');
            target.style.setProperty('--my', (e.clientY - r.top).toFixed(1) + 'px');
        }, { passive: true });

        /* 4. Magnetic cursor pull on primary CTA buttons (GSAP quickTo) */
        if (hasGsap) {
            document.querySelectorAll('.hero-actions .btn, .closing-band .btn, .sos-emergency-btn').forEach(function (btn) {
                var xTo = gsap.quickTo(btn, 'x', { duration: 0.28, ease: 'power3.out' });
                var yTo = gsap.quickTo(btn, 'y', { duration: 0.28, ease: 'power3.out' });
                btn.addEventListener('pointermove', function (e) {
                    var r = btn.getBoundingClientRect();
                    var dx = ((e.clientX - r.left) / Math.max(1, r.width) - 0.5) * 8;
                    var dy = ((e.clientY - r.top) / Math.max(1, r.height) - 0.5) * 6;
                    xTo(dx);
                    yTo(dy);
                }, { passive: true });
                btn.addEventListener('pointerleave', function () {
                    xTo(0);
                    yTo(0);
                });
            });
        }

        /* 5. Sliding Magic Nav Underline in public desktop header */
        var navList = document.querySelector('.sos-public-menu .navbar-nav');
        if (navList) {
            var links = Array.prototype.slice.call(navList.querySelectorAll('.nav-link'));
            if (links.length > 1) {
                var line = document.createElement('span');
                line.className = 'nav-magic-line';
                line.setAttribute('aria-hidden', 'true');
                navList.style.position = 'relative';
                navList.appendChild(line);

                var moveLine = function (linkEl) {
                    if (!linkEl || window.innerWidth < 992) {
                        line.style.opacity = '0';
                        return;
                    }
                    var lr = linkEl.getBoundingClientRect();
                    var pr = navList.getBoundingClientRect();
                    line.style.opacity = '1';
                    line.style.width = Math.max(16, lr.width - 20) + 'px';
                    line.style.transform = 'translateX(' + (lr.left - pr.left + 10).toFixed(1) + 'px)';
                };
                var activeLink = navList.querySelector('.nav-link.active');
                if (activeLink) {
                    navList.classList.add('has-magic-line');
                    requestAnimationFrame(function () { moveLine(activeLink); });
                }
                links.forEach(function (lnk) {
                    lnk.addEventListener('pointerenter', function () { moveLine(lnk); });
                    lnk.addEventListener('focus', function () { moveLine(lnk); });
                });
                navList.addEventListener('pointerleave', function () {
                    if (activeLink) moveLine(activeLink);
                    else line.style.opacity = '0';
                });
                window.addEventListener('resize', function () {
                    if (activeLink) moveLine(activeLink);
                }, { passive: true });
            }
        }
    }

    function initHeroLiveLoop() {
        var loopRoot = document.querySelector('[data-hero-loop]');
        if (!loopRoot) return;

        var chips = Array.prototype.slice.call(loopRoot.querySelectorAll('[data-loop-step]'));
        var captionEl = loopRoot.querySelector('[data-hero-loop-caption]');
        var fillEl = loopRoot.querySelector('[data-hero-loop-fill]');
        var pauseBtn = loopRoot.querySelector('[data-loop-pause]');
        var frame = loopRoot.closest('.hero-app-frame');
        if (!chips.length) return;

        var STAGES = [
            { caption: 'Laporan diterima · kode dibuat', ratio: 0.25 },
            { caption: 'Masuk antrean prioritas', ratio: 0.52 },
            { caption: 'Petugas memproses laporan', ratio: 0.78 },
            { caption: 'Penanganan selesai tercatat', ratio: 1.0 }
        ];

        var step = 3;
        var paused = false;
        var timer = null;
        var lastHoverRestart = 0;

        function renderStep(idx, animateCaption) {
            step = idx;
            var info = STAGES[idx] || STAGES[3];
            chips.forEach(function (chip, i) {
                chip.classList.toggle('is-done', i < idx || (idx === 3 && i === 3));
                chip.classList.toggle('is-active', i === idx && idx < 3);
            });
            if (fillEl) {
                fillEl.style.transform = 'scaleX(' + info.ratio + ')';
                fillEl.classList.toggle('is-complete', idx === 3);
            }
            if (captionEl) {
                if (animateCaption && motionAllowed()) {
                    captionEl.classList.add('is-swapping');
                    window.setTimeout(function () {
                        captionEl.textContent = info.caption;
                        captionEl.classList.remove('is-swapping');
                    }, 160);
                } else {
                    captionEl.textContent = info.caption;
                }
            }
        }

        function scheduleNext(customDelay) {
            window.clearTimeout(timer);
            if (paused || !motionAllowed()) return;
            var base = motionMode() === 'dynamic' ? 740 : 1120;
            var wait = typeof customDelay === 'number' ? customDelay : (step === 3 ? base * 1.35 : base);
            timer = window.setTimeout(function () {
                if (document.hidden || paused || !motionAllowed()) {
                    scheduleNext(base);
                    return;
                }
                renderStep((step + 1) % STAGES.length, true);
                scheduleNext();
            }, wait);
        }

        function syncPauseUI() {
            if (!pauseBtn) return;
            var isOff = paused || !motionAllowed();
            pauseBtn.setAttribute('aria-pressed', isOff ? 'true' : 'false');
            var icon = pauseBtn.querySelector('i');
            if (icon) icon.className = isOff ? 'bi bi-play-fill' : 'bi bi-pause-fill';
        }

        renderStep(3, false);
        syncPauseUI();
        if (motionAllowed()) scheduleNext(750);

        if (pauseBtn) {
            pauseBtn.addEventListener('click', function () {
                paused = !paused;
                window.clearTimeout(timer);
                syncPauseUI();
                if (!paused && motionAllowed()) scheduleNext(450);
            });
        }

        if (frame) {
            frame.addEventListener('pointerenter', function () {
                if (paused || !motionAllowed()) return;
                var now = Date.now();
                if (now - lastHoverRestart < 900) return;
                lastHoverRestart = now;
                renderStep(0, true);
                scheduleNext();
            });
        }

        window.addEventListener('soslink:motionchange', function () {
            window.clearTimeout(timer);
            syncPauseUI();
            if (motionAllowed() && !paused) {
                scheduleNext(600);
            } else {
                renderStep(3, false);
            }
        });
    }

    function initFlowDiagram() {
        var root = document.querySelector('[data-flow-diagram]');
        if (!root) return;

        var comets = Array.prototype.slice.call(root.querySelectorAll('[data-flow-comet]'));
        var pauseBtn = root.querySelector('[data-diagram-pause]');
        var nodes = {};
        root.querySelectorAll('[data-flow-node]').forEach(function (g) {
            nodes[g.getAttribute('data-flow-node')] = g;
        });
        if (!comets.length) return;

        var tracks = comets.map(function (path, i) {
            var len = typeof path.getTotalLength === 'function' ? path.getTotalLength() : 160;
            var seg = Math.max(30, Math.min(56, len * 0.32));
            var startBeat = [0.0, 0.30, 0.42, 0.54][i] || 0;
            var durBeat = [0.34, 0.36, 0.34, 0.36][i] || 0.35;
            var targetKey = ['hub', '1', '2', '3'][i] || 'hub';
            return { path: path, len: len, seg: seg, start: startBeat, dur: durBeat, target: targetKey };
        });

        var paused = false;
        var visible = true;
        var rafId = null;
        var epoch = performance.now();

        function setStillFrame() {
            tracks.forEach(function (t) {
                t.path.style.strokeDasharray = t.seg + ' ' + (t.len + t.seg);
                t.path.style.strokeDashoffset = String(-t.len * 0.45);
                t.path.style.opacity = '0.85';
            });
            Object.keys(nodes).forEach(function (k) {
                nodes[k].classList.toggle('is-lit', k === 'hub' || k === '2');
            });
        }

        function syncPauseUI() {
            if (!pauseBtn) return;
            var isOff = paused || !motionAllowed();
            pauseBtn.setAttribute('aria-pressed', isOff ? 'true' : 'false');
            var icon = pauseBtn.querySelector('i');
            if (icon) icon.className = isOff ? 'bi bi-play-fill' : 'bi bi-pause-fill';
        }

        function stopLoop() {
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        }

        function tick(now) {
            if (paused || !visible || !motionAllowed() || window.innerWidth < 520) {
                stopLoop();
                setStillFrame();
                return;
            }
            var cycleMs = 1950;
            var p = ((now - epoch) % cycleMs) / cycleMs;

            var litMap = {};
            if (p < 0.14) litMap['0'] = true;

            tracks.forEach(function (t) {
                var local = (p - t.start) / t.dur;
                if (local >= 0 && local <= 1) {
                    var offset = t.seg - local * (t.len + t.seg);
                    t.path.style.strokeDasharray = t.seg + ' ' + (t.len + t.seg * 2);
                    t.path.style.strokeDashoffset = offset.toFixed(1);
                    t.path.style.opacity = String(Math.sin(local * Math.PI) * 0.95 + 0.05);
                    if (local > 0.68) litMap[t.target] = true;
                } else {
                    t.path.style.opacity = '0';
                }
            });

            Object.keys(nodes).forEach(function (k) {
                nodes[k].classList.toggle('is-lit', !!litMap[k]);
            });

            rafId = requestAnimationFrame(tick);
        }

        function startLoop(reset) {
            if (reset) epoch = performance.now();
            if (paused || !visible || !motionAllowed() || window.innerWidth < 520) {
                stopLoop();
                setStillFrame();
                return;
            }
            if (rafId === null) rafId = requestAnimationFrame(tick);
        }

        if ('IntersectionObserver' in window) {
            var obs = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    visible = entry.isIntersecting;
                    if (visible) startLoop(false);
                    else stopLoop();
                });
            }, { threshold: 0.1 });
            obs.observe(root);
        }

        if (pauseBtn) {
            pauseBtn.addEventListener('click', function () {
                paused = !paused;
                syncPauseUI();
                if (paused) stopLoop();
                else startLoop(false);
            });
        }

        root.addEventListener('pointerenter', function () {
            if (!paused && motionAllowed()) startLoop(true);
        });

        window.addEventListener('soslink:motionchange', function () {
            syncPauseUI();
            startLoop(true);
        });

        syncPauseUI();
        startLoop(true);
    }

    function initWordHighlight() {
        var nodes = document.querySelectorAll('[data-word-highlight]');
        if (!nodes.length) return;

        var items = [];
        nodes.forEach(function (el) {
            var words = [];
            function wrapTextNode(textNode) {
                var parts = textNode.nodeValue.split(/(\s+)/);
                if (parts.length <= 1 && !parts[0].trim()) return;
                var frag = document.createDocumentFragment();
                parts.forEach(function (part) {
                    if (!part) return;
                    if (/^\s+$/.test(part)) {
                        frag.appendChild(document.createTextNode(part));
                    } else {
                        var span = document.createElement('span');
                        span.className = 'wh-word';
                        span.textContent = part;
                        frag.appendChild(span);
                        words.push(span);
                    }
                });
                textNode.parentNode.replaceChild(frag, textNode);
            }

            var walk = function (parent) {
                Array.prototype.slice.call(parent.childNodes).forEach(function (child) {
                    if (child.nodeType === 3) wrapTextNode(child);
                    else if (child.nodeType === 1) walk(child);
                });
            };
            walk(el);
            if (words.length) items.push({ el: el, words: words });
        });

        if (!items.length) return;

        var ticking = false;
        function update() {
            ticking = false;
            var allow = motionAllowed();
            var vh = window.innerHeight || 900;
            items.forEach(function (item) {
                if (!allow) {
                    item.words.forEach(function (w) { w.classList.add('is-on'); });
                    return;
                }
                var rect = item.el.getBoundingClientRect();
                var startY = vh * 0.84;
                var endY = vh * 0.34;
                var progress = (startY - rect.top) / Math.max(1, startY - endY);
                progress = Math.max(0, Math.min(1, progress));
                var litCount = Math.round(progress * item.words.length);
                item.words.forEach(function (w, idx) {
                    w.classList.toggle('is-on', idx < litCount);
                });
            });
        }

        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
        window.addEventListener('resize', update, { passive: true });
        window.addEventListener('soslink:motionchange', update);
        update();
    }

    function initBarAnimations() {
        var bars = Array.prototype.slice.call(document.querySelectorAll('.status-bar-fill, .segmented-bar-seg'));
        if (!bars.length || !motionAllowed()) return;

        bars.forEach(function (bar) { bar.classList.add('bar-anim-pending'); });

        var reveal = function (bar, idx) {
            window.setTimeout(function () {
                bar.classList.remove('bar-anim-pending');
                bar.classList.add('is-revealed');
            }, Math.min(idx, 8) * 70);
        };

        if ('IntersectionObserver' in window) {
            var obs = new IntersectionObserver(function (entries, observer) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    var idx = bars.indexOf(entry.target);
                    reveal(entry.target, Math.max(0, idx));
                    observer.unobserve(entry.target);
                });
            }, { threshold: 0.15 });
            bars.forEach(function (bar) { obs.observe(bar); });
        } else {
            bars.forEach(reveal);
        }

        window.setTimeout(function () {
            bars.forEach(function (bar) {
                bar.classList.remove('bar-anim-pending');
                bar.classList.add('is-revealed');
            });
        }, 1800);
    }

    function initCountUp() {
        if (!motionAllowed()) return;
        var nodes = document.querySelectorAll('.stat-value, .hero-metric-value, .hero-ledger-val[data-count-to], [data-count-to]');
        if (!nodes.length) return;

        function animateValue(el, target) {
            var duration = 1100;
            var start = performance.now();
            function tick(now) {
                var progress = Math.min(1, (now - start) / duration);
                var eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = String(Math.round(target * eased));
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = String(target);
                }
            }
            requestAnimationFrame(tick);
        }

        var targets = [];
        nodes.forEach(function (el) {
            var raw = (el.getAttribute('data-count-to') || el.textContent || '').trim();
            if (!/^\d+$/.test(raw)) return;
            var num = parseInt(raw, 10);
            if (!Number.isFinite(num) || num <= 0) return;
            targets.push({ el: el, num: num });
        });
        if (!targets.length) return;

        if ('IntersectionObserver' in window) {
            var obs = new IntersectionObserver(function (entries, observer) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    var el = entry.target;
                    var num = parseInt(el.getAttribute('data-count-target') || '0', 10);
                    if (num > 0) animateValue(el, num);
                    observer.unobserve(el);
                });
            }, { threshold: 0.25 });
            targets.forEach(function (t) {
                t.el.setAttribute('data-count-target', String(t.num));
                obs.observe(t.el);
            });
        } else {
            targets.forEach(function (t) { animateValue(t.el, t.num); });
        }
    }

    function initNavbarScroll() {
        var nav = document.querySelector('.soslink-navbar');
        if (!nav) return;

        var progressBar = document.createElement('div');
        progressBar.className = 'sos-scroll-progress';
        progressBar.setAttribute('aria-hidden', 'true');
        nav.appendChild(progressBar);

        var ticking = false;
        function update() {
            var y = window.scrollY || 0;
            nav.classList.toggle('is-scrolled', y > 8);
            var maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            var ratio = document.documentElement.scrollHeight > window.innerHeight + 80
                ? Math.max(0, Math.min(1, y / maxScroll))
                : 0;
            progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
            ticking = false;
        }
        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
        window.addEventListener('resize', update, { passive: true });
        update();
    }

    /* ========================================================
       3. Page Transition Bar
       ======================================================== */
    function initPageTransition() {
        if (!document.body) return;

        var bar = document.createElement('div');
        bar.className = 'sos-page-transition';
        bar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(bar);

        window.addEventListener('pageshow', function () {
            bar.classList.remove('is-active');
            document.body.classList.remove('is-navigating');
        });

        document.addEventListener('click', function (event) {
            if (motionMode() === 'reduced' || reducedMedia.matches) return;
            if (event.defaultPrevented || event.button !== 0) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (!event.target || !event.target.closest) return;

            var link = event.target.closest('a[href]');
            if (!link) return;
            if (link.hasAttribute('data-no-transition') || link.hasAttribute('download')) return;
            if (link.hasAttribute('data-bs-toggle')) return;

            var target = link.getAttribute('target');
            if (target && target !== '_self') return;

            var href = link.getAttribute('href');
            if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:|data:)/i.test(href)) return;

            var url;
            try {
                url = new URL(link.href, window.location.href);
            } catch (error) {
                return;
            }
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search) return;
            if (url.href === window.location.href) return;

            event.preventDefault();
            bar.classList.add('is-active');
            document.body.classList.add('is-navigating');
            var delay = motionMode() === 'dynamic' ? 100 : 150;
            window.setTimeout(function () { window.location.assign(url.href); }, delay);
        });
    }

    /* ========================================================
       4. Peta Leaflet, Marker Kustom, Detail Panel & Rute
       ======================================================== */
    function addPulse(map, latlng, group) {
        if (!motionAllowed() || !window.L || !map) return null;
        var pulse = L.marker(latlng, {
            icon: L.divIcon({
                className: 'sos-marker-pulse',
                html: '<span></span>',
                iconSize: [28, 28],
                iconAnchor: [14, 14]
            }),
            interactive: false,
            keyboard: false
        }).addTo(map);
        if (group) group.addLayer(pulse);
        return pulse;
    }

    function drawRoutePolyline(map, coords, points) {
        if (!map || !window.L || !coords || !coords.length) return null;
        if (routeLayerGroup) {
            map.removeLayer(routeLayerGroup);
            routeLayerGroup = null;
        }
        var layers = [];
        var hasGpsLead = Array.isArray(points) && points.length >= 2 && points[0] && points[0].is_gps;
        if (hasGpsLead) {
            layers.push(L.polyline([coords[0], coords[1]], {
                color: '#10B981', weight: 4, opacity: 0.9, dashArray: '6 8', lineCap: 'round'
            }));
            if (coords.length > 2) {
                var netCoords = coords.slice(1);
                layers.push(L.polyline(netCoords, { color: '#FFFFFF', weight: 7, opacity: 0.92, lineCap: 'round', lineJoin: 'round' }));
                layers.push(L.polyline(netCoords, { color: '#2878D4', weight: 4, opacity: 0.96, lineCap: 'round', lineJoin: 'round' }));
            }
        } else {
            layers.push(L.polyline(coords, { color: '#FFFFFF', weight: 7, opacity: 0.92, lineCap: 'round', lineJoin: 'round' }));
            layers.push(L.polyline(coords, { color: '#2878D4', weight: 4, opacity: 0.96, lineCap: 'round', lineJoin: 'round' }));
        }
        var boundsPoly = L.polyline(coords, { opacity: 0 });
        layers.push(boundsPoly);
        routeLayerGroup = L.layerGroup(layers).addTo(map);
        window.soslinkRouteLayer = routeLayerGroup;
        return boundsPoly;
    }

    function iconForCategory(category) {
        var c = String(category || '').toLowerCase();
        if (c.indexOf('bakar') !== -1 || c.indexOf('damkar') !== -1) return 'bi-fire';
        if (c.indexOf('polisi') !== -1 || c.indexOf('keamanan') !== -1) return 'bi-shield-fill';
        if (c.indexOf('puskesmas') !== -1 || c.indexOf('rumah sakit') !== -1 || c.indexOf('medis') !== -1 || c.indexOf('ambulans') !== -1) return 'bi-hospital-fill';
        return 'bi-geo-alt-fill';
    }

    function renderMapDetail(item) {
        var detailEl = document.getElementById('map-detail');
        if (!detailEl || !item) return;
        var gmapsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(Number(item.lat).toFixed(6) + ',' + Number(item.lng).toFixed(6));
        var phoneHtml = '';
        if (item.phone) {
            var clean = String(item.phone).replace(/[^0-9+]/g, '');
            phoneHtml = '<a class="btn btn-sm btn-soslink flex-grow-1" href="tel:' + escapeHtml(clean) + '">'
                + '<i class="bi bi-telephone-fill me-1" aria-hidden="true"></i>' + escapeHtml(item.phone) + '</a>';
        }
        var routeBtns = '';
        if (item.location_id && document.getElementById('route-form')) {
            routeBtns =
                '<div class="d-flex gap-2 mt-2">'
                + '<button class="btn btn-sm btn-soslink-outline flex-grow-1" type="button" data-pick-start="' + escapeHtml(item.location_id) + '">'
                + '<i class="bi bi-geo me-1" aria-hidden="true"></i>Jadikan Asal</button>'
                + '<button class="btn btn-sm btn-soslink-primary flex-grow-1" type="button" data-pick-end="' + escapeHtml(item.location_id) + '">'
                + '<i class="bi bi-sign-turn-right me-1" aria-hidden="true"></i>Jadikan Tujuan</button>'
                + '</div>';
        }
        detailEl.innerHTML =
            '<div class="d-flex align-items-start gap-2 mb-1">'
            + '<span class="icon-tile" style="width:36px;height:36px;min-width:36px"><i class="bi ' + iconForCategory(item.category) + '"></i></span>'
            + '<div class="min-w-0"><div class="fw-700">' + escapeHtml(item.title) + '</div>'
            + (item.description ? '<div class="small text-muted">' + escapeHtml(item.description) + '</div>' : '')
            + '</div></div>'
            + (item.address ? '<div class="small text-muted mt-1"><i class="bi bi-pin-map me-1"></i>' + escapeHtml(item.address) + '</div>' : '')
            + '<div class="small text-muted mt-1"><i class="bi bi-crosshair me-1"></i>'
            + Number(item.lat).toFixed(5) + ', ' + Number(item.lng).toFixed(5) + '</div>'
            + routeBtns
            + '<div class="d-flex gap-2 mt-2">'
            + phoneHtml
            + '<a class="btn btn-sm btn-soslink-outline flex-grow-1" href="' + gmapsUrl + '" target="_blank" rel="noopener">'
            + '<i class="bi bi-compass me-1" aria-hidden="true"></i>Google Maps</a>'
            + '</div>';

        var startBtn = detailEl.querySelector('[data-pick-start]');
        var endBtn = detailEl.querySelector('[data-pick-end]');
        if (startBtn) {
            startBtn.addEventListener('click', function () {
                var sel = document.getElementById('route_start');
                if (sel) {
                    sel.value = String(item.location_id);
                    if (window.soslinkToast) window.soslinkToast('Titik asal: ' + item.title, 'info', 2200);
                }
            });
        }
        if (endBtn) {
            endBtn.addEventListener('click', function () {
                var startSel = document.getElementById('route_start');
                var endSel = document.getElementById('route_end');
                var form = document.getElementById('route-form');
                if (endSel) endSel.value = String(item.location_id);
                if (startSel && !startSel.value && window.soslinkUserCoords) {
                    startSel.value = 'gps';
                }
                if (form && startSel && startSel.value && startSel.value !== String(item.location_id)) {
                    form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
                } else if (window.soslinkToast) {
                    window.soslinkToast('Titik tujuan: ' + item.title + '. Pilih titik asal lalu klik Tampilkan Rute.', 'info', 2800);
                }
            });
        }
    }

    function initMap() {
        var el = document.getElementById('soslink-map');
        if (!el || !window.L) return;

        el.classList.add('is-loading');
        var clearSkeleton = function () { el.classList.remove('is-loading'); };
        var skeletonTimer = window.setTimeout(clearSkeleton, 4000);

        var config = window.SOSLINK_MAP || {};
        var map = L.map(el).setView(config.center || [-6.9175, 107.6191], config.zoom || 12);

        var tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        tiles.once('load', function () {
            window.clearTimeout(skeletonTimer);
            clearSkeleton();
        });

        var group = L.featureGroup();
        var listEl = document.getElementById('map-list');
        var listButtons = [];
        var markersData = config.markers || [];

        if (listEl && markersData.length) {
            listEl.innerHTML = '';
        }

        if (Array.isArray(config.edges) && config.edges.length) {
            config.edges.forEach(function (pair) {
                L.polyline(pair, {
                    color: '#64748B',
                    weight: 2,
                    opacity: 0.42,
                    dashArray: '5 7',
                    interactive: false
                }).addTo(map);
            });
        }

        markersData.forEach(function (item, idx) {
            var position = [Number(item.lat), Number(item.lng)];
            addPulse(map, position, group);
            var marker = L.marker(position, { icon: createCustomPinIcon(iconForCategory(item.category)) });
            var popup = '<div class="fw-700 mb-1">' + escapeHtml(item.title) + '</div>';
            if (item.description) popup += '<div class="text-muted small mb-2">' + escapeHtml(item.description) + '</div>';
            if (item.phone) {
                popup += '<a class="btn btn-sm btn-soslink" href="tel:' + escapeHtml(String(item.phone).replace(/[^0-9+]/g, '')) + '">'
                    + '<i class="bi bi-telephone me-1"></i>' + escapeHtml(item.phone) + '</a>';
            }
            marker.bindPopup(popup);
            marker.on('click', function () {
                renderMapDetail(item);
                listButtons.forEach(function (btn, bIdx) {
                    btn.classList.toggle('is-active', bIdx === idx);
                });
            });
            marker.addTo(map);
            group.addLayer(marker);

            if (listEl) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'map-facility-btn';
                btn.innerHTML =
                    '<div class="min-w-0">'
                    + '<div class="fw-700 small text-truncate">' + escapeHtml(item.title) + '</div>'
                    + (item.description ? '<div class="text-muted text-truncate" style="font-size:.74rem">' + escapeHtml(item.description) + '</div>' : '')
                    + '</div>'
                    + '<i class="bi bi-arrow-up-right text-muted flex-shrink-0" aria-hidden="true"></i>';
                btn.addEventListener('click', function () {
                    listButtons.forEach(function (b) { b.classList.remove('is-active'); });
                    btn.classList.add('is-active');
                    var flyDur = !motionAllowed() ? 0 : (motionMode() === 'dynamic' ? 0.42 : 0.68);
                    map.flyTo(position, Math.max(map.getZoom(), 15), { duration: flyDur });
                    marker.openPopup();
                    renderMapDetail(item);
                });
                listEl.appendChild(btn);
                listButtons.push(btn);
            }
        });

        if (group.getLayers().length) {
            map.fitBounds(group.getBounds().pad(0.25));
        }

        if (config.route && config.route.length) {
            var coords = config.route.map(function (point) {
                return [Number(point.lat), Number(point.lng)];
            });
            var poly = drawRoutePolyline(map, coords);
            if (poly) map.fitBounds(poly.getBounds().pad(0.25));
        }

        window.soslinkMap = map;
        window.soslinkMarkerGroup = group;

        if (config.clickToSet) {
            var existing = currentReportCoordinates();
            if (existing) {
                showReportPoint(existing.lat, existing.lng, 'Titik kejadian');
                if (window.soslinkResolvePoint) window.soslinkResolvePoint(existing.lat, existing.lng, 'silent');
            }
            map.on('click', function (event) {
                var lat = Number(event.latlng.lat.toFixed(7));
                var lng = Number(event.latlng.lng.toFixed(7));
                writeReportCoordinates(lat, lng);
                showReportPoint(lat, lng, 'Titik kejadian dipilih');
                setLocateStatus('Titik dipilih. Mencari alamat dan wilayah...', 'loading');
                if (window.soslinkResolvePoint) window.soslinkResolvePoint(lat, lng, 'manual');
            });
        }
    }

    /* ========================================================
       5. Geolokasi & Deteksi Wilayah Akurat (Nominatim)
       ======================================================== */
    function levelLabelIndonesian(level) {
        return ({
            provinsi: 'Provinsi',
            kabupaten: 'Kabupaten/Kota',
            kecamatan: 'Kecamatan',
            kelurahan: 'Kelurahan/Desa'
        })[String(level || '').toLowerCase()] || '';
    }

    function initGeolocation() {
        var buttons = document.querySelectorAll('[data-locate], [data-locate-refresh]');
        var autoTarget = document.querySelector('[data-auto-locate]');
        if (!buttons.length && !autoTarget) return;

        var latInput = document.getElementById('report_latitude');
        var lngInput = document.getElementById('report_longitude');
        var hasReportInputs = !!(latInput && lngInput);
        var mapAreaEl = document.querySelector('[data-map-area]');
        var addressInput = document.querySelector('[data-address-input]') || document.getElementById('address_text');
        var regionSelect = document.querySelector('[data-region-select]') || document.getElementById('region_id');
        var regionManualInput = document.getElementById('region_manual');
        var stateText = document.querySelector('[data-location-state-text]');
        var stateDot = document.querySelector('.location-state-dot');
        var latlngText = document.querySelector('[data-location-latlng]');
        var accuracyText = document.querySelector('[data-location-accuracy]');
        var manualToggle = document.querySelector('[data-manual-location-toggle]');
        var focusMapBtn = document.querySelector('[data-focus-map]');
        var userMarker = null;
        var userAccuracy = null;
        var addressDirty = !!(addressInput && addressInput.value && addressInput.value.trim() !== '');
        var regionDirty = !!(regionManualInput && regionManualInput.value === '1');
        var lastGeocodeKey = '';
        var lastRequestId = 0;

        function setRegionManualFlag(isManual) {
            regionDirty = !!isManual;
            if (regionManualInput) regionManualInput.value = isManual ? '1' : '0';
        }

        function setLocationState(kind, text) {
            if (stateText) stateText.textContent = text;
            if (stateDot) {
                stateDot.className = 'location-state-dot '
                    + (kind === 'ok' ? 'is-ok' : kind === 'error' ? 'is-error' : kind === 'warning' ? 'is-warning' : 'is-loading');
            }
        }

        function setMeta(lat, lng, accuracy) {
            if (latlngText && validCoordinates(lat, lng)) latlngText.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
            if (accuracyText) {
                accuracyText.textContent = (accuracy && isFinite(accuracy) && accuracy > 0)
                    ? ('Akurasi ±' + Math.round(accuracy) + ' m')
                    : 'Akurasi belum diketahui';
            }
        }

        if (addressInput) {
            addressInput.addEventListener('input', function (event) {
                if (event && event.isTrusted) {
                    addressDirty = addressInput.value.trim() !== '';
                }
            });
        }
        if (regionSelect) {
            regionSelect.addEventListener('change', function (event) {
                if (event && event.isTrusted) {
                    setRegionManualFlag(regionSelect.value !== '');
                    syncRegionDisplaysFromSelect();
                }
            });
        }
        if (manualToggle && regionSelect) {
            var manualWrap = regionSelect.closest('.mt-3') || regionSelect.parentNode;
            function setManual(open) {
                manualToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (manualWrap) manualWrap.classList.toggle('is-open', open);
                regionSelect.classList.toggle('is-manual-open', open);
                if (open) regionSelect.focus({ preventScroll: false });
            }
            if (manualWrap) manualWrap.classList.remove('is-open');
            manualToggle.addEventListener('click', function () {
                var expanded = manualToggle.getAttribute('aria-expanded') === 'true';
                setManual(!expanded);
            });
            window.soslinkOpenManualRegion = function () { setManual(true); };
        }
        if (focusMapBtn) {
            focusMapBtn.addEventListener('click', function () {
                var mapEl = document.getElementById('soslink-map');
                if (mapEl) mapEl.scrollIntoView({ behavior: motionAllowed() ? 'smooth' : 'auto', block: 'center' });
            });
        }

        function normalizeName(value) {
            return String(value || '')
                .toLowerCase()
                .replace(/^(kota administrasi|kabupaten|kota|kab\.|kec\.|kecamatan|kelurahan|desa|provinsi|daerah khusus ibukota|daerah istimewa)\s+/g, '')
                .replace(/[^a-z0-9\s]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function getRegionOptions() {
            if (!regionSelect) return [];
            return Array.prototype.slice.call(regionSelect.options || []).filter(function (o) { return o.value; }).map(function (o) {
                return {
                    value: o.value,
                    name: o.getAttribute('data-region-name') || o.textContent || '',
                    level: (o.getAttribute('data-region-level') || '').toLowerCase(),
                    norm: normalizeName(o.getAttribute('data-region-name') || o.textContent || '')
                };
            });
        }

        function pickRegionFromAddress(address) {
            if (!regionSelect || !address) return null;
            var options = getRegionOptions();
            var byLevel = {
                kelurahan: [address.village, address.hamlet, address.neighbourhood, address.quarter, address.residential],
                kecamatan: [address.city_district, address.district, address.suburb, address.municipality],
                kabupaten: [address.city, address.town, address.county, address.regency, address.state_district],
                provinsi: [address.state, address.province]
            };
            var levels = ['kelurahan', 'kecamatan', 'kabupaten', 'provinsi'];
            var best = null;
            var bestScore = -1;

            levels.forEach(function (level, levelIndex) {
                var candidates = (byLevel[level] || []).filter(Boolean);
                candidates.forEach(function (candidate) {
                    var c = normalizeName(candidate);
                    if (!c) return;
                    options.forEach(function (opt) {
                        if (opt.level !== level || !opt.norm) return;
                        var score = -1;
                        if (c === opt.norm) {
                            score = 120 - (levelIndex * 5);
                        } else if (c.length >= 5 && opt.norm.length >= 5 && (c.indexOf(opt.norm) !== -1 || opt.norm.indexOf(c) !== -1)) {
                            score = 90 - (levelIndex * 5);
                        }
                        if (score > bestScore) { bestScore = score; best = opt; }
                    });
                });
            });

            // Loose fallback: exact match only across city/state to avoid false region mismatch.
            if (!best) {
                var loose = [address.city, address.county, address.state_district, address.state, address.province].filter(Boolean);
                loose.forEach(function (candidate) {
                    var c = normalizeName(candidate);
                    if (!c) return;
                    options.forEach(function (opt) {
                        if (!opt.norm) return;
                        if (c === opt.norm && 70 > bestScore) {
                            bestScore = 70;
                            best = opt;
                        }
                    });
                });
            }
            return best;
        }

        function findOptionByValue(value) {
            if (!regionSelect) return null;
            var options = getRegionOptions();
            for (var i = 0; i < options.length; i++) {
                if (String(options[i].value) === String(value)) return options[i];
            }
            return null;
        }

        function syncRegionDisplaysFromSelect() {
            var pill = document.querySelector('[data-selected-region]');
            var selected = regionSelect ? findOptionByValue(regionSelect.value) : null;
            if (pill) {
                if (selected) {
                    var lbl = levelLabelIndonesian(selected.level);
                    pill.textContent = selected.name + (lbl ? ' · ' + lbl : '');
                    pill.classList.remove('is-empty');
                } else {
                    pill.textContent = 'Belum ada wilayah dipilih. Aktifkan GPS atau pilih manual.';
                    pill.classList.add('is-empty');
                }
            }
        }

        function applyRegion(option) {
            if (!regionSelect || !option || !option.value) return false;
            var exists = regionSelect.querySelector('option[value="' + String(option.value).replace(/"/g, '\\"') + '"]');
            if (!exists) return false;
            regionSelect.value = String(option.value);
            regionSelect.dispatchEvent(new Event('change', { bubbles: true }));
            syncRegionDisplaysFromSelect();
            return true;
        }

        function cleanAreaPart(value) {
            var v = String(value || '').trim();
            if (!v || /^r[tw]\.?\s*\d+$/i.test(v) || /^\d{4,6}$/.test(v)) return '';
            return v;
        }

        function extractAddressParts(address) {
            var pick = function (list) {
                for (var i = 0; i < list.length; i++) {
                    var c = cleanAreaPart(list[i]);
                    if (c) return c;
                }
                return '';
            };
            return {
                provinsi: pick([address.state, address.province]),
                kabupaten: pick([address.city, address.town, address.county, address.regency, address.state_district]),
                kecamatan: pick([address.city_district, address.district, address.suburb, address.municipality]),
                kelurahan: pick([address.village, address.hamlet, address.quarter, address.residential, address.neighbourhood])
            };
        }

        function fillDisplayFromAddress(address) {
            var displays = document.querySelectorAll('[data-region-display]');
            if (!displays.length) return;
            var parts = extractAddressParts(address || {});
            // Kosongkan dulu agar data lama tidak tertinggal, lalu isi dengan nama wilayah Nominatim asli.
            displays.forEach(function (el) {
                var level = el.getAttribute('data-region-display');
                el.value = parts[level] || '';
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        function reverseGeocode(lat, lng, source) {
            var shouldRun = hasReportInputs || !!mapAreaEl;
            if (!shouldRun) return Promise.resolve(null);
            var key = lat.toFixed(4) + ',' + lng.toFixed(4);
            if (key === lastGeocodeKey && source === 'silent') return Promise.resolve(null);
            lastGeocodeKey = key;
            var reqId = ++lastRequestId;

            if (source !== 'silent') {
                setLocateStatus('Mencocokkan alamat dan wilayah...', 'loading');
                setLocationState('loading', 'Mencocokkan alamat dan wilayah...');
            }

            var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='
                + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng)
                + '&zoom=18&addressdetails=1&accept-language=id';

            return fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (reqId !== lastRequestId || !data) return null;
                    var address = data.address || {};
                    var parts = extractAddressParts(address);

                    // Halaman Peta (bukan form laporan): tampilkan nama wilayah asli di chip area.
                    if (!hasReportInputs && mapAreaEl) {
                        var areaList = [parts.kecamatan, parts.kabupaten, parts.provinsi].filter(Boolean);
                        if (areaList.length) {
                            mapAreaEl.textContent = 'Lokasi Anda: ' + areaList.join(', ');
                            mapAreaEl.hidden = false;
                        }
                        setLocateStatus('Lokasi Anda ditemukan pada peta.', 'ok');
                        return data;
                    }

                    var pickedRegion = pickRegionFromAddress(address);
                    fillDisplayFromAddress(address);

                    var detectedList = [parts.kelurahan, parts.kecamatan, parts.kabupaten, parts.provinsi].filter(Boolean);
                    var detectedLabel = detectedList.join(', ');
                    var deepestLevel = parts.kelurahan ? 'kelurahan'
                        : (parts.kecamatan ? 'kecamatan'
                            : (parts.kabupaten ? 'kabupaten' : (parts.provinsi ? 'provinsi' : '')));

                    if (!regionDirty) {
                        if (pickedRegion && pickedRegion.level === deepestLevel) {
                            applyRegion(pickedRegion);
                        } else if (regionSelect) {
                            // Biarkan server mendaftarkan/meresolusi wilayah lengkap dari detected_* agar sesuai peta.
                            regionSelect.value = '';
                            regionSelect.dispatchEvent(new Event('change', { bubbles: true }));
                        }

                        var pill = document.querySelector('[data-selected-region]');
                        if (pill) {
                            if (detectedLabel) {
                                pill.textContent = detectedLabel;
                                pill.classList.remove('is-empty');
                            } else if (pickedRegion) {
                                var lbl = levelLabelIndonesian(pickedRegion.level);
                                pill.textContent = pickedRegion.name + (lbl ? ' · ' + lbl : '');
                                pill.classList.remove('is-empty');
                            } else {
                                pill.textContent = 'Wilayah belum terdeteksi otomatis. Pilih wilayah secara manual.';
                                pill.classList.add('is-empty');
                            }
                        }
                    }

                    if (!addressDirty && data.display_name && addressInput) {
                        addressInput.value = String(data.display_name);
                        addressInput.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    var hasDetectedRegion = !!(detectedLabel || pickedRegion);
                    var msg = hasDetectedRegion
                        ? 'Lokasi ditemukan. Alamat dan wilayah disesuaikan otomatis sesuai peta.'
                        : 'Lokasi ditemukan, tetapi wilayah belum terdeteksi. Silakan pilih manual.';
                    setLocateStatus(msg, hasDetectedRegion ? 'ok' : 'warning');
                    setLocationState(hasDetectedRegion ? 'ok' : 'warning', hasDetectedRegion ? 'Lokasi berhasil ditemukan.' : 'Lokasi ditemukan, wilayah perlu dipilih manual.');
                    if (!hasDetectedRegion && window.soslinkOpenManualRegion) window.soslinkOpenManualRegion();
                    return data;
                })
                .catch(function () {
                    if (reqId !== lastRequestId) return null;
                    setLocateStatus('Koordinat didapat, tetapi alamat/wilayah gagal dimuat. Isi manual jika perlu.', 'warning');
                    setLocationState('warning', 'Koordinat didapat, alamat belum bisa dimuat.');
                    return null;
                });
        }

        function setInputs(lat, lng) {
            if (!hasReportInputs) return;
            writeReportCoordinates(lat, lng);
            setMeta(lat, lng, null);
        }

        function showUserLocation(lat, lng, accuracy, source) {
            var map = window.soslinkMap;
            if (!map || !window.L || !validCoordinates(lat, lng)) return;
            if (userAccuracy) { map.removeLayer(userAccuracy); userAccuracy = null; }
            if (userMarker) { map.removeLayer(userMarker); userMarker = null; }
            if (accuracy && isFinite(accuracy) && accuracy > 0 && accuracy < 150000) {
                userAccuracy = L.circle([lat, lng], {
                    radius: Math.min(accuracy, 5000),
                    color: '#2878D4',
                    weight: 1,
                    fillColor: '#2878D4',
                    fillOpacity: 0.10
                }).addTo(map);
            }
            userMarker = L.circleMarker([lat, lng], {
                radius: 8,
                color: '#FFFFFF',
                weight: 3,
                fillColor: '#2878D4',
                fillOpacity: 1
            }).addTo(map).bindPopup('Lokasi Anda');

            if (hasReportInputs) {
                showReportPoint(lat, lng, 'Lokasi Anda');
            } else {
                var targetZoom = Math.max(map.getZoom(), 15);
                map.setView([lat, lng], targetZoom, { animate: motionAllowed() });
                userMarker.openPopup();
            }
            setMeta(lat, lng, accuracy);
            window.soslinkUserCoords = { lat: lat, lng: lng };
            var startLatIn = document.getElementById('route_start_lat');
            var startLngIn = document.getElementById('route_start_lng');
            var gpsOpt = document.querySelector('#route_start [data-gps-option]');
            var startSel = document.getElementById('route_start');
            if (startLatIn) startLatIn.value = String(lat);
            if (startLngIn) startLngIn.value = String(lng);
            if (gpsOpt) gpsOpt.hidden = false;
            if (startSel && !startSel.value) startSel.value = 'gps';
            reverseGeocode(lat, lng, source);
        }

        function locate(opts) {
            var silent = opts && opts.silent;
            var button = opts && opts.button;
            if (!silent) {
                setRegionManualFlag(false);
                addressDirty = false;
            }
            if (button) { button.disabled = true; button.classList.add('is-loading'); }
            if (!silent) {
                setLocateStatus('Mencari lokasi Anda...', 'loading');
                setLocationState('loading', 'Sedang mendeteksi lokasi Anda...');
            }

            function finish() {
                if (button) { button.disabled = false; button.classList.remove('is-loading'); }
            }

            if (!navigator.geolocation) {
                finish();
                var msg = 'Browser tidak mendukung geolokasi. ' + (hasReportInputs ? 'Klik peta atau isi alamat manual.' : 'Pilih titik pada peta secara manual.');
                if (!silent) { setLocateStatus(msg, 'error'); setLocationState('error', 'Geolokasi tidak didukung browser.'); }
                return;
            }
            if (window.isSecureContext === false && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                finish();
                var secureMsg = 'Fitur lokasi memerlukan HTTPS atau localhost. Klik peta atau isi alamat manual.';
                if (!silent) { setLocateStatus(secureMsg, 'error'); setLocationState('error', 'Konteks tidak aman untuk GPS.'); }
                return;
            }

            navigator.geolocation.getCurrentPosition(function (position) {
                finish();
                var lat = Number(position.coords.latitude);
                var lng = Number(position.coords.longitude);
                var acc = Number(position.coords.accuracy || 0);
                if (!validCoordinates(lat, lng)) {
                    if (!silent) { setLocateStatus('Koordinat lokasi tidak valid. Klik peta atau isi alamat manual.', 'error'); setLocationState('error', 'Koordinat tidak valid.'); }
                    return;
                }
                setInputs(lat, lng);
                if (!silent) { setLocateStatus('Lokasi ditemukan. Memeriksa alamat dan wilayah...', 'loading'); setLocationState('loading', 'Lokasi ditemukan, memeriksa alamat...'); }
                showUserLocation(lat, lng, acc, silent ? 'silent' : 'manual');
            }, function (error) {
                finish();
                if (silent) {
                    var btnText = hasReportInputs ? 'Deteksi Lokasi Saya' : 'Gunakan Lokasi Saya';
                    setLocateStatus('Lokasi otomatis belum aktif. Klik "' + btnText + '" atau pilih titik pada peta.', 'warning');
                    setLocationState('warning', 'Lokasi otomatis belum aktif.');
                    return;
                }
                var fallback = hasReportInputs ? ' Klik peta atau isi alamat manual.' : ' Anda tetap bisa memilih lokasi manual.';
                var message = 'Gagal mengambil lokasi.' + fallback;
                var state = 'Gagal mendeteksi lokasi.';
                if (error && error.code === 1) { message = 'Izin lokasi ditolak.' + fallback; state = 'Izin GPS ditolak.'; }
                else if (error && error.code === 2) { message = 'Lokasi tidak tersedia pada perangkat ini.' + fallback; state = 'Lokasi tidak tersedia.'; }
                else if (error && error.code === 3) { message = 'Waktu pencarian lokasi habis.' + fallback; state = 'Waktu deteksi lokasi habis.'; }
                setLocateStatus(message, 'error');
                setLocationState('error', state);
            }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
        }

        window.soslinkResolvePoint = function (lat, lng, source) {
            if (!validCoordinates(lat, lng)) return;
            if (source === 'manual') {
                setRegionManualFlag(false);
                addressDirty = false;
            }
            setMeta(lat, lng, null);
            reverseGeocode(lat, lng, source || 'manual');
        };

        var existing = currentReportCoordinates();
        if (existing && hasReportInputs) {
            setMeta(existing.lat, existing.lng, null);
            reverseGeocode(existing.lat, existing.lng, 'silent');
            syncRegionDisplaysFromSelect();
        } else if (hasReportInputs) {
            syncRegionDisplaysFromSelect();
            setLocationState('warning', 'Lokasi belum terdeteksi. Gunakan GPS atau pilih titik peta.');
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () { locate({ button: button, silent: false }); });
        });

        if (autoTarget) {
            var hasExistingCoords = !!currentReportCoordinates();
            var hasAddress = !!(addressInput && addressInput.value && addressInput.value.trim() !== '');
            if (!(hasReportInputs && hasExistingCoords && hasAddress)) {
                window.setTimeout(function () { locate({ silent: true }); }, 700);
            }
        }
    }

    /* ========================================================
       6. Form Laporan Bertahap, Segmented Severity & Konfirmasi
       ======================================================== */
    function initReportForm() {
        var form = document.querySelector('[data-report-form]');
        if (!form) return;

        var titleEl = document.getElementById('title');
        var catEl = document.getElementById('category_id');
        var sevSelect = document.getElementById('severity');
        var descEl = document.getElementById('description');
        var addrEl = document.getElementById('address_text');
        var regEl = document.getElementById('region_id');
        var regManualEl = document.getElementById('region_manual');
        var provEl = document.getElementById('region_province');
        var cityEl = document.getElementById('region_city');
        var distEl = document.getElementById('region_district');
        var villEl = document.getElementById('region_village');
        var latEl = document.getElementById('report_latitude');
        var lngEl = document.getElementById('report_longitude');
        var nameEl = document.getElementById('reporter_name');
        var phoneEl = document.getElementById('reporter_phone');
        var descCounter = document.querySelector('[data-desc-counter]');

        // Segmented severity sync
        var sevButtons = form.querySelectorAll('[data-severity-choice]');
        function syncSeverityUI() {
            if (!sevSelect) return;
            var current = sevSelect.value || 'medium';
            sevButtons.forEach(function (btn) {
                var active = btn.getAttribute('data-severity-choice') === current;
                btn.classList.toggle('is-selected', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }
        sevButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!sevSelect) return;
                sevSelect.value = btn.getAttribute('data-severity-choice') || 'medium';
                sevSelect.dispatchEvent(new Event('change', { bubbles: true }));
                syncSeverityUI();
            });
        });
        if (sevSelect) sevSelect.addEventListener('change', syncSeverityUI);
        syncSeverityUI();

        // Description counter
        function updateCounter() {
            if (!descEl || !descCounter) return;
            var len = descEl.value.trim().length;
            descCounter.textContent = len + ' karakter (minimal 10)';
            descCounter.classList.toggle('is-valid', len >= 10);
        }
        if (descEl) descEl.addEventListener('input', updateCounter);
        updateCounter();

        // 3-step progress tracker
        var stepButtons = document.querySelectorAll('[data-report-step]');
        function updateSteps() {
            var step1Done = !!(titleEl && titleEl.value.trim().length >= 5)
                && !!(catEl && catEl.value !== '')
                && !!(descEl && descEl.value.trim().length >= 10);
            var step2Done = !!(latEl && lngEl && latEl.value.trim() !== '' && lngEl.value.trim() !== '')
                || !!(regEl && regEl.value !== '')
                || !!(cityEl && cityEl.value.trim() !== '')
                || !!(provEl && provEl.value.trim() !== '')
                || !!(addrEl && addrEl.value.trim() !== '');
            var step3Done = !!(nameEl && nameEl.value.trim() !== '')
                || !!(phoneEl && phoneEl.value.trim() !== '');

            var map = { incident: step1Done, location: step2Done, reporter: step3Done };
            var activeKey = !step1Done ? 'incident' : (!step2Done ? 'location' : 'reporter');

            stepButtons.forEach(function (btn) {
                var key = btn.getAttribute('data-report-step');
                btn.classList.toggle('is-done', !!map[key]);
                btn.classList.toggle('is-active', key === activeKey);
            });
        }

        [titleEl, catEl, sevSelect, descEl, addrEl, regEl, provEl, cityEl, distEl, villEl, latEl, lngEl, nameEl, phoneEl].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', updateSteps);
            el.addEventListener('change', updateSteps);
        });
        stepButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.getAttribute('data-step-target') || '');
                if (target) target.scrollIntoView({ behavior: motionAllowed() ? 'smooth' : 'auto', block: 'start' });
            });
        });
        updateSteps();

        // Pre-submit confirmation modal
        var modalEl = document.getElementById('reportConfirmModal');
        var confirmBtn = document.getElementById('reportConfirmSubmit');
        if (modalEl && confirmBtn && window.bootstrap && window.bootstrap.Modal) {
            if (modalEl.parentNode !== document.body) {
                document.body.appendChild(modalEl);
            }
            var modalInstance = window.bootstrap.Modal.getOrCreateInstance(modalEl);

            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === '1') return;
                event.preventDefault();
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                var setField = function (key, val) {
                    var el = modalEl.querySelector('[data-confirm-field="' + key + '"]');
                    if (el) el.textContent = val && String(val).trim() ? String(val).trim() : '-';
                };
                var selectedCat = catEl && catEl.selectedIndex >= 0 ? catEl.options[catEl.selectedIndex].text.replace(/^—\s*/g, '') : '-';
                var selectedSev = sevSelect && sevSelect.selectedIndex >= 0 ? sevSelect.options[sevSelect.selectedIndex].text : '-';
                var detectedRegionText = [
                    villEl ? villEl.value.trim() : '',
                    distEl ? distEl.value.trim() : '',
                    cityEl ? cityEl.value.trim() : '',
                    provEl ? provEl.value.trim() : ''
                ].filter(Boolean).join(', ');
                var isManualChoice = !!(regManualEl && regManualEl.value === '1');
                var selectedReg = '';
                if (isManualChoice && regEl && regEl.value && regEl.selectedIndex >= 0) {
                    selectedReg = regEl.options[regEl.selectedIndex].text.replace(/^—\s*/g, '');
                } else if (detectedRegionText) {
                    selectedReg = detectedRegionText;
                } else if (regEl && regEl.value && regEl.selectedIndex >= 0) {
                    selectedReg = regEl.options[regEl.selectedIndex].text.replace(/^—\s*/g, '');
                } else {
                    selectedReg = 'Sesuai titik lokasi peta / GPS';
                }
                var coordsVal = (latEl && lngEl && latEl.value && lngEl.value)
                    ? (Number(latEl.value).toFixed(5) + ', ' + Number(lngEl.value).toFixed(5))
                    : 'Belum ditentukan';

                setField('title', titleEl ? titleEl.value : '-');
                setField('severity', selectedSev);
                setField('category', selectedCat);
                setField('region', selectedReg);
                setField('address', addrEl && addrEl.value.trim() ? addrEl.value : '-');
                setField('coords', coordsVal);

                modalInstance.show();
            });

            confirmBtn.addEventListener('click', function () {
                form.dataset.confirmed = '1';
                modalInstance.hide();
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        }
    }

    /* ========================================================
       7. Charts (Theme-Aware Chart.js)
       ======================================================== */
    function readThemeChartColors() {
        var styles = getComputedStyle(document.documentElement);
        return {
            tick: (styles.getPropertyValue('--chart-tick') || '#5B6B7E').trim(),
            grid: (styles.getPropertyValue('--chart-grid') || 'rgba(16,28,44,0.08)').trim(),
            primary: (styles.getPropertyValue('--c-primary') || '#2878D4').trim()
        };
    }

    function applyChartTheme(chart) {
        var c = readThemeChartColors();
        if (chart.config && chart.config.type === 'bar' && chart.data && Array.isArray(chart.data.datasets)) {
            chart.data.datasets.forEach(function (ds) {
                if (typeof ds.backgroundColor === 'string') {
                    ds.backgroundColor = c.primary;
                }
            });
        }
        if (chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
            chart.options.plugins.legend.labels.color = c.tick;
        }
        if (chart.options.scales) {
            Object.keys(chart.options.scales).forEach(function (axis) {
                var scale = chart.options.scales[axis];
                if (!scale) return;
                scale.ticks = Object.assign({}, scale.ticks, { color: c.tick });
                scale.grid = Object.assign({}, scale.grid, { color: c.grid });
            });
        }
        chart.update();
    }

    function initCharts() {
        if (!window.Chart) return;
        Chart.defaults.font.family = "'Geist', system-ui, sans-serif";
        var c = readThemeChartColors();

        document.querySelectorAll('[data-chart-data]').forEach(function (canvas) {
            try {
                var config = JSON.parse(canvas.getAttribute('data-chart-data'));
                config.options = config.options || {};
                config.options.plugins = config.options.plugins || {};
                config.options.plugins.legend = config.options.plugins.legend || {};
                config.options.plugins.legend.labels = Object.assign({}, config.options.plugins.legend.labels, { color: c.tick });

                if (config.options.scales) {
                    Object.keys(config.options.scales).forEach(function (axis) {
                        var scale = config.options.scales[axis];
                        if (!scale) return;
                        scale.ticks = Object.assign({}, scale.ticks, { color: c.tick });
                        scale.grid = Object.assign({}, scale.grid, { color: c.grid });
                    });
                }

                if (config.type === 'bar' && config.data && Array.isArray(config.data.datasets)) {
                    config.data.datasets.forEach(function (ds) {
                        if (typeof ds.backgroundColor === 'string') {
                            ds.backgroundColor = c.primary;
                        }
                    });
                }

                var instance = new Chart(canvas, config);
                chartInstances.push(instance);
                var wrap = canvas.closest('.chart-wrap');
                if (wrap) wrap.classList.remove('is-loading');
            } catch (error) {
                console.warn('Gagal memuat grafik:', error);
            }
        });

        window.addEventListener('soslink:themechange', function () {
            requestAnimationFrame(function () {
                chartInstances.forEach(applyChartTheme);
            });
        });
    }

    /* ========================================================
       8. Confirm Modal, Submit Loading, Preferences, Route, Search, Copy
       ======================================================== */
    function initConfirm() {
        var modalEl = document.getElementById('sosConfirmModal');
        var msgEl = document.getElementById('sosConfirmMessage');
        var okBtn = document.getElementById('sosConfirmOk');
        var pendingForm = null;
        var modalInstance = (modalEl && window.bootstrap && window.bootstrap.Modal)
            ? window.bootstrap.Modal.getOrCreateInstance(modalEl)
            : null;

        if (okBtn && modalInstance) {
            okBtn.addEventListener('click', function () {
                if (!pendingForm) return;
                var target = pendingForm;
                pendingForm = null;
                target.dataset.confirmAccepted = '1';
                modalInstance.hide();
                if (typeof target.requestSubmit === 'function') {
                    target.requestSubmit();
                } else {
                    target.submit();
                }
            });
            modalEl.addEventListener('hidden.bs.modal', function () {
                pendingForm = null;
            });
        }

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmAccepted === '1') {
                    delete form.dataset.confirmAccepted;
                    return;
                }
                var text = form.getAttribute('data-confirm') || 'Yakin melanjutkan tindakan ini?';
                if (modalInstance && msgEl) {
                    event.preventDefault();
                    pendingForm = form;
                    msgEl.textContent = text;
                    modalInstance.show();
                } else if (!window.confirm(text)) {
                    event.preventDefault();
                }
            });
        });
    }

    function initSubmitState() {
        document.querySelectorAll('form').forEach(function (form) {
            if (form.id === 'route-form') return;
            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) return;
                var button = form.querySelector('[type="submit"]');
                if (!button || button.disabled) return;
                window.setTimeout(function () {
                    if (event.defaultPrevented) return;
                    button.disabled = true;
                    button.classList.add('is-loading');
                    var span = button.querySelector('span');
                    if (span) span.textContent = 'Memproses...';
                    else button.textContent = 'Memproses...';
                    button.setAttribute('aria-busy', 'true');
                }, 0);
            });
        });
    }

    function initPreferences() {
        var root = document.documentElement;
        var themeCycleBtns = document.querySelectorAll('[data-theme-toggle]');
        var themeSetBtns = document.querySelectorAll('[data-theme-set]');
        var themeIconEl = document.querySelector('[data-theme-icon]');
        var themeDotEl = document.querySelector('[data-theme-dot]');
        var themeLabelEl = document.querySelector('[data-theme-label]');
        var transitionTimer = null;

        var LEGACY_MAP = {
            light: 'daylight',
            amber: 'daylight',
            dark: 'obsidian',
            contrast: 'obsidian',
            ocean: 'navy',
            emerald: 'forest'
        };
        var THEME_ORDER = ['daylight', 'obsidian', 'navy', 'forest'];
        var THEME_META = {
            daylight: { bs: 'light', label: 'Daylight',      icon: 'bi-sun-fill',        dot: '#1D4ED8' },
            obsidian: { bs: 'dark',  label: 'Obsidian',      icon: 'bi-moon-stars-fill', dot: '#F43F5E' },
            navy:     { bs: 'dark',  label: 'Midnight Navy', icon: 'bi-water',           dot: '#38BDF8' },
            forest:   { bs: 'dark',  label: 'Deep Forest',   icon: 'bi-tree-fill',       dot: '#10B981' }
        };

        function commitTheme(theme, animate, emitEvent) {
            theme = LEGACY_MAP[theme] || theme;
            if (!THEME_META[theme]) theme = 'daylight';
            var meta = THEME_META[theme];

            root.setAttribute('data-theme', theme);
            root.setAttribute('data-bs-theme', meta.bs);
            try { localStorage.setItem('soslink.theme', theme); } catch (e) {}

            if (themeIconEl) {
                themeIconEl.className = 'bi ' + meta.icon;
                if (animate && motionAllowed()) {
                    themeIconEl.classList.remove('is-theme-switching');
                    void themeIconEl.offsetWidth;
                    themeIconEl.classList.add('is-theme-switching');
                    window.setTimeout(function () {
                        themeIconEl.classList.remove('is-theme-switching');
                    }, 380);
                }
            }
            if (themeDotEl) themeDotEl.style.background = meta.dot;
            if (themeLabelEl) themeLabelEl.textContent = meta.label;

            themeSetBtns.forEach(function (btn) {
                var active = btn.getAttribute('data-theme-set') === theme;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-checked', active ? 'true' : 'false');
            });

            if (emitEvent !== false) {
                window.dispatchEvent(new CustomEvent('soslink:themechange', {
                    detail: { theme: theme, bsTheme: meta.bs, label: meta.label }
                }));
            }
        }

        function applyTheme(theme, animate, originEvent) {
            theme = LEGACY_MAP[theme] || theme;
            if (!THEME_META[theme]) theme = 'daylight';
            var meta = THEME_META[theme];
            var current = root.getAttribute('data-theme');

            if (animate && current !== theme && motionAllowed() && document.body) {
                var picker = document.querySelector('.btn-theme-picker');
                var pr = picker ? picker.getBoundingClientRect() : null;
                var cx = (originEvent && typeof originEvent.clientX === 'number' && originEvent.clientX > 0)
                    ? originEvent.clientX
                    : (pr ? pr.left + pr.width / 2 : window.innerWidth - 120);
                var cy = (originEvent && typeof originEvent.clientY === 'number' && originEvent.clientY > 0)
                    ? originEvent.clientY
                    : (pr ? pr.top + pr.height / 2 : 34);
                var maxR = Math.hypot(Math.max(cx, window.innerWidth - cx), Math.max(cy, window.innerHeight - cy));
                var wave = document.createElement('div');
                wave.className = 'sos-theme-wave';
                wave.setAttribute('aria-hidden', 'true');
                wave.style.setProperty('--wave-color', meta.dot);
                wave.style.width = (maxR * 2) + 'px';
                wave.style.height = (maxR * 2) + 'px';
                wave.style.left = (cx - maxR) + 'px';
                wave.style.top = (cy - maxR) + 'px';
                document.body.appendChild(wave);
                window.setTimeout(function () {
                    if (wave.parentNode) wave.parentNode.removeChild(wave);
                }, 620);
            }

            if (animate) {
                root.classList.add('theme-transition');
                window.clearTimeout(transitionTimer);
                transitionTimer = window.setTimeout(function () {
                    root.classList.remove('theme-transition');
                }, 400);
            }
            commitTheme(theme, animate, true);
        }

        function syncSystemMotion() {
            var mode = reducedMedia.matches ? 'reduced' : 'dynamic';
            root.setAttribute('data-motion', mode);
            root.classList.toggle('sos-motion', mode !== 'reduced');
            root.classList.toggle('sos-motion-dynamic', mode === 'dynamic');
            if (mode === 'reduced') showAllReveals();
            window.dispatchEvent(new CustomEvent('soslink:motionchange', { detail: { mode: mode } }));
        }

        var savedTheme = 'daylight';
        try {
            savedTheme = localStorage.getItem('soslink.theme') || 'daylight';
            localStorage.removeItem('soslink.motion');
        } catch (e) {}
        applyTheme(savedTheme, false);
        syncSystemMotion();

        if (reducedMedia.addEventListener) {
            reducedMedia.addEventListener('change', syncSystemMotion);
        }

        themeSetBtns.forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                var targetTheme = btn.getAttribute('data-theme-set') || 'daylight';
                applyTheme(targetTheme, true, event);
            });
        });

        themeCycleBtns.forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                event.stopPropagation();
                var current = root.getAttribute('data-theme') || 'daylight';
                var idx = THEME_ORDER.indexOf(current);
                var next = THEME_ORDER[(idx + 1) % THEME_ORDER.length];
                applyTheme(next, true, event);
            });
        });

        window.soslinkSetTheme = function (theme) { applyTheme(theme, true); };
    }

    function initRouteForm() {
        var form = document.getElementById('route-form');
        if (!form || !window.soslinkMap) return;
        var clearBtn = form.querySelector('[data-route-clear]');

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (routeLayerGroup && window.soslinkMap) {
                    window.soslinkMap.removeLayer(routeLayerGroup);
                    routeLayerGroup = null;
                }
                var res = document.getElementById('route-result');
                if (res) res.innerHTML = '';
                clearBtn.hidden = true;
            });
        }

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            var submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn) { submitBtn.disabled = true; submitBtn.classList.add('is-loading'); }

            try {
                var fd = new FormData(form);
                if (fd.get('start') === 'gps' && window.soslinkUserCoords) {
                    fd.set('start_lat', String(window.soslinkUserCoords.lat));
                    fd.set('start_lng', String(window.soslinkUserCoords.lng));
                }
                var response = await fetch('index.php?route=map/route', {
                    method: 'POST',
                    body: fd
                });
                var data = await response.json();
                var result = document.getElementById('route-result');
                if (!data.ok) {
                    if (result) result.innerHTML = '<div class="alert alert-warning mb-0 small">' + escapeHtml(data.message || 'Rute tidak ditemukan antara lokasi yang dipilih.') + '</div>';
                    return;
                }

                var points = data.route || [];
                var coords = points.map(function (p) { return [Number(p.lat), Number(p.lng)]; });
                var poly = drawRoutePolyline(window.soslinkMap, coords, points);
                if (poly) window.soslinkMap.fitBounds(poly.getBounds().pad(0.28));
                if (clearBtn) clearBtn.hidden = false;

                if (result) {
                    var metaParts = [];
                    if (data.distance !== null && data.distance !== undefined) metaParts.push('<strong>' + escapeHtml(data.distance) + ' km</strong>');
                    if (data.estimated_minutes) metaParts.push('~' + escapeHtml(data.estimated_minutes) + ' menit');
                    metaParts.push(escapeHtml(data.hops) + ' segmen');
                    var steps = points.map(function (p, i) {
                        return '<li><button type="button" class="btn btn-link btn-sm p-0 text-start text-decoration-none route-step-btn" data-step-lat="' + escapeHtml(p.lat) + '" data-step-lng="' + escapeHtml(p.lng) + '">'
                            + '<span class="fw-700 me-1">' + (i + 1) + '.</span>' + escapeHtml(p.name) + '</button></li>';
                    }).join('');
                    result.innerHTML =
                        '<div class="route-summary-card">'
                        + '<div class="small fw-700 mb-1"><i class="bi bi-sign-turn-right me-1"></i>Rute Ditemukan</div>'
                        + '<div class="small text-muted">' + metaParts.join(' · ') + '</div>'
                        + (steps ? '<ol class="route-steps">' + steps + '</ol>' : '')
                        + '</div>';
                    result.querySelectorAll('[data-step-lat]').forEach(function (stepBtn) {
                        stepBtn.addEventListener('click', function () {
                            var slat = Number(stepBtn.getAttribute('data-step-lat'));
                            var slng = Number(stepBtn.getAttribute('data-step-lng'));
                            if (window.soslinkMap && isFinite(slat) && isFinite(slng)) {
                                window.soslinkMap.flyTo([slat, slng], 16, { duration: motionAllowed() ? 0.45 : 0 });
                            }
                        });
                    });
                }
            } catch (err) {
                var resEl = document.getElementById('route-result');
                if (resEl) resEl.innerHTML = '<div class="alert alert-warning mb-0 small">Gagal menghitung rute. Periksa koneksi Anda.</div>';
            } finally {
                if (submitBtn) { submitBtn.disabled = false; submitBtn.classList.remove('is-loading'); }
            }
        });
    }

    function initSosDialFeedback() {
        document.querySelectorAll('[data-sos-dial]').forEach(function (link) {
            link.addEventListener('click', function () {
                var label = link.querySelector('[data-dial-label]');
                if (!label || link.classList.contains('is-dialing')) return;
                var original = label.textContent;
                link.classList.add('is-dialing');
                label.textContent = 'Menghubungkan…';
                window.setTimeout(function () {
                    link.classList.remove('is-dialing');
                    label.textContent = original;
                }, 2000);
            });
        });
    }

    function initTooltips() {
        if (!window.bootstrap || !window.bootstrap.Tooltip) return;
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            window.bootstrap.Tooltip.getOrCreateInstance(el, { trigger: 'hover' });
        });
    }

    function initTableSearch() {
        document.querySelectorAll('[data-table-search]').forEach(function (input) {
            var selector = input.getAttribute('data-table-search');
            var table = selector ? document.querySelector(selector) : null;
            if (!table) return;
            var tbody = table.querySelector('tbody');
            if (!tbody) return;
            var colCount = (table.querySelectorAll('thead th').length) || 1;

            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase();
                var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr:not(.table-no-match)'));
                var visible = 0;
                rows.forEach(function (row) {
                    var match = !q || row.textContent.toLowerCase().indexOf(q) !== -1;
                    row.hidden = !match;
                    if (match) visible++;
                });
                var emptyRow = tbody.querySelector('.table-no-match');
                if (visible === 0 && rows.length > 0) {
                    if (!emptyRow) {
                        emptyRow = document.createElement('tr');
                        emptyRow.className = 'table-no-match';
                        emptyRow.innerHTML = '<td colspan="' + colCount + '">Tidak ada hasil yang cocok.</td>';
                        tbody.appendChild(emptyRow);
                    }
                    emptyRow.hidden = false;
                } else if (emptyRow) {
                    emptyRow.hidden = true;
                }
            });
        });
    }

    function initCopyCode() {
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var text = btn.getAttribute('data-copy') || '';
                if (!text) return;
                var done = function () {
                    var icon = btn.querySelector('i');
                    var origClass = icon ? icon.className : '';
                    btn.classList.add('is-copied');
                    if (icon) icon.className = 'bi bi-check2';
                    window.setTimeout(function () {
                        btn.classList.remove('is-copied');
                        if (icon && origClass) icon.className = origClass;
                    }, 1800);
                    if (window.soslinkToast) window.soslinkToast('Kode lacak "' + text + '" berhasil disalin.', 'success');
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done).catch(function () {
                        done();
                    });
                } else {
                    var tmp = document.createElement('textarea');
                    tmp.value = text;
                    tmp.style.position = 'fixed';
                    tmp.style.opacity = '0';
                    document.body.appendChild(tmp);
                    tmp.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(tmp);
                    done();
                }
            });
        });
    }

    /* ========================================================
       9. Toast Notifications
       ======================================================== */
    var TOAST_ICONS = {
        success: 'bi-check-circle-fill',
        error: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-circle-fill',
        info: 'bi-info-circle-fill'
    };

    function dismissToast(toast) {
        if (!toast || toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        window.setTimeout(function () {
            if (toast.parentNode) toast.parentNode.removeChild(toast);
        }, 220);
    }

    function bindToast(toast) {
        var delay = parseInt(toast.getAttribute('data-toast-delay') || '5000', 10);
        var closeBtn = toast.querySelector('[data-toast-close]');
        var timer = null;

        function start() {
            if (delay > 0) timer = window.setTimeout(function () { dismissToast(toast); }, delay);
        }
        function stop() {
            if (timer) { window.clearTimeout(timer); timer = null; }
        }

        if (closeBtn) closeBtn.addEventListener('click', function () { stop(); dismissToast(toast); });
        toast.addEventListener('mouseenter', stop);
        toast.addEventListener('mouseleave', start);
        start();
    }

    function showToast(message, type, delay) {
        var tone = TOAST_ICONS[type] ? type : 'info';
        var stack = document.querySelector('[data-toast-stack]');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'sos-toast-stack';
            stack.setAttribute('data-toast-stack', '');
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }
        var toast = document.createElement('div');
        toast.className = 'sos-toast sos-toast--' + tone;
        toast.setAttribute('role', 'status');
        toast.setAttribute('data-toast', '');
        toast.setAttribute('data-toast-delay', String(delay || 5000));
        toast.innerHTML =
            '<i class="bi ' + TOAST_ICONS[tone] + ' sos-toast-icon" aria-hidden="true"></i>'
            + '<span class="sos-toast-message">' + escapeHtml(message) + '</span>'
            + '<button class="sos-toast-close" type="button" data-toast-close aria-label="Tutup notifikasi">'
            + '<i class="bi bi-x-lg" aria-hidden="true"></i></button>'
            + '<span class="sos-toast-progress" aria-hidden="true"></span>';
        stack.appendChild(toast);
        bindToast(toast);
        return toast;
    }

    function initToasts() {
        document.querySelectorAll('[data-toast]').forEach(bindToast);
    }
    window.soslinkToast = showToast;

    /* ========================================================
       10. Sidebar Aplikasi (Desktop Collapse / Mobile Drawer)
       ======================================================== */
    function initSidebar() {
        var shell = document.querySelector('[data-app-shell]');
        if (!shell) return;

        var toggle = document.querySelector('[data-sidebar-toggle]');
        var close = document.querySelector('[data-sidebar-close]');
        var overlay = document.querySelector('[data-sidebar-overlay]');
        var aside = shell.querySelector('.app-sidebar');
        var mobile = window.matchMedia('(max-width: 991.98px)');
        var overlayTimer = null;

        shell.classList.remove('is-collapsed');
        try { window.localStorage.removeItem('soslink.sidebar.collapsed'); } catch (error) {}

        function syncToggle() {
            var expanded = mobile.matches
                ? shell.classList.contains('is-open')
                : !shell.classList.contains('is-hidden');
            if (toggle) toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            if (aside) aside.setAttribute('aria-hidden', expanded ? 'false' : 'true');
        }

        function setOverlay(open) {
            if (!overlay) return;
            window.clearTimeout(overlayTimer);
            if (open) {
                overlay.hidden = false;
                requestAnimationFrame(function () { overlay.classList.add('is-visible'); });
            } else {
                overlay.classList.remove('is-visible');
                overlayTimer = window.setTimeout(function () {
                    if (!overlay.classList.contains('is-visible')) overlay.hidden = true;
                }, 220);
            }
        }

        function closeDrawer() {
            shell.classList.remove('is-open');
            document.body.classList.remove('sidebar-open');
            setOverlay(false);
            syncToggle();
        }

        if (toggle) {
            toggle.addEventListener('click', function () {
                if (mobile.matches) {
                    var open = !shell.classList.contains('is-open');
                    shell.classList.remove('is-hidden');
                    shell.classList.toggle('is-open', open);
                    document.body.classList.toggle('sidebar-open', open);
                    setOverlay(open);
                } else {
                    closeDrawer();
                    shell.classList.toggle('is-hidden');
                }
                syncToggle();
            });
        }

        if (close) close.addEventListener('click', closeDrawer);
        if (overlay) overlay.addEventListener('click', closeDrawer);

        document.querySelectorAll('.sidebar-nav a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (mobile.matches) closeDrawer();
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && shell.classList.contains('is-open')) closeDrawer();
        });

        window.addEventListener('resize', function () {
            if (!mobile.matches) {
                closeDrawer();
                shell.classList.remove('is-hidden');
            } else {
                shell.classList.remove('is-hidden');
            }
            syncToggle();
        });

        syncToggle();
    }

    /* ========================================================
       Boot
       ======================================================== */
    function boot() {
        try { initPreferences(); } catch (e) { console.warn('SOSLINK prefs:', e); }
        try { ensureMotionClass(); } catch (e) {}
        try { initNavbarScroll(); } catch (e) { console.warn('SOSLINK navscroll:', e); }
        try { initHeroIntro(); } catch (e) { console.warn('SOSLINK hero:', e); }
        try { initInteractivePolish(); } catch (e) { console.warn('SOSLINK interactive:', e); }
        try { initHeroLiveLoop(); } catch (e) { console.warn('SOSLINK heroloop:', e); }
        try { initFlowDiagram(); } catch (e) { console.warn('SOSLINK diagram:', e); }
        try { initWordHighlight(); } catch (e) { console.warn('SOSLINK highlight:', e); }
        try { initReveal(); } catch (e) { console.warn('SOSLINK reveal:', e); showAllReveals(); }
        try { initCountUp(); } catch (e) { console.warn('SOSLINK countup:', e); }
        try { initBarAnimations(); } catch (e) { console.warn('SOSLINK bars:', e); }
        try { initToasts(); } catch (e) { console.warn('SOSLINK toast:', e); }
        try { initTooltips(); } catch (e) { console.warn('SOSLINK tooltips:', e); }
        try { initSidebar(); } catch (e) { console.warn('SOSLINK sidebar:', e); }
        try { initMap(); } catch (e) { console.warn('SOSLINK map:', e); }
        try { initGeolocation(); } catch (e) { console.warn('SOSLINK geolocation:', e); }
        try { initCharts(); } catch (e) { console.warn('SOSLINK chart:', e); }
        try { initSosDialFeedback(); } catch (e) { console.warn('SOSLINK dial:', e); }
        try { initTableSearch(); } catch (e) { console.warn('SOSLINK search:', e); }
        try { initCopyCode(); } catch (e) { console.warn('SOSLINK copy:', e); }
        try { initReportForm(); } catch (e) { console.warn('SOSLINK reportForm:', e); }
        try { initConfirm(); } catch (e) { console.warn('SOSLINK confirm:', e); }
        try { initSubmitState(); } catch (e) { console.warn('SOSLINK submit:', e); }
        try { initRouteForm(); } catch (e) { console.warn('SOSLINK route:', e); }
    }

    initPageTransition();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
