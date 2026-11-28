# Tile38 Real-Time Geofencing Showcase

A reference application from [App Engine Ltd](https://github.com/appengine-ltd) demonstrating
real-time geofencing and spatial search with Tile38. A simulated fleet updates its location, while
Tile38 delivers geofence events to a Laravel application for live display in the browser.

## Requirements

- Docker and Docker Compose
- PHP 8.3 or later for local backend development; the Docker runtime uses PHP 8.5
- Tile38 1.38.0 in the supplied Compose stack
- Node.js and npm when building frontend assets outside Docker

## Quick start

```bash
make up
make seed
```

Open [http://localhost:8000](http://localhost:8000) to view the application.

## Capabilities

- Live geofence events from Tile38 `SETHOOK` delivered through Laravel Reverb.
- Spatial searches using `NEARBY`, `WITHIN`, `INTERSECTS`, `SCAN`, and `SEARCH`.
- A synthetic fleet and fence dataset, clearly identified as demonstration data.
- A Laravel 13, Vue 3, Inertia, TypeScript, and MapLibre implementation.

## Architecture

```text
Fleet simulator -> Tile38 -> Laravel webhook -> Reverb -> Browser
                    ^           Laravel API       WebSocket
                    +---------- position updates
```

The application uses the [Tile38 PHP Client](https://github.com/appengine-ltd/tile38-php-client)
and [PHP GeoJSON](https://github.com/appengine-ltd/php-geojson). Composer package identifiers
remain `ronappleton/tile38-php-client` and `ronappleton/php-geojson`.

## Development

| Command | Description |
| --- | --- |
| `make up` | Build and start Tile38, the application, Reverb, and simulator |
| `make down` | Stop the containers |
| `make install` | Install backend and frontend dependencies and build assets |
| `make seed` | Create the demo fences, webhooks, and fleet |
| `make reset` | Reset Tile38 and recreate the demo data |
| `make test` | Run backend and frontend test suites |
| `make ci` | Run formatting, type, and test checks |
| `make logs` | View application logs |

See [PRODUCT.md](PRODUCT.md) for product scope and [DESIGN.md](DESIGN.md) for implementation
details. The project is released under the [MIT License](LICENSE).
