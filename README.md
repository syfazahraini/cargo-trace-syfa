# CargoTrace — Global Shipment Visibility & Tracking Platform
https://cargotracesyfazahraini.ct.ws

Web Programming 2 (UAS) final project. CargoTrace tracks cargo across **sea, air and land**: shipment lifecycle,
tracking timeline, ETA & delay rules, exception management, a world map (Leaflet + OpenStreetMap), role-based
access, in-app notifications, an audit log, a REST API (Laravel Sanctum) and two external APIs.

> **Author:** Syfa · **Stack:** PHP 8.2+ · Laravel 12 · Blade · Tailwind CSS (CDN) · Vanilla JS + Fetch · MySQL 8 · Eloquent · Sanctum · Leaflet · Chart.js · PHPUnit

## 1. Features

| Area | What is implemented |
|---|---|
| Roles | **Administrator**, **Logistics Operator**, **Customer**, all authorized on the server (middleware + policies + form requests). Division of work: the **operator** creates and updates shipments, adds tracking events and manages exceptions; the **administrator** monitors everything (dashboard, all shipments, audit log), manages users, configuration, carriers and locations, and can correct or delete a shipment when something goes wrong (admins do not create shipments); the **customer** only sees their own shipments |
| Shipment lifecycle | `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (+ `CANCELLED` before pickup). Transitions are validated in `ShipmentService`; invalid ones return **422** |
| Shipment data | Number (auto `CT-YYYY-NNNNN`), customer, carrier, origin, destination, transport mode (sea/air/land), cargo type, weight, volume, items, expected departure/arrival, ETA, status |
| Tracking | Append-only events (status, time, location, lat/long, description, creator). Chronological timeline, exception events highlighted, current location |
| ETA / delay | Deterministic rules in `EtaService`: ETA later than expected arrival ⇒ delayed. `LOW ≤ 6 h`, `MEDIUM ≤ 24 h`, `HIGH > 24 h`, group alert threshold (default 12 h). Fixed by the system: values come from `.env` / `config/cargotrace.php` (group scenario) and nobody can change them in the app; **Admin → Delay rule** shows them read-only |
| Exceptions | `CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE`; status `OPEN → INVESTIGATING → RESOLVED`; detected/resolved timestamps; resolution time KPI |
| Map | Leaflet + OpenStreetMap (with attribution): origin, destination, tracking points, popups, world view with all active shipments, mode filter |
| External APIs | **Nominatim** geocoding (find coordinates for a location) and **Open-Meteo** weather at the last known position. Timeouts / errors / empty results handled (HTTP 503 + friendly message) |
| Dashboard | Total, in transit, delivered, delayed, open exceptions, by status, by carrier, by mode, delay rate, exception rate, on-time rate, avg delay, avg resolution time. All from the database, scoped by role |
| Search & filter | Number/customer search, status, carrier, origin, destination, mode, date range, delay state, sorting (whitelisted), server-side pagination |
| Notifications | In-app: status changes, delays (and alerts over the threshold), exceptions. Unread badge, mark read. Optional e-mail copy (`NOTIFY_BY_EMAIL=true`) |
| Account | **Profile** page for every role: edit name/e-mail/company, change password, create/revoke personal API tokens. Admin can edit a user's details and reset a password |
| Exceptions page | Staff see all exceptions, **customers see the exceptions of their own shipments**; filter by status, severity, type, shipment number |
| Export | **Export CSV** of the (filtered) shipment list, scoped by role, formula-injection safe |
| Scheduler | `php artisan shipments:refresh-delays` (hourly) re-evaluates active shipments; optional rule *count overdue shipments as delayed* (`DELAY_AUTO_OVERDUE`, default off) |
| Audit log | Who / action / entity / old → new values / IP / time. Admin only |
| REST API | Sanctum bearer tokens, JSON resources, consistent errors (401/403/404/422), pagination, Postman collection |
| Security | Hashed passwords, CSRF, XSS-safe Blade escaping, mass-assignment protection, validation everywhere, sort whitelist, rate limited login/register, no stack traces in API errors, `.env` ignored by Git |
| Location picker | Locations page: click on the map (or search a place) to drop a draggable pin; name, city, country and type are filled in automatically through OpenStreetMap Nominatim (search + reverse geocoding, `GET /api/geocode/reverse`). All saved locations are shown on the map |
| Shipment form | Cargo type is a dropdown (13 types); item rows have labelled columns (description, quantity, weight per item) |
| Landing page | Public home page (`/`): language picker, **Log in ▾** (as Administrator / Operator / Customer) and **Register ▾** (as Customer / Operator) menus, an animated sample map, what the app is for and what each role can do. Login checks that the account matches the chosen role; operator sign-ups stay inactive until an administrator approves them (Users page); administrators cannot self-register |
| Clean start | No demo data by default. First admin: `php artisan cargotrace:make-admin you@gmail.com`. Demo accounts (`admin@cargotrace.test` ... password `password`) only exist after `php artisan db:seed --class=DemoSeeder` and are shown on the login page only when `SHOW_DEMO_ACCOUNTS=true` |
| Shipment requests | A customer sends a request and picks an operator (operators of the customer's own region are listed first, shown as *Name — Region*). The request arrives as a **notification** for that operator, who answers with **Reply**: *In process*, *Accept and create shipment* (the form is pre-filled) or *Reject* (with a reason); the customer is notified of every answer |
| Notifications | Tabs **All / Unread / Read**; every notification stays openable after it was read; a ● / ✓ symbol shows unread / read |
| Languages | **10 languages**: English, Indonesia, 中文, 日本語, 한국어, Español, Français, Deutsch, Português and العربية (right-to-left). Switch with the language dropdown in the sidebar or on the login page; the choice is remembered in a cookie. Translations live in `lang/<code>.json` and `lang/<code>/enum.php` |
| Theme | Yellow → light green → dark green gradient theme (sidebar, cards, KPI tiles, coloured tables) in `resources/views/partials/theme.blade.php` |
| Map | Two-finger touchpad swipe moves the map, pinch / Ctrl + scroll zooms; 7 map styles (colourful, emerald theme, light, dark, OpenStreetMap, terrain, satellite); curved route arcs |
| Map | Draggable/zoomable world map with a layer switcher (colorful street map, OpenStreetMap, terrain, satellite) |
| Tests | 177 test cases, 5103 assertions (unit + feature) incl. auth, authorization, lifecycle, tracking rules, ETA rules, exceptions, external APIs (faked), dashboard, pages |

## 2. Requirements

* PHP **8.2+** (extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`; for tests also `pdo_sqlite`)
* Composer 2
* MySQL 8+ (XAMPP / Laragon / Docker all work)
* Internet access in the browser (Tailwind, Leaflet, Chart.js and map tiles are loaded from CDNs)

No Node.js / npm build step is required.

## 3. Installation

```bash
# 1) install PHP dependencies
composer install

# 2) environment
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate

# 3) create an empty MySQL database called "cargotrace", then set DB_* in .env if needed
#    (default: root user, empty password, 127.0.0.1:3306)

# 4) tables (the application starts CLEAN: no demo users, carriers or shipments)
php artisan migrate

# 5) create the first administrator (your own e-mail), then run
php artisan cargotrace:make-admin you@gmail.com
php artisan serve
```

Open <http://localhost:8000>. Everyone else registers on the site:
**customers** are active immediately, **operators** register with their region/city and wait until an administrator
approves them (**Users** page, tick *Active*). The administrator then adds **carriers** and **locations**
(the location picker works with a click on the map), the operators create shipments, and customers follow their own
shipments or send a **shipment request** to the operator of their region.

### Optional demo data (password: `password`)

```bash
php artisan db:seed --class=DemoSeeder      # synthetic data for the course demo / development only
```

| Role | Email |
|---|---|
| Administrator | `admin@cargotrace.test` |
| Operator | `operator1@cargotrace.test`, `operator2@cargotrace.test` |
| Customer | `customer1@cargotrace.test` … `customer4@cargotrace.test` |

> Change these passwords before any real deployment. The seeded data is synthetic.

Set a real contact e-mail in `GEOCODING_USER_AGENT` (required by the Nominatim usage policy).

### Reset the database

```bash
php artisan migrate:fresh      # empty again (add --seed only if you want the demo data: DemoSeeder)
```

## 4. Running the tests

Tests use an in-memory SQLite database (see `phpunit.xml`), so MySQL is not touched.

```bash
php artisan test
# or
composer test
# a single file / test
php artisan test tests/Feature/TrackingApiTest.php
php artisan test --filter=test_events_must_be_in_chronological_order
```

External APIs are faked with `Http::fake()`, so tests never hit the internet.

## 5. Architecture (short)

```
Routes / Middleware (auth, role)  →  Controller  →  Form Request (validation + authorize)
                                        │
                                        ▼
                                   Service layer  →  Eloquent models  →  MySQL
   ShipmentService · TrackingService · EtaService · ExceptionService · DashboardService
   AuditService · NotificationService · GeocodingService · WeatherService
```

Controllers stay thin; business rules (lifecycle, ETA, exceptions, audit, notifications) live in `app/Services`.
Web pages (Blade) and the REST API share the same services, requests and policies.
See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md), [`docs/ERD.md`](docs/ERD.md), [`docs/DATA_DICTIONARY.md`](docs/DATA_DICTIONARY.md).

## 6. REST API

Base URL `http://localhost:8000/api`. Authenticate with `POST /api/login`, then send `Authorization: Bearer <token>`
and `Accept: application/json`. Full endpoint list: [`docs/API.md`](docs/API.md). Import
[`postman/CargoTrace.postman_collection.json`](postman/CargoTrace.postman_collection.json) into Postman
(run **Auth → Login (admin)** first; it stores the token).

## 7. Group scenario / configuration

Delay rules can be adapted per group without code changes:

```
DELAY_LOW_MAX_HOURS=6
DELAY_MEDIUM_MAX_HOURS=24
DELAY_THRESHOLD_HOURS=12
```

then run `php artisan config:clear`. The rules are read-only in the app (**Admin → Delay rule**), so nobody can change them by accident.
Routes, carriers and locations are editable in the app (**Carriers**, **Locations**).

## 7b. Languages

The UI supports 10 languages (`config/cargotrace.php` → `locales`): `en` (default, `APP_LOCALE=en`), `id`, `zh`, `ja`, `ko`, `es`,
`fr`, `de`, `pt` and `ar` (right-to-left). Each language has `lang/<code>.json` (UI texts, English text is the key) and
`lang/<code>/enum.php` (status / type labels). To add a language: copy `lang/id.json` and `lang/id/enum.php`, translate the
values (keep the `:placeholders`), add the code to `locales` and `locale_names`. `MultiLanguageTest` checks that every file has
all keys and the same placeholders.
Notification and audit texts are stored in the language that was active when they were created.
The REST API always answers in English.

## 8. Known limitations

* Seeded positions are linear interpolations between origin and destination (not real shipping lanes).
* No real carrier/port integrations, payments, GPS streaming or AI/ML (out of scope by design).
* Weather is informational only; it is never used to calculate delays.
* E-mail notifications are optional and off by default (`NOTIFY_BY_EMAIL`); with `MAIL_MAILER=log` they only appear in `storage/logs`.
* The UI loads Tailwind through its CDN script (fine for development/demo; for production compile Tailwind).
* The Nominatim public server has a strict usage policy (about 1 request per second); do not bulk geocode.
* Docker: `docker compose up --build` then open http://localhost:8080 (see section 8b).

## 8b. Docker and the scheduler

```bash
docker compose up --build      # app on http://localhost:8080, MySQL 8 inside, starts clean
docker compose exec app php artisan cargotrace:make-admin you@gmail.com
```

The container also runs `php artisan schedule:run` every minute. Without Docker, add this cron entry on the server
(or run `php artisan schedule:work` in a terminal while developing):

```
* * * * * cd /path/to/cargotrace && php artisan schedule:run >> /dev/null 2>&1
```

## 9. Deployment notes

Set `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL`, run `composer install --no-dev -o`,
`php artisan migrate --force`, `php artisan config:cache route:cache view:cache`, point the web root to `public/`,
and use HTTPS. Do not run the demo seeder in production.

## 10. Attribution

See [`docs/ATTRIBUTION.md`](docs/ATTRIBUTION.md) for libraries, APIs and any external/AI-assisted code.

## 10. AI assistance disclosure

This project was developed with the help of **Claude (Anthropic)** as the **only** AI assistant; no other AI tool was used.
Claude wrote and extended the code, tests, translations and documentation from the course brief and the student's
instructions (roles, features and design choices); the student ran and tested the application. External libraries, map
tiles and APIs are listed in `docs/ATTRIBUTION.md`.
