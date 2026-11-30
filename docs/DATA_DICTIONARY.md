# Data dictionary

| Table | Column | Type | Notes |
|---|---|---|---|
| users | id, name, email (unique), password (hashed), role, company, region, is_active | | role: `admin`, `operator`, `customer` |
| carriers | name (unique), code (unique), mode, contact_email, is_active | | mode: SEA/AIR/LAND |
| locations | name, type, city, country, latitude, longitude | decimal(10,7) | unique (name, country) |
| shipments | shipment_number (unique) | string | `CT-YYYY-NNNNN` |
| | customer_id, carrier_id, origin_id, destination_id | FK | restrict on delete |
| | operator_id, created_by | FK nullable | set null on delete |
| | transport_mode | string | SEA/AIR/LAND |
| | cargo_type, weight_kg, volume_cbm | | weight > 0 |
| | expected_departure_at, expected_arrival_at | datetime | arrival after departure |
| | estimated_arrival_at | datetime | current ETA (starts equal to expected arrival) |
| | delivered_at | datetime nullable | set when status becomes DELIVERED |
| | status | string | CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED, CANCELLED |
| | is_delayed, delay_hours, delay_severity | derived | recalculated by `EtaService` |
| shipment_items | shipment_id, description, quantity, weight_kg | | cascade delete |
| tracking_events | shipment_id, event_type, status, occurred_at | | event types = statuses + LOCATION_UPDATE, DEPARTED_PORT, ARRIVED_PORT, CUSTOMS_CLEARED (exception events use the exception type) |
| | location_id, location_name, latitude, longitude | | position of the cargo at the event |
| | description, is_exception, eta_snapshot, created_by | | append-only |
| shipment_exceptions | shipment_id, type, severity, status | | type: CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE |
| | description, detected_at, resolved_at, reported_by, resolved_by, resolution_note | | |
| notifications | user_id, shipment_id, shipment_request_id, link, type, title, message, read_at | | types: STATUS, DELAY, DELAY_ALERT, EXCEPTION, REQUEST; `link` = internal page to open (e.g. `/requests`) |
| shipment_requests | customer_id, operator_id, origin_text, destination_text, transport_mode, cargo_type, weight_kg, volume_cbm, preferred_departure_date, notes, status, response_note, shipment_id | decimal(12,2) for weight/volume | a customer's request to one chosen operator; status `PENDING` → `PROCESSING` (optional) → `ACCEPTED` (a shipment was created from it) or `REJECTED` |
| audit_logs | user_id, action, entity_type, entity_id, old_values, new_values, ip_address | json | |
| settings | key, value | | delay thresholds |
| personal_access_tokens | Sanctum token table | | |
