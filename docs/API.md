# REST API

Base URL: `http://localhost:8000/api` · Format: JSON · Auth: `Authorization: Bearer <token>` · Always send `Accept: application/json`.

## Error format

| Status | Body |
|---|---|
| 401 | `{"message": "Unauthenticated."}` |
| 403 | `{"message": "This action is unauthorized."}` |
| 404 | `{"message": "Resource not found."}` |
| 422 | `{"message": "...", "errors": {"field": ["..."]}}` |
| 429 | rate limit (login/register: 20 per minute) |
| 503 | external service (geocoding/weather) unavailable: `{"message": "..."}` |
| 500 | `{"message": "Server error."}` (no stack trace) |

## Endpoints

| Method | Path | Roles | Description |
|---|---|---|---|
| POST | `/register` | public | Create a **customer** account, returns `token` (201) |
| POST | `/login` | public | Returns `user` + `token`; 401 on bad credentials |
| POST | `/logout` | any | Revokes the current token |
| GET | `/user` | any | Current user |
| GET | `/dashboard` | any | KPIs, charts, map points (scoped to the user) |
| GET | `/shipments` | any | Paginated list. Query: `q, status, carrier_id, origin_id, destination_id, transport_mode, date_from, date_to, delay=delayed\|on_time, sort, direction, per_page, page` |
| POST | `/shipments` | operator | Create (201). Status always starts at `CREATED`. Administrators monitor and cannot create (403) |
| GET | `/shipments/{id}` | owner customer, staff | Detail incl. `current_location` and `delay_evaluation` |
| PUT/PATCH | `/shipments/{id}` | admin, assigned/creating operator | Update; `status` moves along the lifecycle only |
| DELETE | `/shipments/{id}` | admin | Delete (204) |
| GET | `/shipments/{id}/tracking` | owner customer, staff | Chronological timeline |
| POST | `/shipments/{id}/tracking` | admin, assigned operator | Add event (201) |
| GET | `/shipments/{id}/exceptions` | owner customer, staff | List exceptions |
| POST | `/shipments/{id}/exceptions` | admin, assigned operator | Report exception (201) |
| PATCH | `/exceptions/{id}` | admin, assigned operator | Update status / severity / note |
| GET | `/shipments/{id}/weather` | owner customer, staff | Open-Meteo weather at last known position |
| GET | `/carriers` | admin, operator | List carriers |
| POST | `/carriers` | admin | Create carrier (201) |
| GET | `/locations` | admin, operator | List locations |
| POST | `/locations` | admin | Create location (201) |
| GET | `/geocode?q=` | admin, operator | Nominatim geocoding; each result also has `short_name`, `city`, `country` and a guessed `type` (PORT/AIRPORT/WAREHOUSE/CITY) |
| GET | `/geocode/reverse?lat=&lng=` | admin, operator | What is at this point? Same fields as above (`data` is `null` when nothing is found). 422 for invalid coordinates, 503 when Nominatim fails or times out |
| GET | `/notifications` | any | Own notifications + unread count |
| PATCH | `/notifications/{id}/read` | owner | Mark as read |

## Examples

```http
POST /api/login
{"email": "admin@cargotrace.test", "password": "password"}
→ 200 {"user": {...}, "token": "1|abc..."}
```

```http
POST /api/shipments
{
  "customer_id": 4, "carrier_id": 1, "origin_id": 1, "destination_id": 6,
  "transport_mode": "SEA", "cargo_type": "Electronics", "weight_kg": 1500,
  "expected_departure_at": "2026-12-01 08:00:00", "expected_arrival_at": "2026-12-29 08:00:00",
  "items": [{"description": "Laptops", "quantity": 20}]
}
→ 201 {"data": {"id": 37, "shipment_number": "CT-2026-04821", "status": "CREATED", ...}}
```

```http
POST /api/shipments/37/tracking
{"event_type": "BOOKED", "occurred_at": "2026-11-10 09:00:00"}
→ 201   (status moves CREATED → BOOKED)

POST /api/shipments/37/tracking
{"event_type": "DELIVERED", "occurred_at": "2026-11-10 10:00:00"}
→ 422 {"message": "Invalid status transition: Booked to Delivered. Allowed next status: Picked up, Cancelled.", "errors": {"status": [...]}}
```

Date/time strings without a timezone are interpreted in the app timezone (`APP_TIMEZONE`, default `Asia/Jakarta`).
