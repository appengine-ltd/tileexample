# DESIGN — tileexample (live Tile38 client showcase)

Experience-mode showcase with a persuasion goal: prove the tile38-php-client
live, then convert the visitor to `composer require`. Written from the built
world, not from intention. The direction contract comment lives in
`backend/resources/views/app.blade.php` (seed key `b69b5b94`).

## Direction contract

- **Mode:** Experience (the live artifact leads) with a Persuade close (install
  CTA). The map IS the proof; every visual is a real client call against a real
  Tile38 1.38 instance.
- **Direction:** control-tower / radar console over a live fleet. Assigned as
  grounded surface candidate 3 by the concept roll (seed key `b69b5b94`).

## Color

Restrained-to-committed teal survey system on a near-black console ground, with
an amber survey accent reserved for search/attention.

| Role | Value | Use |
|---|---|---|
| Ground | `#0a1211` | page / map ground |
| Panel / card | `#0d1615` | rail, cards, strips |
| Body text | `#d6e0dc` | foreground |
| Muted text | `#8a9994` | secondary labels |
| Teal accent | `#2dd4bf` | primary, live state, key strokes |
| Bright teal | `#99f6e4` | emphasis on dark |
| Amber survey | `#fbbf24` | query results, survey dots, search ring |
| Danger | `#f87171` | no-fly fence, alerts |

Dark-first: the scene is a control room, so light mode is not shipped. Tokens
are defined once in `resources/css/app.css` and mapped into Tailwind v4 theme
variables (`--color-primary`, `--color-border`, …).

## Typography

| Role | Face | Notes |
|---|---|---|
| Display / headings | Familjen Grotesk | `--font-display`, tight tracking |
| Body / UI | IBM Plex Sans | `--font-sans` |
| Code / readouts | JetBrains Mono | `--font-mono`, all console HUD text |

All faces self-hosted via the Vite `bunny()` fonts plugin (no runtime network),
matching the client docs' type system.

## Composition

The page is a scroll-stacked instrument:

1. **First viewport — the control tower** (100vh on desktop): brand bar
   (logo tile, wordmark, GitHub/Packagist/Docs, `composer require` copy pill);
   left is the map scope, right is a 380px instrument rail.
2. **The map scope**: MapLibre GL dark raster (CARTO `dark_all`, dimmed +
   desaturated toward teal), three geofence polygons (teal depot, amber
   delivery zone, rose no-fly) as survey linework with a pulse flash on events,
   device markers coloured by type (truck/van teal, drone amber, courier sky)
   with glow + matched-device amber rings from search results.
3. **Radar overlay** (the signature): concentric 1/2/3 km rings, tick lines,
   ring labels, a crosshair, a rotating conic sweep, and a compass — all
   re-projected to the map centre so rings stay true to metre scale.
4. **Instrument rail**: Instrument (health, Tile38 version, object count,
   client version, memory, uptime, last event), live Geofence Events feed
   (enter/exit/cross chips coloured by action, fence colour swatch, time), and
   the Query console (NEARBY / WITHIN / INTERSECTS / SCAN buttons + ordered
   results with distances).
5. **The code behind it** — a full-width terminal strip showing the exact
   client call that produced the current activity, syntax-highlighted (custom
   dependency-free PHP tokenizer), with a caption.
6. **Under the hood** — a 4-step pipeline (simulator writes → Tile38 evaluates
   → webhook fires → Reverb broadcasts) plus the version badges.
7. **Multi-scenario playground** — tabs for store locator (NEARBY), delivery
   radius (WITHIN), no-fly (INTERSECTS), fleet inventory (SCAN), geofence
   alerts, Lua scripting, replication; runnable tabs fire real queries on the
   map; each shows its PHP snippet.
8. **Get started** — install command, quick start snippet, tested-versions
   matrix (1.13.0 → 1.38.0), source/Packagist/docs links.
9. **Footer** — synthetic-data disclaimer, links, stack line.

## Motion

- The radar sweep rotates continuously (`radar-rotate`, 7s) — the instrument's
  pulse.
- Device markers interpolate toward their latest server position every frame
  (rAF), so the fleet moves smoothly between 1.2s polls.
- A geofence crossing flashes the fence's stroke/fill (pulse property → width
  + opacity interpolation over ~900ms).
- Live dot / blink utilities for status and the event feed header.

Motion is bounded (only the sweep runs constantly) and content stays visible by
default.

## Data & truth rules

- Demo fleet, fences and telemetry are synthetic and labelled
  (`SYNTHETIC DEMO TELEMETRY · NOT REAL TRACKING` on the map, and in the
  footer). No fabricated customers, benchmarks or claims.
- The map, searches and fence events are real Tile38 operations; the webhook
  → Reverb → browser path is the real pipeline.
- Coordinates: GeoJSON `[lng, lat]` everywhere on the client; Tile38
  `POINT lat lng` server-side.

## Responsive

- Desktop (`lg`): split console, 380px rail, fixed-height first viewport.
- Mobile: the console stacks — map scope at `60vh`, then status/events/query
  below; event feed capped at `52vh`; brand links hidden; install pill shortens
  to "composer require". Grid children carry `min-w-0` so long code lines
  scroll inside their panels instead of overflowing the page.

## Accessibility

- Contrast-verified brand tokens (the client docs' verified teal/amber system).
- The event feed and status panel render as text, so the demo is legible
  without the map; the map is progressive enhancement.
- Keyboard-operable buttons; focus rings via the Tailwind `ring` token.

## Implementation notes

- Stack: Laravel 13 + Inertia 3 + Vue 3 + TypeScript + Tailwind CSS 4 +
  MapLibre GL 5 + Laravel Reverb + Pest + Vitest, all in Docker.
- The tile38-php-client and php-geojson packages are installed from Packagist
  as normal Composer dependencies (no local path repos).
- `@method` annotations on the client's `Tile38` class (shipped in v1.1.0) let
  PHPStan (and IDEs) understand its fluent magic `__call` API.

## Verified

- Full CI gate green: Pint + PHPStan + 24 backend tests (unit, feature,
  integration against real Tile38), ESLint + vue-tsc + 16 Vitest tests.
- End-to-end verified in headless Chrome: page renders, MapLibre canvas fills,
  radar rings + sweep present, events stream from real fence crossings, query
  console fires real searches, code rail tracks activity, no console errors,
  no horizontal overflow at 1600px or 390px.
