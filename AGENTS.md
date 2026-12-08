# SOSLINK — Engineering & Anti-Slop Frontend Guidelines

Project rules combining **design-taste-frontend (`taste-skill`)** anti-slop craft with **Ponytail** lean engineering discipline for this native PHP 8.4 + MariaDB platform.

## 1. Anti-Slop Frontend Rules (`design-taste-frontend`)

- **First Screen = Hero Alone**: At `1440x900`, the hero fills the first viewport cleanly with its primary CTA above the fold and no second section heading peeking at the bottom.
- **At Most Two Hero Actions**: One primary action (`Masuk & Lapor`) and one secondary action (`Lihat Nomor Darurat`). Do not clutter `.hero-actions` with extra links.
- **Real Product UI Over Fake Illustrations**: Show real interactive HTML product surfaces (live clickable `tel:` emergency rows, real tracking stages, real tables/maps) rather than decorative fake-radar SVGs, abstract blobs, or generic stock mockups.
- **One Flat Architectural System**: Use crisp `1px` hairline borders, flat surfaces, and consistent typography/spacing across every theme. Never add:
  - ambient floating orbs, grid-wallpaper overlays, or multi-radial glow blobs,
  - pointer-following card radial spotlights (`--mx`/`--my`),
  - 3D hover tilt (`rotateX`/`rotateY`),
  - rainbow or multi-stop gradient top accent bars on cards,
  - decorative scroll-reading progress bars,
  - auto-cycling kicker tickers, blinking dots, or double-ring pulsing buttons.
- **Purposeful Software Motion (`taste-skill 2.5.1`)**:
  - Masked line-by-line hero entrance on load (runs once, ~1.1s, settles cleanly).
  - One live product tracking loop inside `.hero-app-frame` with a 28px pause/play disc, restarting on hover.
  - One interactive response flow diagram (`[data-flow-diagram]`) with staggered comet pulses along rounded-elbow hairline paths and its own pause/play disc.
  - One scroll-scrubbed editorial statement (`[data-word-highlight]`) that lights up word-by-word as it crosses the viewport.
  - Quiet tactile hover/press micro-interactions: linked cards lift `2-3px`, buttons step on hover and press on `:active`, nav underlines draw via `scaleX`, copy button swaps in-place to a check.
  - Never hide cards/rows behind scroll fade-ins (`opacity: 0` on scroll) or scrub parallax on text. Honor `prefers-reduced-motion: reduce` and `[data-motion="minimal"|"reduced"]` completely.
- **Plain, Operational Copy**: No hype words, filler buzzwords, or banned technical/demo terms (`Struktur data`, `Stack`, `Queue`, `Linked List`, `Tree`, `Rekursi`, `Graph`, `Dijkstra`, `BFS`, `FIFO`, `LIFO`, `in_progress`, `database`, `algoritma`, `pembelajaran`, `DEMO`, `demo`, `demonstrasi`, `simulasi`, `(contoh)`) in visible operational UI.

## 2. Lean Engineering Discipline (`ponytail`)

- Make the smallest complete change that solves the root cause, including callers and tests.
- Reuse existing helpers, models, services, and CSS tokens before introducing new abstractions or dependencies.
- Never leave dead code, unused CSS/JS gimmicks, or backup files (`*.bak*`, `*.orig`) in the repository.
- Verify every non-trivial change end-to-end (`php -l`, unit/integration tests, encoding check, and real browser check).

## 3. SOSLINK Core Invariants

- **Stack**: Native PHP 8.4 + MariaDB/MySQL (`public/index.php` router, zero new external dependencies).
- **Six Data Structures**: Keep `Queue` (priority report queue), `Stack` (admin activity log & Undo), `LinkedList` (merged & personal emergency contacts), `Tree` + `Recursion` (hierarchical categories & regions), and `Graph` (Dijkstra & BFS route finding) cleanly wired and passing `tests/data_structures/*_test.php`.
- **Six Curated Theme Modes**: Preserve `light`, `amber`, `dark`, `ocean`, `emerald`, and `contrast` with WCAG-safe foreground tokens (`--c-on-primary`) and single-row `60px` mobile header at `390px`.
- **Operational Data Safety**: Never modify or delete real user operational reports or regions during testing.
