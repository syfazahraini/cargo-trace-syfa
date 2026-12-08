# Testing guide

## 1. Automated tests

```bash
php artisan test
```

| File | What it proves |
|---|---|
| `Unit/ShipmentStatusTest` | allowed / forbidden lifecycle transitions |
| `Unit/EtaServiceTest` | delay + severity boundaries (6 h, 24 h), group threshold, configurable settings, delivered/cancelled handling |
| `Feature/AuthTest` | register, login valid/invalid, inactive user, no token = 401, logout revokes token, web login/redirects |
| `Feature/ShipmentApiTest` | CRUD, validation 422, mass-assignment protection, role/ownership rules, filters, sorting whitelist, pagination, JSON 404 |
| `Feature/TrackingApiTest` | event rules (order, future, terminal status, invalid transitions), append-only history, current location, ETA → delay + notifications |
| `Feature/ExceptionApiTest` | exception creation, workflow, no reopening, role limits |
| `Feature/ExternalApiTest` | geocoding + weather: success, empty, HTTP error, timeout, authorization (all faked) |
| `Feature/AdminAndAccessTest` | admin-only areas, settings, users, audit, notifications ownership |
| `Feature/DashboardAndPagesTest` | KPIs from the database, customer scoping, every page renders, web flows |

## 2. Manual API checks (Postman)

1. Import `postman/CargoTrace.postman_collection.json`, run `php artisan migrate:fresh`, `php artisan db:seed --class=DemoSeeder`, `php artisan serve`.
2. Run folder **1. Auth** → "Login (admin)" (token is saved automatically).
3. Run the folders in order (2 → 8). Each request has a status assertion in its *Tests* tab.
4. Switch the token with "Login (customer)" and re-run **Shipments → List**: only that customer's shipments appear; creating one must return 403.

## 3. Manual UI checklist

| # | Step | Expected |
|---|---|---|
| 1 | Open `/` while logged out | Public landing page with Log in / Register menus; `/dashboard` redirects to the login page |
| 2 | Log in with a wrong password | Error, still logged out |
| 3 | Log in as admin | Dashboard with KPI cards, world map, charts |
| 4 | Click map markers, change the Sea/Air/Land filter | Popups; routes filtered by mode |
| 5 | Shipments → filter by status / carrier / date / delay, sort, change page | Results change, pagination keeps filters |
| 6 | New shipment (blank form) | Validation errors shown; arrival before departure rejected |
| 7 | Create a valid shipment | Detail page, status CREATED, first timeline event |
| 8 | Update status: try DELIVERED from CREATED | Rejected; only BOOKED/CANCELLED offered |
| 9 | Add event BOOKED → PICKED_UP → IN_TRANSIT with coordinates | Status follows; map shows tracking points |
| 10 | Add an event earlier than the previous one | Rejected (time order) |
| 11 | Add event with a new estimated arrival 30 h after expected | Shipment becomes delayed (HIGH), notifications appear |
| 12 | Report an exception, then INVESTIGATING → RESOLVED | Timeline shows the red exception event; resolved time stored |
| 13 | Weather button on a shipment | Weather or a friendly error (try with Wi-Fi off) |
| 14 | Locations → type a name + country → "Find coordinates" | Results list fills latitude/longitude |
| 15 | Admin → Delay rule | Shows the LOW / MEDIUM / alert values read-only (they come from `.env`; change them there and run `php artisan config:clear`) |
| 16 | Audit Log | Entries for the actions above (who, what, old → new) |
| 17 | Log in as customer1 | Only their shipments; `/carriers`, `/admin/users` return 403; another customer's shipment URL returns 403 |
| 18 | Notifications | Unread badge; "Mark all as read" works |
| 19 | Shrink the browser window / phone | Layout stays usable, tables scroll horizontally |

## 4. Demo script for the interview

1. Show the dashboard and map. 2. Create a shipment as operator. 3. Add tracking events. 4. Push the ETA later → delay + notification.
5. Report and resolve an exception. 6. Show the same shipment as the customer. 7. Call the API in Postman.
8. Be ready to change a rule live: change `DELAY_LOW_MAX_HOURS` / `DELAY_MEDIUM_MAX_HOURS` / `DELAY_THRESHOLD_HOURS` in `.env` (then `php artisan config:clear`) or edit `EtaService::severityFor()`, then run `php artisan test --filter=EtaServiceTest`.
