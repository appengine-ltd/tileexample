# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Greenfield, user-confirmed: Laravel 13 (latest) + Vue 3 + Inertia 2 + TypeScript + Tailwind CSS 4, MapLibre GL for the map, Laravel Reverb for real-time, Pest for tests, Docker Compose + Makefile for DX. The tile38-php-client and its php-geojson dependency are installed from Packagist like any normal Composer dependency (no local path repos). Tile38 pinned to `1.38.0` (latest; also the client's top tested version). SQLite for trivial Laravel state; Tile38 is the real data store.

## Users

PHP and Laravel developers evaluating `ronappleton/tile38-php-client` before adopting it for location-aware features (fleet tracking, delivery radius, geofence alerts, IoT, store locator). They browse at a desk, usually in a dark IDE, and decide within minutes whether the client makes Tile38's real-time geofencing and spatial search "easy". Secondary: anyone curious about what the client can do.

## Product Purpose

A showcase/portfolio website that sells the tile38-php-client by demonstrating it live. Success is a developer walking away believing: "this client makes Tile38's real-time geofencing + spatial search trivial — watch it run, then steal the code." The site is the proof, not a claim.

## Positioning

An interactive, live demonstration rather than a marketing page: every visual on the map is produced by real client calls against a real Tile38 server, and the exact PHP that produced each effect is shown alongside it. A neighboring page could not copy this without wiring the client to a real Tile38 instance.

## Operating Context

Runs locally via `make up` (Docker Compose): Tile38 1.38.0, Laravel app, Reverb WebSocket server, Vite dev server. A simulated fleet of devices moves in real time; Tile38 `SETHOOK` webhooks POST enter/exit/cross events back to Laravel, which broadcasts them over Reverb to the browser. Visitors interact with controls (pause, reseed, run a NEARBY/WITHIN search) and read the client code that drives each interaction.

## Capabilities and Constraints

- Real-time geofencing (SETCHAN + SETHOOK) with enter/exit/cross detection, delivered to the browser via Reverb.
- Spatial search (NEARBY, WITHIN, INTERSECTS, SCAN, SEARCH) run live from UI controls.
- GeoJSON support via the php-geojson dependency (polygons, circles, sectors, tiles).
- Secondary capabilities surfaced in a multi-scenario playground: store locator, delivery radius, geofence alerts, IoT roaming, webhooks; plus capability sections for Lua scripting (EVAL) and replication (FOLLOW).
- Multi-version compatibility is a documented client strength (tested against Tile38 1.13–1.38); the showcase pins 1.38.0.
- Demo fleet data is synthetic and simulated, and must be labeled as such anywhere a visitor could mistake it for real telemetry.
- The client and showcase support PHP 8.3 and later; the showcase container uses PHP 8.5 with ext-redis.

## Brand Commitments

- Product name/reference: `ronappleton/tile38-php-client` (Packagist), maintained by App Engine Ltd.
- Inherit the client's pinned brand world (docs DESIGN.md): teal-green-on-near-black (`#0d1615` ground, `#2dd4bf` teal accent, `#fbbf24` amber survey accent, warm map-paper light `#f5f7f2`); topographic-contour + grid/tile geometry as pure linework (never illustration); Familjen Grotesk (display), IBM Plex Sans (body/UI), JetBrains Mono (code); self-hosted faces, no runtime network.
- Contrast-verified tokens (>= 4.5:1 body, >= 3:1 large).

## Evidence on Hand

- The client repository itself: README (command coverage, version matrix), docs site source under `docs/` (concepts, guides, 9 tutorials), integration test suite, and the docs `DESIGN.md` brand record.
- The `php-geojson` dependency repository.
- Tile38's official release notes (1.38.0 latest).
- Absences that must not be fabricated: real customer testimonials, production benchmarks, pricing, deployment numbers, or non-demo data.

## Product Principles

- The map is the proof: demonstrate the mechanism live, never restate it as a claim.
- Code is visible: every effect shows the exact client call that produced it.
- Truth over decoration: all demo data is synthetic and labeled; no invented commercial claims.
- Real-time is the hero: geofencing pub/sub is the client's differentiator and leads the experience.
- Inherit, don't reinvent: the client's teal/amber survey world and type system carry across to this surface.

## Accessibility & Inclusion

Dark-first developer scene (matches how the audience works); brand tokens are contrast-verified. Keyboard-operable controls; map interactions have non-visual fallbacks (ticker/list of events) so the demo is legible without the map.
