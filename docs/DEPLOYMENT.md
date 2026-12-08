# Deployment guide

CargoTrace is a standard Laravel 12 application (PHP 8.2+, MySQL 8). It can run on any host that can run PHP and MySQL, or from the included `Dockerfile`.

## 1. Environment variables

Never commit real values. Set them in the hosting dashboard (or in `.env` on a server).

| Variable | Example | Notes |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | Must be `false` in production |
| `APP_KEY` | `base64:...` | Generate with `php artisan key:generate --show` |
| `APP_URL` | `https://your-app.example.com` | The public URL |
| `APP_TIMEZONE` | `Asia/Jakarta` | |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | | Values from the managed MySQL database |
| `SESSION_DRIVER`, `CACHE_STORE` | `file` | |
| `GEOCODING_USER_AGENT` | `"CargoTrace/1.0 (you@example.com)"` | Use a real contact address (Nominatim policy) |
| `DELAY_LOW_MAX_HOURS`, `DELAY_MEDIUM_MAX_HOURS`, `DELAY_THRESHOLD_HOURS` | `6`, `24`, `12` | Delay rules (group scenario) |
| `SEED_DEMO`, `DEMO_PASSWORD`, `SHOW_DEMO_ACCOUNTS` | `false`, `password`, `false` | Optional demo data, see below |

No API key is needed: Nominatim and Open-Meteo are used without keys. `WEATHER_API_KEY` is optional and stays empty.

## 2. Deploy from the Dockerfile

```bash
docker build -t cargotrace .
```

The container entrypoint creates `APP_KEY` if it is missing, runs `php artisan migrate --force`, starts the Laravel scheduler and serves the app on port 80. Local test run with MySQL: `docker compose up --build` (http://localhost:8080).

## 3. Deploy on a PHP server / VPS

```bash
git clone https://github.com/syfazahraini/cargo-trace-syfa.git
cd cargo-trace-syfa
composer install --no-dev --optimize-autoloader
cp .env.example .env            # then edit the variables above
php artisan key:generate
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Point the web root to the `public/` directory, enable HTTPS and make `storage/` and `bootstrap/cache/` writable. Add the scheduler to cron:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

## 4. First data after deployment

Create the first administrator (the application starts clean):

```bash
php artisan cargotrace:make-admin you@example.com
```

Optional synthetic demo data (3 roles, carriers, locations and about 36 shipments):

```bash
php artisan db:seed --class=DemoSeeder
```

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@cargotrace.test` | `DEMO_PASSWORD` (default `password`) |
| Operator | `operator1@cargotrace.test` | same |
| Customer | `customer1@cargotrace.test` | same |

Do not run the demo seeder on a real production system, and change `DEMO_PASSWORD` if the site stays online after grading.

## 5. Health check and troubleshooting

* `GET /up` returns 200 when the app boots.
* Check `storage/logs/laravel.log` for errors.
* After changing `.env` values run `php artisan config:clear`.
* A map without tiles usually means the browser has no internet access to the tile servers.
