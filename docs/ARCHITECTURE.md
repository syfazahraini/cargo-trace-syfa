# Architecture

```mermaid
flowchart LR
    Browser[Browser: Blade + Tailwind + Fetch + Leaflet + Chart.js] -->|HTTP session| Web[routes/web.php]
    Postman[Postman / API client] -->|Bearer <redacted>| Api[routes/api.php]
    Web --> MW[Middleware: auth, role]
    Api --> MW2[Middleware: auth:sanctum, role, throttle]
    MW --> C[Controllers]
    MW2 --> C
    C --> FR[Form Requests: validation + authorize]
    C --> P[Policies]
    C --> S[Service layer]
    S --> M[Eloquent models]
    M --> DB[(MySQL)]
    S --> X1[Nominatim geocoding]
    S --> X2[Open-Meteo weather]
```

## Layers

| Layer | Responsibility | Files |
|---|---|---|
| Routes / middleware | Entry points, authentication, role gates, throttling | `routes/*.php`, `app/Http/Middleware/RoleMiddleware.php` |
| Form requests | Input validation + request-level authorization | `app/Http/Requests` |
| Policies | Object-level rules (who can view/update/delete a shipment) | `app/Policies/ShipmentPolicy.php` |
| Controllers | Thin glue between HTTP and services | `app/Http/Controllers/{Api,Web}` |
| Services | **All business rules** | `app/Services` |
| Models / enums | Persistence, relationships, casts, state machines | `app/Models`, `app/Enums` |
| Resources | Stable JSON shape for the API | `app/Http/Resources` |

## Services

| Service | Role |
|---|---|
| `ShipmentService` | create/update/delete, lifecycle transitions, search & sorting whitelist, delay refresh |
| `TrackingService` | append tracking events, chronological and status validation, ETA updates |
| `EtaService` | deterministic delay and severity evaluation |
| `DelaySettings` | delay thresholds (LOW / MEDIUM / alert) read from `config/cargotrace.php` (values from `.env`); read-only in the app |
| `ExceptionService` | report / update exceptions (workflow, timeline entry, notifications) |
| `DashboardService` | KPIs, charts and map data scoped to the user |
| `NotificationService`, `AuditService` | in-app notifications and audit trail |
| `GeocodingService`, `WeatherService` | external APIs with timeout and error handling |

## Authorization matrix

| Action | Admin | Operator | Customer |
|---|---|---|---|
| View shipments | all | all | own only |
| Create shipment | no (monitors; can correct or delete) | yes | no |
| Update shipment / add tracking / exceptions | all | assigned or created by them | no |
| Delete shipment | yes | no | no |
| Carriers / locations: read | yes | yes | no |
| Carriers / locations: write, users, delay rule (read-only view), audit log | yes | no | no |
| Dashboard | all data | all data | own data |

Administrators monitor all shipments and can correct or delete them, but cannot create shipments — only operators create shipments. This is enforced by `ShipmentPolicy::create()` (operator-only), which also hides the “+ New shipment” button and blocks `GET /shipments/create` and the API create endpoint for admins.

## Business rules at a glance

1. Status lifecycle is a state machine in `App\Enums\ShipmentStatus`; `ShipmentService::changeStatus` rejects invalid moves (422).
2. Tracking events are never edited; new events must not be earlier than the latest event, not in the future, and not added after DELIVERED/CANCELLED.
3. Delay = estimated (or actual) arrival later than expected arrival. Severity bands and the group alert threshold come from `DelaySettings`.
4. Every state change writes an audit log row and, where relevant, notifies the customer, operator and admins.
