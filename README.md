# CargoTrace

Global shipment visibility and tracking platform built with Laravel and MySQL.
Final project (UAS) for Web Programming 2.

> **Live demo:** https://cargotrace-uas-production-e36cd9c9.up.railway.app
> **Demo accounts:** see [Demo accounts](#demo-accounts)

## Problem

Shipment information is scattered, customers cannot see the latest status or travel history, delays and
exceptions are not visible in one place, and operators lack a dashboard to prioritize follow-up.

## Solution

CargoTrace lets logistics operators manage shipments, carriers, locations and tracking events, lets customers
follow their own shipments on a timeline and map, detects delays with deterministic rules, tracks
exceptions such as customs holds, and visualizes operational KPIs and live port weather on an intelligence dashboard.

## Features

- **Role-based access control:** **Administrator**, **Logistics Operator**, and **Customer** (authorization enforced on the server with Policies and Gates)
- **Shipment lifecycle:** validated status transitions
  `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (and `CANCELLED` from early stages)
- **Append-only tracking timeline:** chronological travel history, current coordinates, and event-to-map focus
- **Interactive Leaflet maps:** fullscreen Live Tracking map and per-shipment route map with OpenStreetMap, Esri Topo/Streets/Satellite, OpenTopoMap, and OpenSeaMap layers
- **ETA & deterministic delay detection:** configurable severity thresholds (`LOW`, `MEDIUM`, `HIGH`) with stored delay reasoning
- **Exception management:** `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` with `OPEN → INVESTIGATING → RESOLVED` workflow, resolution duration tracking, and a centralized **Exceptions Center** (`/exceptions`) with KPI summary, filters, and inline resolution
- **Global Intelligence Dashboard:** database-backed KPIs, Chart.js analytics, needs-attention queue, and live port weather monitoring via Open-Meteo API
- **In-app notifications & audit log:** `/notifications` inbox with unread counter & mark-as-read actions, plus immutable `/admin/audit-logs` filterable by actor, action, and entity
- **Admin Master Data console:** centralized **Master Data** hub (`/admin/master-data`) and web CRUD (with search, status/role filters, and in-use/self-protection delete guards) for Carriers (`/admin/carriers`), Locations/Ports (`/admin/locations`), and Users (`/admin/users`)
- **Bilingual UI (`EN` / `ID`):** instant English & Indonesian language switcher (`POST /locale`) persisted per user and session
- **REST API:** JSON endpoints secured with Laravel Sanctum (`POST /api/login`, shipments, tracking, exceptions, carriers, locations)
- **Search, filter, sorting & server-side pagination** across shipments, exceptions, notifications, admin tables, and API endpoints

## Business rules

**Status transitions** are defined once in `App\Enums\ShipmentStatus` and enforced in
`ShipmentService::changeStatus()`. Terminal states (`DELIVERED`, `CANCELLED`) cannot be left.

**Delay rule** (`App\Services\DelayCalculator`):

```text
delay = estimated arrival - expected arrival
delay <= grace period                 -> on time
delay <= DELAY_LOW_MAX_HOURS          -> LOW
delay <= DELAY_MEDIUM_MAX_HOURS       -> MEDIUM
otherwise                             -> HIGH
```

Defaults: `LOW` up to 6 h, `MEDIUM` up to 24 h, `HIGH` above 24 h. Delivered shipments are judged on the actual delivery time.
The reason and the values used are stored in `shipments.delay_reason`.

## Tech stack

- **Backend:** PHP 8.3+, Laravel 12, Eloquent ORM, Laravel Sanctum, Laravel HTTP Client, PHPUnit
- **Frontend:** Blade templates, Tailwind CSS v4 (Vite), Vanilla JavaScript (Fetch API), Leaflet, Chart.js
- **Database:** MySQL 8+ (SQLite in-memory for automated PHPUnit tests)
- **External API:** Open-Meteo forecast API for port weather conditions (operational context only, not delay prediction)

## Architecture

```mermaid
flowchart LR
    Client["Browser / Postman"] --> Routes["Routes + Middleware<br/>(auth:sanctum, SetLocale, throttle)"]
    Routes --> Controllers["Controllers<br/>(HTTP only)"]
    Controllers --> Requests["Form Requests<br/>(validation + authorize)"]
    Controllers --> Policies["Policies / Gates<br/>(authorization)"]
    Controllers --> Services["Service Layer<br/>Shipment, Tracking, Eta, Exception, Audit, Weather"]
    Services --> Models["Eloquent Models"]
    Models --> DB[("MySQL 8+")]
```

Full diagrams (Architecture, Shipment & Exception state machines): [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) · Database ERD: [docs/ERD.md](docs/ERD.md).

| Layer | Location | Responsibility |
|---|---|---|
| Controllers | `app/Http/Controllers/Api`, `app/Http/Controllers/Web` | HTTP only: validate, authorize, call services, shape responses/views |
| Form Requests | `app/Http/Requests` | Input validation and request-level authorization |
| Services | `app/Services` | Business rules, external API integration, and database transactions |
| Policies / Gates | `app/Policies`, `AppServiceProvider` | Server-side authorization rules |
| Models / Enums | `app/Models`, `app/Enums` | Relationships and status transition state machines |

## Getting started

Requirements: PHP 8.3+, Composer, Node.js 18+ & npm, MySQL 8+, Git.

```bash
git clone <repository-url> cargotrace
cd cargotrace
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database and configure `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=

# Configurable delay parameters
DELAY_LOW_MAX_HOURS=6
DELAY_MEDIUM_MAX_HOURS=24
DELAY_GRACE_MINUTES=0

# Optional demo quick-login cards & external weather API
DEMO_LOGIN=true
DEMO_PASSWORD=password
WEATHER_API_URL=https://api.open-meteo.com/v1/forecast
WEATHER_API_KEY=
```

Run migrations and seed demo data, then start the server:

```bash
php artisan migrate --seed
php artisan serve
```

## Deployment (Docker / Railway / Render)

The repository includes a production [Dockerfile](Dockerfile) (PHP 8.3 + Apache + built Vite assets) and [docker/entrypoint.sh](docker/entrypoint.sh), which automatically runs `php artisan migrate --force`, seeds demo accounts once on an empty database, caches config/routes/views, and listens on `${PORT:-8080}` (health check: `/up`).

### Option A: Railway (recommended for Laravel + MySQL)

1. Push this repository to GitHub.
2. Create a new Railway project from the GitHub repo and add a **MySQL** database service.
3. Set the web service environment variables:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` (generate locally with `php artisan key:generate --show`), `APP_URL=https://<your-app>.up.railway.app`
   - `DB_CONNECTION=mysql`, `DB_HOST=${{MySQL.MYSQLHOST}}`, `DB_PORT=${{MySQL.MYSQLPORT}}`, `DB_DATABASE=${{MySQL.MYSQLDATABASE}}`, `DB_USERNAME=${{MySQL.MYSQLUSER}}`, `DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}`
   - `DELAY_LOW_MAX_HOURS=6`, `DELAY_MEDIUM_MAX_HOURS=24`, `DELAY_GRACE_MINUTES=0`, `DEMO_LOGIN=true`
4. Deploy — Railway builds the `Dockerfile`, runs migrations + demo seed automatically, and exposes your public HTTPS URL.

### Option B: Render / Any Docker host

1. Deploy as a **Web Service** using the `Dockerfile` (health check path `/up`).
2. Connect an external MySQL 8+ database (or managed MySQL) via `DB_*` environment variables and set `APP_KEY` + `APP_URL`.

### Demo accounts

Password for all accounts: `password`

| Role | Email | Access |
|---|---|---|
| Administrator | `admin@cargotrace.test` | Full access including Admin console & Audit log |
| Logistics Operator | `operator@cargotrace.test` | Create/update shipments, tracking events, exceptions |
| Customer | `customer1@cargotrace.test` | Own shipments, timeline, map, notifications |
| Customer | `customer2@cargotrace.test` | Own shipments, timeline, map, notifications |

Demo data is synthetic. It is generated through the same services the web app and API use, so statuses, delays,
notifications and audit logs are consistent.

## REST API

All endpoints return JSON. Authenticate with a Sanctum bearer token obtained from `POST /api/login`
and send `Accept: application/json`.

| Method | Endpoint | Description | Access |
|---|---|---|---|
| POST | `/api/register` | Register (always creates a Customer) | Public |
| POST | `/api/login` | Get an API token | Public |
| POST | `/api/logout` | Revoke the current token | Authenticated |
| GET | `/api/user` | Current user | Authenticated |
| GET | `/api/shipments` | List (filter, sort, paginate) | Authenticated (customers see only their own) |
| POST | `/api/shipments` | Create a shipment | Admin, Operator |
| GET | `/api/shipments/{id}` | Shipment details | Owner, Admin, Operator |
| PUT/PATCH | `/api/shipments/{id}` | Update shipment data | Admin, Operator (non-terminal) |
| DELETE | `/api/shipments/{id}` | Delete (only `CREATED`/`CANCELLED`) | Admin |
| GET | `/api/shipments/{id}/tracking` | Timeline and current location | Owner, Admin, Operator |
| POST | `/api/shipments/{id}/tracking` | Add a tracking event / change status | Admin, Operator |
| GET | `/api/shipments/{id}/exceptions` | List exceptions | Owner, Admin, Operator |
| POST | `/api/shipments/{id}/exceptions` | Open an exception | Admin, Operator |
| PATCH | `/api/exceptions/{id}` | Update exception status | Admin, Operator |
| GET/POST | `/api/carriers` | List / create carriers | Read: Admin, Operator. Create: Admin |
| GET/POST | `/api/locations` | List / create locations | Read: Admin, Operator. Create: Admin |

List filters for `GET /api/shipments`: `search`, `status`, `carrier_id`, `origin_id`, `destination_id`,
`from`, `to`, `delayed` (`1`/`0`), `sort`, `direction`, `per_page`.

Status codes: `200`/`201`/`204` success, `401` unauthenticated, `403` forbidden, `404` not found,
`422` validation or invalid transition. Errors never expose stack traces.

Import the Postman collection from [docs/CargoTrace.postman_collection.json](docs/CargoTrace.postman_collection.json)
to test all endpoints (logging in automatically saves the Bearer token to the `token` collection variable).

## Testing

```bash
php artisan test
```

Tests run against an in-memory SQLite database (`phpunit.xml`, 160 tests / 788 assertions) and mock external HTTP requests with `Http::fake()`. They cover authentication, role-based web/API authorization, shipment CRUD & lifecycle transitions, append-only tracking rules, delay severity calculations, exception workflow & `/exceptions` center, dashboard KPIs/charts, live map feeds, weather API fallback handling, notifications, EN/ID localization, and admin master data management.

## Security

- Passwords hashed with bcrypt; Sanctum bearer token authentication for API and session auth for web
- Authorization enforced on the server with Policies and Gates (not only hidden buttons)
- Form Request validation; mass-assignment protection (`role`, `status`, and delay fields are not fillable)
- Eloquent query builder (SQL injection safe); CSRF and Blade XSS escaping for web pages
- `.env` and API keys are never committed

## Documentation

- [Database design: ERD and data dictionary](docs/ERD.md)
- [Architecture and lifecycle diagrams](docs/ARCHITECTURE.md)
- [Postman collection (v2.1)](docs/CargoTrace.postman_collection.json)

### Entity Relationship Diagram (overview)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "owns / creates"
    CARRIERS ||--o{ SHIPMENTS : transports
    LOCATIONS ||--o{ SHIPMENTS : "origin / destination"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : "has timeline"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "has issues"
    LOCATIONS ||--o{ TRACKING_EVENTS : "recorded at"
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ NOTIFICATIONS : receives
```

Full column-level diagram: [docs/ERD.md](docs/ERD.md).

## Known limitations and future work

- **Synthetic data:** Shipments, ports, and tracking updates are seeded or entered by operators rather than connected to live carrier EDI or physical GPS IoT devices.
- **Weather scope:** Open-Meteo weather data provides situational context per port and is not used as a predictive delay model.
- **Notifications channel:** Alerts use Laravel's `database` channel (in-app inbox); outbound email/webhook notifications can be enabled later by adding `mail` to `App\Notifications\ShipmentAlert` with an SMTP configuration.
- **Language:** Web interface defaults to English as required; optional multilingual (English/Indonesian) switching is planned as a final enhancement.

## Attribution

- [Laravel](https://laravel.com) and [Laravel Sanctum](https://laravel.com/docs/sanctum) (MIT License)
- [Tailwind CSS](https://tailwindcss.com) (MIT License)
- [Leaflet](https://leafletjs.com) (BSD-2-Clause License)
- Map tiles & data: [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors (ODbL), [OpenSeaMap](https://www.openseamap.org) contributors, [OpenTopoMap](https://opentopomap.org) (CC-BY-SA), and Esri World Topo / Street / Imagery
- [Chart.js](https://www.chartjs.org) (MIT License)
- [Open-Meteo](https://open-meteo.com) Weather Forecast API (CC BY 4.0 for non-commercial use)
- [Nunito](https://fonts.google.com/specimen/Nunito) web font via Google Fonts
- Custom autumn mascot SVG illustrations (`resources/views/components/kawaii/`) created for this project

## License

Academic project for Web Programming 2.
