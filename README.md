# tileexample

A live showcase for [`ronappleton/tile38-php-client`](https://github.com/ronappleton/tile38-php-client)
— an example application that puts the client's real-time geofencing and spatial
search to work, and sells it with a live, interactive field console.

## Quick start

```bash
make up          # build + boot tile38, app, reverb, simulator
make seed        # (re)create fences, webhooks and the simulated fleet
```

Open http://localhost:8000.

Requirements: Docker, `node` + `npm` (for frontend assets).

## What it demonstrates

- Real-time geofencing — `SETCHAN`/`SETHOOK` webhooks deliver enter/exit/cross
  events from Tile38 to the browser over Laravel Reverb.
- Spatial search — `NEARBY`, `WITHIN`, `INTERSECTS`, `SCAN`, `SEARCH` run live
  from the console.
- GeoJSON — polygons, circles and points built with the `php-geojson` dependency.
- A full architecture (Docker + Laravel 13 + Vue 3 + Inertia + MapLibre GL + Reverb)
  documented "under the hood".

The demo fleet is synthetic and clearly labeled.

## Layout

```
backend/            Laravel 13 app (Inertia + Vue 3 + TypeScript)
docker/php/         PHP 8.5 runtime image (ext-redis, pcntl, sockets)
docker-compose.yml  tile38, app, reverb, simulator
Makefile
```

The `tile38-php-client` and `php-geojson` packages are wired as Composer `path`
repositories pointing at the sibling directories, so the demo runs the local
client code. Re-run `composer update` after pulling changes into either package.

## Real-time pipeline

```
Tile38  --SETHOOK geofence enter/exit/cross-->  Laravel webhook endpoint
   ^                                             (POST /hooks/tile38)
   | SET positions                       |
 simulator                          broadcast()
   |                                   Reverb (WebSocket :8080)
   +---- Tile38 1.38.0 <--------------------  Echo (browser, :8080)
```

## Development

| Command          | What it does                                             |
|------------------|----------------------------------------------------------|
| `make up`        | Build and boot tile38, app, reverb, simulator            |
| `make down`      | Stop all containers                                      |
| `make install`   | `composer install` (container) + `npm ci` + build        |
| `make assets`    | Rebuild frontend assets                                  |
| `make seed`      | (Re)create fences, webhooks and the fleet                |
| `make reset`     | Reset Tile38 and reseed                                  |
| `make test`      | Backend feature/integration + frontend test suites       |
| `make ci`        | Style + types + full test suite                          |
| `make logs`      | Tail app logs                                            |
| `make simulate`  | Tail simulator logs                                      |
| `make artisan C=tinker` | Run an artisan command in the app container       |
