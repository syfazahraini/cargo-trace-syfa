# CargoTrace — Global Shipment Visibility & Tracking Platform
https://cargotracesyfazahraini.ct.ws

[![tests](https://github.com/syfazahraini/cargo-trace-syfa/actions/workflows/tests.yml/badge.svg)](https://github.com/syfazahraini/cargo-trace-syfa/actions/workflows/tests.yml)

CargoTrace is a Laravel web application that tracks cargo across **sea, air and land**: shipment lifecycle, tracking
timeline, ETA and delay rules, exception management, a world map (Leaflet + OpenStreetMap), role-based access,
in-app notifications, an audit log, a REST API (Laravel Sanctum) and two external APIs.
It is the final project (UAS) of the course *Web Programming 2*.

* **Live demo:** https://cargotracesyfazahraini.ct.ws
* **Repository:** https://github.com/syfazahraini/cargo-trace-syfa
* **Author:** Syfa Zahraini
* **Stack:** PHP 8.2+ · Laravel 12 · Blade · Tailwind CSS (CDN) · Vanilla JS + Fetch · MySQL 8 · Eloquent · Sanctum · Leaflet · Chart.js · PHPUnit

## 1. Problem and solution

Shipment information is scattered, customers do not know the latest status of their cargo, delays and exceptions are not
visible in one place, and operators need a dashboard to decide what to follow up first.

CargoTrace gives logistics companies and their customers one place to manage shipments, carriers and locations, record
tracking events, see the journey on a map, detect delays with deterministic rules and handle exceptions.

## 2. Screenshots

| | |
|---|---|
| ![Landing page](docs/screenshots/01-landing.png) **Landing page** | ![Dashboard](docs/screenshots/02-dashboard.png) **Dashboard** |
| ![Shipment list](docs/screenshots/03-shipments.png) **Shipment list: search, filters, pagination** | ![Shipment detail](docs/screenshots/04-shipment-detail.png) **Shipment detail: map and timeline** |
| ![Exceptions](docs/screenshots/05-exceptions.png) **Exceptions** | ![API in Postman](docs/screenshots/06-api-postman.png) **REST API in Postman** |

Test evidence (179 tests, 5117 assertions): ![Test results](docs/screenshots/07-test-results.png)

## 3. Features

| Area | What is implemented |
|---|---|
| Roles | **Administrator**, **Logistics Operator**, **Customer**, all authorized on the server (middleware + policies + form requests). The **operator** creates and updates shipments, adds tracking events and manages exceptions; the **administrator** monitors everything (dashboard, all shipments, audit log), manages users, carriers and locations, and can correct or delete a shipment (admins do not create shipments); the **customer** only sees their own shipments |
| Shipment lifecycle | `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (+ `CANCELLED` before pickup). Transitions are validated in `ShipmentService`; invalid ones return **422** |
| Shipment data | Number (auto `CT-YYYY-NNNNN`), customer, carrier, origin, destination, transport mode (sea/air/land), cargo type, weight, volume, items, expected departure/arrival, ETA, status |
| Tracking | Append-only events (status, time, location, latitude/longitude, description, creator). Chronological timeline, exception events highlighted, current location from the newest event with coordinates |
| ETA / delay | Deterministic rules in `EtaService`: ETA later than expected arrival ⇒ delayed. `LOW ≤ 6 h`, `MEDIUM ≤ 24 h`, `HIGH > 24 h`, alert threshold (default 12 h). Values come from `.env` / `config/cargotrace.php` (group scenario) and are shown read-only in **Admin → Delay rule**, together with the reason and the values used |
| Exceptions | `CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE`; severity; status `OPEN → INVESTIGATING → RESOLVED`; detected/resolved timestamps; resolution-time KPI. Staff see all exceptions, customers see those of their own shipments |
| Map | Leaflet + OpenStreetMap (attribution shown): origin, destination, tracking points, popups with status/time/location, world view of all active shipments, mode filter, several map styles, curved route arcs |
| External APIs | **Nominatim** geocoding / reverse geocoding and **Open-Meteo** weather at the last known position, via the Laravel HTTP client. Timeouts, error responses and empty results are handled (HTTP 503 + friendly message) |
| Dashboard | Total, in transit, delivered, delayed, open exceptions, by status, by carrier, by mode, delay rate, exception rate, on-time rate, average delay, average resolution time. All numbers come from the database, scoped by role |
| Search & filter | Number/customer search, status, carrier, origin, destination, mode, date range, delay state, whitelisted sorting, server-side pagination |
| Notifications | In-app notifications for status changes, delays (alerts over the threshold) and exceptions; unread badge; All/Unread/Read tabs. Optional e-mail copy (`NOTIFY_BY_EMAIL=true`) |
| Shipment requests | A customer sends a request and picks an operator; the operator replies (in process / accept and create shipment / reject with reason) and the customer is notified |
| Audit log | Who / action / entity / old → new values / IP / time (admin only) |
| Account | Profile page for every role: edit name, e-mail and company, change password, create/revoke personal API tokens |
| Export | CSV export of the filtered shipment list, scoped by role, spreadsheet-formula-injection safe |
| Scheduler | `php artisan shipments:refresh-delays` (hourly) re-evaluates active shipments |
| Location picker | Click on the map or search a place to create a location; name, city, country and type are filled in through Nominatim |
| Languages | 10 languages (English, Indonesian, Chinese, Japanese, Korean, Spanish, French, German, Portuguese, Arabic with right-to-left). The REST API always answers in English |

## 4. Demo accounts

The application starts clean (no demo data). Load synthetic demo data with:

```bash
php artisan db:seed --class=DemoSeeder
```

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@cargotrace.test` | `password` |
| Operator | `operator1@cargotrace.test` (also `operator2@…`) | `password` |
| Customer | `customer1@cargotrace.test` (also `customer2@…` to `customer4@…`) | `password` |

The password can be changed with `DEMO_PASSWORD` in `.env`. To show these accounts on the login page set `SHOW_DEMO_ACCOUNTS=true`.
The seeded data is synthetic. Do not run the demo seeder on a real production system.

## 5. Installation (local)

Requirements: PHP 8.2+ (extensions `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`; `pdo_sqlite` for the tests), Composer 2, MySQL 8+ (XAMPP, Laragon or Docker). No Node.js or npm build step is needed. The browser needs internet access (Tailwind, Leaflet, Chart.js and map tiles are loaded from CDNs).

```bash
# 1) PHP dependencies
composer install

# 2) environment
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate

# 3) create an empty MySQL database called "cargotrace" and adjust DB_* in .env if needed

# 4) tables
php artisan migrate

# 5) data: create your own administrator ...
php artisan cargotrace:make-admin you@example.com
#    ... or load the synthetic demo data (see section 4)
php artisan db:seed --class=DemoSeeder

# 6) run
php artisan serve
```

Open <http://localhost:8000>. Customers register on the site and are active immediately; operators register with their region and wait until an administrator approves them (**Users** page). Set a real contact e-mail in `GEOCODING_USER_AGENT` (required by the Nominatim usage policy).

Reset the database: `php artisan migrate:fresh` (add `--seed` together with `SEED_DEMO=true` to load the demo data again).

## 6. Running the tests

Tests use an in-memory SQLite database (see `phpunit.xml`), so MySQL is not touched, and the external APIs are faked with `Http::fake()`, so no internet is needed.

```bash
php artisan test
# or
composer test
# a single file / test
php artisan test tests/Feature/TrackingApiTest.php
php artisan test --filter=test_events_must_be_in_chronological_order
```

Current result: **179 tests, 5117 assertions, all passing** (unit + feature: authentication, authorization, lifecycle, tracking rules, ETA rules, exceptions, external APIs, dashboard, pages). The same suite runs on every push in GitHub Actions. More in [`docs/TESTING.md`](docs/TESTING.md).

## 7. REST API

Base URL `/api`. Authenticate with `POST /api/login`, then send `Authorization: Bearer <token>` and `Accept: application/json`. Success codes 200/201/204; errors 401, 403, 404, 422 with a consistent JSON format and no stack traces. Full list: [`docs/API.md`](docs/API.md). Import [`postman/CargoTrace.postman_collection.json`](postman/CargoTrace.postman_collection.json) into Postman (run **Auth → Login (admin)** first; it stores the token).

## 8. Architecture and documentation

```
Routes / Middleware (auth, role)  →  Controller  →  Form Request (validation + authorize)
                                        │
                                        ▼
                                   Service layer  →  Eloquent models  →  MySQL
   ShipmentService · TrackingService · EtaService · ExceptionService · DashboardService
   AuditService · NotificationService · GeocodingService · WeatherService
```

Controllers stay thin; business rules (lifecycle, ETA, exceptions, audit, notifications) live in `app/Services`. Web pages (Blade) and the REST API share the same services, requests and policies.

| Document | Content |
|---|---|
| [`docs/ERD.md`](docs/ERD.md) | Entity relationship diagram and cardinality |
| [`docs/DATA_DICTIONARY.md`](docs/DATA_DICTIONARY.md) | Tables and columns |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Layers, services, authorization matrix, business rules |
| [`docs/API.md`](docs/API.md) | REST API endpoints, error format, examples |
| [`docs/TESTING.md`](docs/TESTING.md) | Automated tests, Postman checks, manual UI checklist, demo script |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Environment variables and deployment steps |
| [`docs/ATTRIBUTION.md`](docs/ATTRIBUTION.md) | AI assistance, libraries, APIs and tools |

## 9. Security

Hashed passwords, CSRF protection, XSS-safe Blade escaping, mass-assignment protection (status, delay fields and `created_by` are not fillable), validation in form requests, authorization on the server for every route and endpoint (middleware + policies), a whitelist for sorting, rate-limited login/register, API errors without stack traces, and `.env` / API keys kept out of Git (`.env.example` only).

## 10. Group scenario / configuration

Delay rules can be adapted per scenario without code changes:

```
DELAY_LOW_MAX_HOURS=6
DELAY_MEDIUM_MAX_HOURS=24
DELAY_THRESHOLD_HOURS=12
```

then run `php artisan config:clear`. They are read-only inside the app (**Admin → Delay rule**). Carriers and locations are editable in the app.

## 11. Deployment

See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md). In short: set `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL` and the database variables; run `composer install --no-dev -o` and `php artisan migrate --force`; point the web root to `public/`; use HTTPS. A `Dockerfile` and `docker-compose.yml` are included (`docker compose up --build`, then http://localhost:8080).

## 12. Known limitations

* Seeded positions are linear interpolations between origin and destination, not real shipping lanes.
* No real carrier, port or customs integrations, payments, GPS streaming or AI/ML (out of scope by design).
* Weather is informational only and is never used to calculate delays.
* E-mail notifications are optional and off by default; with `MAIL_MAILER=log` they only appear in `storage/logs`.
* Tailwind is loaded through its CDN script (fine for a demo; compile it for a real production site).
* The public Nominatim server has a strict usage policy (about 1 request per second); do not bulk geocode.
* Notification and audit texts are stored in the language that was active when they were created.

## 13. Future work

* Compile Tailwind with a build step and add caching/queues for production.
* Real carrier tracking integrations (webhooks) and shipping-lane routing.
* Browser-level (end-to-end) tests and API rate limits per user.
* Per-organisation customers, file attachments (documents, photos) on exceptions, and PDF export.

## 14. AI assistance and attribution

This project was developed with the help of **Claude (Anthropic)** as the only AI assistant; no other AI tool was used. Claude helped write and extend the code, tests, translations and documentation from the course brief and the author's instructions; the author ran, tested and deployed the application and can explain the code. The full list of AI tools, libraries, APIs and development tools is in [`docs/ATTRIBUTION.md`](docs/ATTRIBUTION.md).

## 15. License

MIT, see [`LICENSE`](LICENSE).
