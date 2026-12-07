# CargoTrace

Global shipment visibility and tracking platform built with Laravel. Logistics operators manage shipments, carriers, locations and tracking events; customers follow their own shipments on a timeline and a map; administrators manage configuration and review the audit log.

This is a software portfolio project, not a CRUD demo: shipment lifecycle rules, deterministic ETA/delay detection, exception management, role-based access control, a REST API, external API integrations and an automated test suite.

## Problem and solution

| Problem | CargoTrace |
|---|---|
| Shipment information is scattered | One place for shipments, carriers, locations and tracking events |
| Customers cannot see the latest status and history | Per-customer shipment list, chronological timeline and route map |
| Delays and exceptions are not visible centrally | Rule-based delay detection and exception management with a dashboard |
| Operators need to prioritise follow-ups | Dashboard metrics, filters and in-app notifications |

## Features

- **Roles**: Administrator, Logistics Operator, Customer. Authorization is enforced on the server (policies, gates, middleware), not only by hiding buttons.
- **Shipment lifecycle** with validated transitions: `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`, plus `CANCELLED` (only from `CREATED` or `BOOKED`). `DELIVERED` and `CANCELLED` are terminal.
- **Tracking events** are append-only history. Event time must be chronological and not in the future. The current location is the latest valid non-exception event with coordinates.
- **ETA and delay rules** (deterministic, no ML): compares estimated (or actual, once delivered) arrival with expected arrival. Severity bands are configurable per group.
- **Exception management**: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` with severity and `OPEN -> INVESTIGATING -> RESOLVED`; detection and resolution times are stored.
- **Map**: Leaflet.js with OpenStreetMap tiles (attribution included), markers for origin, destination and tracking points.
- **External APIs** through Laravel HTTP Client: Nominatim geocoding and Open-Meteo weather, with timeouts, error handling, empty-result handling and caching. Weather is shown as context only and is never presented as a delay prediction.
- **Dashboard** built from live database queries (Chart.js), search, filters, sorting and server-side pagination.
- **In-app notifications** and an **audit log** (actor, action, time, entity, old/new values).
- **REST API** with Laravel Sanctum, consistent JSON errors and a Postman collection.

## Delay rules

Delay hours = (ETA or actual arrival) - expected arrival.

| Delay | Result |
|---|---|
| <= 0 h | On time |
| > 0 and <= `CARGOTRACE_DELAY_LOW_MAX_HOURS` (default 6) | LOW |
| > low max and <= `CARGOTRACE_DELAY_THRESHOLD_HOURS` (default 24) | MEDIUM |
| > threshold | HIGH |

Each group sets its own threshold in `.env` (for example 12, 18 or 24 hours). The shipment page shows the reason and the values used.

## Tech stack

PHP 8.3, Laravel 12, Blade, Tailwind CSS (Vite), vanilla JavaScript with Fetch API, MySQL 8 (SQLite for tests), Eloquent migrations and seeders, Laravel Sanctum, Laravel HTTP Client, Leaflet.js + OpenStreetMap, Chart.js, PHPUnit, Postman, GitHub Actions.

## Architecture

```
Browser -> Routes + Middleware -> Controllers -> Services -> Models (Eloquent) -> MySQL
                                                    \-> HTTP Client -> Nominatim / Open-Meteo
```

Controllers only handle HTTP (validation through Form Requests, authorization, responses). Business rules live in services: `ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, plus `GeoService`, `DashboardService`, `AuditService` and `NotificationService`. See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/ERD.md](docs/ERD.md) and [docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md).

## Setup

Requirements: PHP 8.3+, Composer, Node 20+, MySQL 8+ (XAMPP works).

```bash
git clone https://github.com/wawasabita/cargotrace-project-uas.git cargotrace
cd cargotrace
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database (for example `cargotrace`) and set it in `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

Add the CargoTrace settings from `.env.cargotrace.example`, then:

```bash
php artisan migrate:fresh --seed
npm install
npm run build        # or: npm run dev
php artisan serve
```

Open http://127.0.0.1:8000.

### Demo accounts (password: `password`)

| Role | Email |
|---|---|
| Administrator | admin@cargotrace.test |
| Operator | operator@cargotrace.test |
| Customer | customer@cargotrace.test |

Demo data is synthetic: 13 shipments on Southeast Asia, Europe and Australia routes with consistent timelines, delays and exceptions. Coordinates of in-transit "position updates" are interpolated for demonstration.

## Tests

```bash
php artisan test
```

The suite uses an in-memory SQLite database (enable `pdo_sqlite` in `php.ini`). It covers authentication, shipment CRUD, validation, authorization per role, status transitions, tracking history, ETA/delay rules, exceptions, dashboard figures, external API success/failure handling and web pages. See [docs/TEST_EVIDENCE.md](docs/TEST_EVIDENCE.md).

## REST API

Base path `/api`. Authenticate with `POST /api/login` and send `Authorization: Bearer <token>`. Import `postman/CargoTrace.postman_collection.json` (set `base_url`, run Login first; the token is stored automatically). Full list in [docs/API.md](docs/API.md).

Status codes: 200/201 success, 204 deleted, 401 unauthenticated, 403 forbidden, 404 not found, 422 validation error. Error bodies never include stack traces.

## Deployment

1. Provision a VPS or PaaS with PHP 8.3, MySQL 8 and a web server pointing to `public/`.
2. `composer install --no-dev --optimize-autoloader`, copy `.env` with `APP_ENV=production`, `APP_DEBUG=false`, your database credentials and a new `APP_KEY`.
3. `php artisan migrate --force --seed` (seed only on the first deployment), `npm ci && npm run build`.
4. `php artisan config:cache route:cache view:cache`.

Live URL: https://cargotrace-production-2d6c478c.up.railway.app

Demo accounts (password: `password`): `admin@cargotrace.test` (Administrator), `operator@cargotrace.test` (Operator), `customer@cargotrace.test` (Customer).

## Security notes

Password hashing, auth middleware, server-side authorization (policies and gates), Form Request validation, CSRF protection, Blade escaping against XSS, Eloquent parameter binding against SQL injection, mass-assignment protection (`$fillable`; role and status are never mass-assigned), login throttling, and `.env` excluded from Git.

## Known limitations and future work

- No integration with real carriers, ports or customs; no real-time GPS.
- Weather and geocoding depend on free public services with rate limits.
- Email notifications are not implemented (in-app only).
- Times are stored and displayed in UTC.
- Future work: email notifications, Docker setup, rate-limit aware geocoding queue, richer analytics.

## Attribution

Laravel, Laravel Sanctum, Tailwind CSS, Leaflet, Chart.js, OpenStreetMap contributors (map tiles and Nominatim geocoding), Open-Meteo (weather data). See [docs/ATTRIBUTION.md](docs/ATTRIBUTION.md).
