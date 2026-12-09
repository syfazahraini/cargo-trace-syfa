**Live demo:** https://cargo-trace-syfa-production.up.railway.app
<div align="center">

# CargoTrace

**Global shipment visibility and tracking platform for sea, air and land cargo.**

[![Tests](https://github.com/syfazahraini/cargo-trace-syfa/actions/workflows/tests.yml/badge.svg)](https://github.com/syfazahraini/cargo-trace-syfa/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

[Live demo](https://cargotracesyfazahraini.ct.ws) ·
[Installation guide (Bahasa Indonesia)](MANUAL_INSTALASI.md) ·
[REST API](docs/API.md) ·
[Documentation](#documentation)

![CargoTrace landing page](docs/screenshots/01-landing.png)

</div>

---

## Table of contents

1. [Overview](#overview)
2. [Screenshots](#screenshots)
3. [Features](#features)
4. [Roles and permissions](#roles-and-permissions)
5. [Tech stack](#tech-stack)
6. [Quick start](#quick-start)
7. [Demo accounts](#demo-accounts)
8. [Configuration](#configuration)
9. [REST API](#rest-api)
10. [Testing](#testing)
11. [Architecture](#architecture)
12. [Deployment](#deployment)
13. [Security](#security)
14. [Known limitations and future work](#known-limitations-and-future-work)
15. [AI assistance and attribution](#ai-assistance-and-attribution)
16. [Author and license](#author-and-license)

## Overview

Shipment information is usually scattered: customers do not know where their cargo is, delays and exceptions are not
visible in one place, and operators lack a dashboard that tells them what to follow up first.

CargoTrace gives logistics companies and their customers a single place to manage shipments, carriers and locations,
record tracking events, follow the journey on a map, detect delays with deterministic rules and handle exceptions
such as customs holds or port congestion.

CargoTrace is the final project (UAS) of the course *Web Programming 2*.

## Screenshots

> The interface is shown in Indonesian. It can be switched to 10 languages at any time.

### Public pages and login

| Landing page | Roles on the landing page | Login (role selector) |
|---|---|---|
| ![Landing](docs/screenshots/01-landing.png) | ![Roles](docs/screenshots/02-landing-roles.png) | ![Login](docs/screenshots/03-login-admin.png) |

### Dashboard per role

The dashboard is always computed from the database and scoped to the signed-in user.

**Administrator**: all shipments, plus user, carrier, location, delay-rule and audit-log menus.

![Administrator dashboard](docs/screenshots/04-dashboard-admin.png)

**Operator**: all shipments, with the **+ New shipment** button (only operators create shipments).

![Operator dashboard](docs/screenshots/05-dashboard-operator.png)

**Customer**: only the customer's own shipments (note the subtitle "Pengiriman Anda" = "Your shipments"), read-only.

![Customer dashboard](docs/screenshots/06-dashboard-customer.png)

### Operations and administration

| Shipment list (operator) | Carriers (administrator) |
|---|---|
| ![Shipments](docs/screenshots/07-shipments-operator.png) | ![Carriers](docs/screenshots/08-carriers-admin.png) |

| Locations with map picker (administrator) | Notifications |
|---|---|
| ![Locations](docs/screenshots/09-locations-admin.png) | ![Notifications](docs/screenshots/10-notifications-admin.png) |

**Audit log (administrator)**: who did what, to which record, with old and new values.

![Audit log](docs/screenshots/11-audit-log-admin.png)

**Automated tests**: 179 tests, 5117 assertions, all passing.

![Test results](docs/screenshots/12-test-results.png)

## Features

| Area | What is implemented |
|---|---|
| **Shipment lifecycle** | `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`, plus `CANCELLED` before pickup. Transitions are validated in `ShipmentService`; invalid ones return **422**. |
| **Shipment data** | Auto number `CT-YYYY-NNNNN`, customer, carrier, origin, destination, transport mode, cargo type, weight, volume, items, expected departure/arrival, ETA, status. |
| **Tracking** | Append-only events (status, time, location, coordinates, description, creator). Chronological timeline; the current position is the newest event with coordinates. |
| **ETA and delay** | Deterministic rules in `EtaService`: ETA later than the expected arrival means *delayed*. Severity `LOW ≤ 6 h`, `MEDIUM ≤ 24 h`, `HIGH > 24 h`; alert threshold 12 h. The reason and the values used are shown to the user. |
| **Exceptions** | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`, with severity and a `OPEN → INVESTIGATING → RESOLVED` workflow and a resolution-time KPI. |
| **Live map** | Leaflet + OpenStreetMap: origin, destination, tracking points, curved route arcs, a world view of all active shipments, a transport-mode filter and several map styles. |
| **Dashboard** | Total, in transit, delivered, delayed and open exceptions; by status, carrier and mode; on-time, delay and exception rates; average delay and resolution time. |
| **Search and filter** | Number/customer search, status, carrier, origin, destination, mode, date range, delay state, whitelisted sorting and server-side pagination. |
| **Notifications** | In-app notifications for status changes, delay alerts and exceptions, with an unread badge and All / Unread / Read tabs. Optional e-mail copy (`NOTIFY_BY_EMAIL=true`). |
| **Shipment requests** | A customer sends a request and picks an operator; the operator marks it in process, accepts it (which creates the shipment) or rejects it with a reason. |
| **Audit log** | Who, action, entity, old → new values, IP address and time (administrator only). |
| **External APIs** | **Nominatim** geocoding / reverse geocoding and **Open-Meteo** weather at the last known position, with timeouts and friendly error handling (HTTP 503). |
| **Location picker** | Click the map or search a place; name, city, country and type are filled in through Nominatim. |
| **Export** | CSV export of the filtered shipment list, scoped by role and safe against spreadsheet formula injection. |
| **Scheduler** | `php artisan shipments:refresh-delays` runs hourly and re-evaluates every active shipment. |
| **Account** | Profile page for every role: name, e-mail, company, password and personal API tokens. |
| **Languages** | English, Indonesian, Chinese, Japanese, Korean, Spanish, French, German, Portuguese and Arabic (right-to-left). The REST API always answers in English. |

## Roles and permissions

| Action | Administrator | Operator | Customer |
|---|:---:|:---:|:---:|
| View shipments | all | all | own only |
| Create shipment | – | ✔ | – (sends a request) |
| Update shipment, add tracking, manage exceptions | all | assigned or created by them | – |
| Delete shipment | ✔ | – | – |
| Carriers and locations | read and write | read | – |
| Users, delay rule (read-only view), audit log | ✔ | – | – |
| Dashboard | all data | all data | own data |

Accounts: customers register and are active immediately; operators register with their region and **wait for
administrator approval**; administrators are created with `php artisan cargotrace:make-admin`.
All rules are enforced on the server (middleware, policies and form requests), not only in the UI.

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+, Laravel 12, Eloquent ORM, Laravel Sanctum |
| Frontend | Blade, Tailwind CSS (CDN), vanilla JavaScript with Fetch, Leaflet, Chart.js |
| Database | MySQL 8 (SQLite in memory for the tests) |
| External APIs | OpenStreetMap Nominatim, Open-Meteo (no API key needed) |
| Quality | PHPUnit 11, GitHub Actions |
| Delivery | Docker / Docker Compose |

No Node.js or npm build step is required.

## Quick start

> A detailed step-by-step guide in Bahasa Indonesia (XAMPP, Laragon, Docker and shared hosting) is in
> **[MANUAL_INSTALASI.md](MANUAL_INSTALASI.md)**.

**Requirements:** PHP 8.2+ (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`),
Composer 2, MySQL 8+ and Git. The browser needs internet access for the CDN assets and map tiles.

```bash
# 1. Get the code and install dependencies
git clone https://github.com/syfazahraini/cargo-trace-syfa.git
cd cargo-trace-syfa
composer install

# 2. Configure the environment
cp .env.example .env            # Windows: copy .env.example .env
php artisan key:generate

# 3. Create an empty MySQL database named "cargotrace" and check DB_* in .env

# 4. Create the tables
php artisan migrate

# 5. Create your administrator (or load the demo data, see below)
php artisan cargotrace:make-admin you@example.com

# 6. Run
php artisan serve
```

Open <http://localhost:8000>. Set a real contact e-mail in `GEOCODING_USER_AGENT` (required by the Nominatim usage policy).

**Docker alternative:** `docker compose up --build`, then open <http://localhost:8080> and run
`docker compose exec app php artisan cargotrace:make-admin you@example.com`.

## Demo accounts

The application starts **clean**, without demo data. To load synthetic demo data (3 roles, carriers, locations and
about 36 shipments):

```bash
php artisan db:seed --class=DemoSeeder
```

| Role | E-mail | Password |
|---|---|---|
| Administrator | `admin@cargotrace.test` | `password` |
| Operator | `operator1@cargotrace.test` (also `operator2@…`) | `password` |
| Customer | `customer1@cargotrace.test` (also `customer2@…` to `customer4@…`) | `password` |

The password can be changed with `DEMO_PASSWORD` in `.env`; `SHOW_DEMO_ACCOUNTS=true` lists these accounts on the
login page. Never run the demo seeder on a real production system.

## Configuration

All settings live in `.env` (see [`.env.example`](.env.example)). The most important ones:

| Variable | Default | Purpose |
|---|---|---|
| `APP_ENV`, `APP_DEBUG` | `local`, `true` | Use `production` and `false` when deployed |
| `APP_URL` | `http://localhost:8000` | Public URL of the application |
| `DB_*` | MySQL on `127.0.0.1` | Database connection |
| `GEOCODING_USER_AGENT` | placeholder | **Replace with a real contact e-mail** (Nominatim policy) |
| `DELAY_LOW_MAX_HOURS` | `6` | Upper bound of the LOW severity band |
| `DELAY_MEDIUM_MAX_HOURS` | `24` | Upper bound of the MEDIUM severity band (above is HIGH) |
| `DELAY_THRESHOLD_HOURS` | `12` | Delay (hours) that raises an alert notification |
| `DELAY_AUTO_OVERDUE` | `false` | Treat overdue, undelivered shipments as delayed |
| `NOTIFY_BY_EMAIL` | `false` | Also send every notification by e-mail |
| `SEED_DEMO`, `DEMO_PASSWORD`, `SHOW_DEMO_ACCOUNTS` | `false`, `password`, `false` | Demo data options |

The delay rules are read-only inside the app (**Administrator → Aturan keterlambatan**). After editing them run
`php artisan config:clear`.

## REST API

Base URL `/api`. Authenticate with `POST /api/login`, then send `Authorization: Bearer <token>` and
`Accept: application/json`. Success codes are 200/201/204; errors are 401, 403, 404 and 422 in a consistent JSON
format without stack traces. Full list in [`docs/API.md`](docs/API.md). To try it, import
[`postman/CargoTrace.postman_collection.json`](postman/CargoTrace.postman_collection.json) into Postman and run
**Auth → Login (admin)** first; it stores the token automatically.

## Testing

Tests use an in-memory SQLite database (MySQL is not touched) and fake the external APIs with `Http::fake()`, so no
internet connection is needed.

```bash
php artisan test                                   # whole suite (or: composer test)
php artisan test tests/Feature/TrackingApiTest.php # one file
php artisan test --filter=test_events_must_be_in_chronological_order
```

Result: **179 tests, 5117 assertions, all passing**. The same suite runs on every push in GitHub Actions.
Coverage: authentication, authorization, lifecycle, tracking rules, ETA rules, exceptions, external APIs, dashboard,
locales and pages. More in [`docs/TESTING.md`](docs/TESTING.md).

## Architecture

```text
Routes / Middleware (auth, role)  →  Controller  →  Form Request (validation + authorize)
                                          │
                                          ▼
                                    Service layer  →  Eloquent models  →  MySQL
   ShipmentService · TrackingService · EtaService · ExceptionService · DashboardService
   AuditService · NotificationService · GeocodingService · WeatherService
```

Controllers stay thin; all business rules (lifecycle, ETA, exceptions, audit, notifications) live in
`app/Services`. The Blade web pages and the REST API share the same services, requests and policies.

### Documentation

| Document | Content |
|---|---|
| [`MANUAL_INSTALASI.md`](MANUAL_INSTALASI.md) | Installation guide in Bahasa Indonesia |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Layers, services, authorization matrix, business rules |
| [`docs/API.md`](docs/API.md) | REST endpoints, error format, examples |
| [`docs/ERD.md`](docs/ERD.md) | Entity relationship diagram |
| [`docs/DATA_DICTIONARY.md`](docs/DATA_DICTIONARY.md) | Tables and columns |
| [`docs/TESTING.md`](docs/TESTING.md) | Automated tests, Postman checks, manual checklist, demo script |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Environment variables and deployment steps |
| [`docs/ATTRIBUTION.md`](docs/ATTRIBUTION.md) | AI assistance, libraries, APIs and tools |

## Deployment

In short: set `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL` and the database variables; run
`composer install --no-dev -o` and `php artisan migrate --force`; point the web root to `public/`; use HTTPS and add
the scheduler to cron. A `Dockerfile` and `docker-compose.yml` are included. Full guide:
[`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) and section F of [`MANUAL_INSTALASI.md`](MANUAL_INSTALASI.md).

## Security

Hashed passwords, CSRF protection, XSS-safe Blade escaping, mass-assignment protection (status, delay fields and
`created_by` are not fillable), validation in form requests, server-side authorization on every route and endpoint,
a whitelist for sorting, rate-limited login and registration, API errors without stack traces, and secrets kept out
of Git (`.env` is ignored; only `.env.example` is committed).

## Known limitations and future work

**Limitations**

* Seeded positions are linear interpolations between origin and destination, not real shipping lanes.
* No real carrier, port or customs integrations, payments, GPS streaming or AI/ML (out of scope by design).
* Weather is informational only and is never used to calculate delays.
* E-mail notifications are optional; with `MAIL_MAILER=log` they only appear in `storage/logs`.
* Tailwind is loaded from its CDN script, which is fine for a demo but should be compiled for production.
* The public Nominatim server allows about one request per second; do not bulk geocode.
* Notification and audit texts are stored in the language that was active when they were created.

**Future work**

* Compile Tailwind with a build step; add caching and queues.
* Real carrier tracking integrations (webhooks) and shipping-lane routing.
* End-to-end browser tests and per-user API rate limits.
* Per-organisation customers, file attachments on exceptions and PDF export.

## AI assistance and attribution

This project was developed with the help of **Claude (Anthropic)** as the only AI assistant. Claude helped write and
extend the code, tests, translations and documentation from the course brief and the author's instructions; the
author ran, tested and deployed the application and can explain the code. No AI or machine-learning feature runs
inside the application. The full list of tools, libraries and APIs is in [`docs/ATTRIBUTION.md`](docs/ATTRIBUTION.md).

Map data © [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors; weather by
[Open-Meteo](https://open-meteo.com/).

## Author and license

Created by **Syfa Zahraini**, [@syfazahraini](https://github.com/syfazahraini).
Released under the MIT License, see [`LICENSE`](LICENSE).
