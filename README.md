# AshTrace (CargoTrace) - Global Shipment Visibility & Tracking Platform

AshTrace is the brand name of this CargoTrace project (change it with `CARGOTRACE_BRAND` in `.env`). It is a Laravel web application and REST API that gives logistics companies and their customers one place to
follow shipments from booking to delivery: a validated shipment lifecycle, an append-only tracking timeline, a map of the
route, rule-based ETA / delay detection, exception management and an operational dashboard.

> Final project for **Web Programming 2 (UAS)**. Demo data is synthetic but internally consistent (see [Demo data](#demo-data)).  
> 🇮🇩 **Dokumentasi Bahasa Indonesia & Panduan Sidang UAS**: Baca [README_ID.md](README_ID.md) untuk panduan lengkap instalasi, arsitektur, dan tanya jawab sidang kode.

| | |
|---|---|
| **Live demo** | [https://ash-trace-tan.vercel.app](https://ash-trace-tan.vercel.app) |
| **Demo accounts** | see [Demo accounts](#demo-accounts) |
| **API docs** | [docs/API.md](docs/API.md) and [Postman collection](docs/postman/CargoTrace.postman_collection.json) |

## Screenshots

![Login](docs/screenshots/login.png)

![Dashboard](docs/screenshots/dashboard.png)

## The problem

Shipment information is scattered, customers do not know where their cargo is, delays and exceptions are invisible until
it is too late, and operators have no single view to prioritise follow-up. CargoTrace centralises shipments, carriers,
locations and tracking events, detects delays with deterministic rules and surfaces exceptions on a dashboard.

## Features

| Area | What it does |
|---|---|
| **Shipment lifecycle** | `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED` (plus `CANCELLED` before pickup). Transitions are validated in the service layer; terminal statuses can never move back. |
| **Tracking & timeline** | Append-only events with timestamp, location, optional lat/lng, description and author. Chronology is validated (not older than the previous event, not in the future). Exceptions are visually distinct. Current location = latest valid event with coordinates. |
| **ETA & delay engine** | Deterministic and unit-tested. Shows the reason and every value used. Thresholds are configurable at runtime (Admin -> Settings). |
| **Exception management** | `CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE` with severity and `OPEN -> INVESTIGATING -> RESOLVED`; detection and resolution time are stored and feed a KPI. |
| **Map** | Leaflet + OpenStreetMap: origin, destination, tracking points, route line, popups. Attribution included; graceful fallback when tiles fail. |
| **External APIs** | *Nominatim* geocoding (admin location form, free-text tracking locations) and *Open-Meteo* weather at the last known position. Timeouts, HTTP errors and empty responses are handled; results cached. Weather is informational only, never a delay predictor. |
| **Dashboard** | Real database numbers: totals, in transit, delivered, delayed, open exceptions, by status / carrier / exception type, delay rate, exception rate and the three group KPIs. Scoped per role. |
| **Search & filter** | Shipment number, status, carrier, origin, destination, departure date range, delay state, open exceptions, whitelisted sorting, server-side pagination (web and API). |
| **Notifications** | In-app notifications (bell + inbox) for status changes, exceptions, delays and SLA breaches. E-mail is an opt-in advanced feature. |
| **Audit log** | Who did what, when and to which record (shipments, status changes, exceptions, master data, users, settings). Admin-only viewer with filters. |
| **Role-based access** | Administrator, Logistics Operator, Customer - enforced on the server with policies and middleware for web pages **and** API. |

### Roles

| Capability | Administrator | Operator | Customer |
|---|:--:|:--:|:--:|
| View shipments | all | all | **own only** |
| Create / edit shipments, add tracking events, manage exceptions | yes | yes | no |
| Delete shipment (only `CREATED` / `CANCELLED`, soft delete) | yes | no | no |
| Carriers & locations | manage | read | no |
| Users, delay settings, audit log | yes | no | no |
| Notifications, map, timeline, own exceptions | yes | yes | yes |

## Delay rules (the part you will be asked about)

```
Estimated arrival (ETA)
  DELIVERED   -> actual arrival
  CANCELLED   -> none
  otherwise   -> base ETA, but never earlier than "now" (overdue shipments are at least as late as today)
                 base ETA = latest ETA reported by the carrier on a tracking event
                            else expected arrival + departure slip
                 departure slip = (now - expected departure) while cargo is not picked up yet,
                                  or (actual departure - expected departure) once it has left

delay_hours = ceil((ETA - expected arrival) in hours), never negative
delayed     = delay_hours > 0
severity    = LOW     if delay <= LOW threshold     (default 6h)
              MEDIUM  if delay <= MEDIUM threshold  (default 24h)
              HIGH    otherwise
SLA breach  = delay_hours >= group threshold         (default 12h, the group-specific parameter)
```

* An **SLA breach** alerts staff and counts a delivered shipment as *not on time* in the **on-time delivery rate** KPI.
* All three numbers live in `config/cargotrace.php` (from `.env`) and can be overridden by an administrator on
  **Admin -> Settings** without redeploying. Run `php artisan shipments:refresh-eta` (also scheduled hourly) to
  re-evaluate existing shipments after a change.
* Group scenario values (route, main exception, main KPI) are also in `.env` - see `.env.example`.

## Tech stack

PHP 8.3+, Laravel 13, MySQL 8 (SQLite in tests), Eloquent, Blade, Tailwind CSS 4, vanilla JS + Fetch,
Laravel Sanctum, Laravel HTTP Client, Leaflet + OpenStreetMap, Chart.js, PHPUnit, Vite, Docker, GitHub Actions.

Architecture: `Routes + Middleware -> Controllers -> Service layer -> Eloquent models`. Controllers only handle HTTP;
business rules live in `ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, `DashboardService`,
`NotificationService`, `AuditLogger`, `GeocodingService` and `WeatherService`.
See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and [docs/ERD.md](docs/ERD.md).

## Getting started

### Requirements
PHP 8.3+ (`mbstring, xml, curl, pdo_mysql`), Composer 2, Node 20+, MySQL 8+.

### Install
```bash
git clone <your-repository-url> cargotrace && cd cargotrace
composer install
cp .env.example .env
php artisan key:generate

# create an empty database, then set DB_* in .env
mysql -u root -e "CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

php artisan migrate --seed
npm install && npm run build      # or `npm run dev` while developing
php artisan serve                 # http://localhost:8000
```
`composer run dev` starts the server, queue listener and Vite together.

### Docker
```bash
cp .env.example .env              # set APP_KEY via: docker compose run --rm app php artisan key:generate --show
docker compose up --build         # http://localhost:8080 (MySQL + app, migrations run on start)
docker compose exec app php artisan db:seed --force
```

### Demo accounts
All seeded accounts use the password **`password123`** (change them in any real deployment).

| Role | E-mail |
|---|---|
| Administrator (Wawa) | `admin@cargotrace.test` |
| Operator | `operator1@cargotrace.test`, `operator2@cargotrace.test` |
| Customer | `customer1@cargotrace.test`, `customer2@cargotrace.test`, `customer3@cargotrace.test` |

### Demo data
`php artisan db:seed` creates 6 users, carriers, ~20 ports/hubs and **36 shipments** on four lanes (Southeast Asia -> Europe
is the main lane, plus Asia -> North America, Southeast Asia -> Australia and an air lane). Every shipment has a
chronological timeline; delivered shipments have actual arrivals; delays are computed by `EtaService` (not hard-coded);
about one in three shipments carries an exception with matching timeline events. The seeder is deterministic and idempotent.

## Running the tests
```bash
php artisan test                         # whole suite (SQLite in-memory, no network, no `npm run build` needed)
php artisan test --filter=EtaServiceTest # one class
```
The suite (100+ tests) covers authentication (valid/invalid login, access without login), shipment CRUD + validation +
authorization, tracking events and **invalid status transitions**, ETA/delay boundaries and configurable thresholds,
exceptions workflow, dashboard figures, search/filter/pagination, external API success/timeout/error/empty paths
(`Http::fake`), notifications, admin area, audit log and the API contract (401/403/404/422, no leaked internals).
Results are produced by CI on every push: see `.github/workflows/ci.yml`.

## REST API (summary)
Base path `/api`, JSON only, Sanctum bearer tokens. Full reference: [docs/API.md](docs/API.md).

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/login -H 'Accept: application/json' \
  -d email=operator1@cargotrace.test -d password=password123 | jq -r '.data.token')
curl -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' 'localhost:8000/api/shipments?status=IN_TRANSIT&delayed=true'
```

| Method | Endpoint |
|---|---|
| POST | `/api/register`, `/api/login`, `/api/logout` ; GET `/api/user` |
| GET, POST | `/api/shipments` |
| GET, PUT/PATCH, DELETE | `/api/shipments/{id}` |
| POST | `/api/shipments/{id}/cancel` |
| GET, POST | `/api/shipments/{id}/tracking` |
| GET, POST | `/api/shipments/{id}/exceptions` ; PATCH `/api/exceptions/{id}` |
| GET, POST | `/api/carriers`, `/api/locations` ; GET `/api/locations/geocode?q=` |
| GET | `/api/shipments/{id}/weather`, `/api/dashboard` |

Errors always look like `{ "success": false, "message": "...", "errors": { ... } }` (`errors` only on 422); stack traces and
class names are never exposed.

## Security
Password hashing (bcrypt), auth + role middleware, policies on every resource, FormRequest validation, CSRF (web),
Blade output escaping and DOM `textContent` in JavaScript popups (XSS), Eloquent parameter binding (SQL injection),
`$fillable` mass-assignment protection (roles are never read from request input), whitelisted sort columns, API rate limiting,
security headers, deactivated accounts lose sessions and API tokens, `.env` is git-ignored.

## Deployment
Step-by-step guides for a VPS (Nginx + PHP-FPM + MySQL + cron) and Docker: [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).
Production checklist: `APP_ENV=production`, `APP_DEBUG=false`, strong `APP_KEY`, real DB credentials, HTTPS,
`php artisan migrate --force`, `npm run build`, `php artisan config:cache route:cache view:cache`, cron for `schedule:run`.

## Known limitations & future work
* No real carrier / port / customs integration, payments or live GPS (out of scope by design).
* Timestamps are stored and displayed in UTC; per-user time zones are future work.
* Nominatim has a public usage limit (about 1 request/second): geocoding is cached and rate limited; heavy use needs a self-hosted instance or a commercial provider.
* Sanctum tokens do not expire by default; set `SANCTUM_EXPIRATION` for production.
* In-app notifications are not pushed in real time (page load / refresh). WebSockets or Server-Sent Events are a natural next step.
* ETA is rule based; carriers' published ETAs are entered manually by operators.
* Email notifications are implemented but disabled by default.

## Attribution
Third-party libraries, data sources and tile providers are listed in [docs/ATTRIBUTION.md](docs/ATTRIBUTION.md).
Map data &copy; OpenStreetMap contributors.

## License
Educational project. Laravel is released under the MIT license.
