# Entity Relationship Diagram

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id"
    users ||--o{ shipments : "operator_id (nullable)"
    users ||--o{ shipments : "created_by (nullable)"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_id"
    locations ||--o{ shipments : "destination_id"
    shipments ||--o{ shipment_items : "has"
    shipments ||--o{ tracking_events : "has"
    shipments ||--o{ shipment_exceptions : "has"
    shipments ||--o{ notifications : "about (nullable)"
    locations ||--o{ tracking_events : "location_id (nullable)"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "reported_by / resolved_by"
    users ||--o{ notifications : "recipient"
    users ||--o{ shipment_requests : "customer_id"
    users ||--o{ shipment_requests : "operator_id (chosen operator)"
    shipments ||--o| shipment_requests : "shipment_id (when accepted)"
    users ||--o{ audit_logs : "actor (nullable)"
    users ||--o{ personal_access_tokens : "tokenable"

    users { bigint id PK
        string name
        string email UK
        string password
        string role "admin|operator|customer"
        string company
        string region "home region / city"
        bool is_active }
    shipment_requests { bigint id PK
        bigint customer_id FK
        bigint operator_id FK
        string origin_text
        string destination_text
        string transport_mode
        string cargo_type
        decimal weight_kg
        decimal volume_cbm
        date preferred_departure_date
        string status "PENDING|ACCEPTED|REJECTED"
        text response_note
        bigint shipment_id FK }
    carriers { bigint id PK
        string name UK
        string code UK
        string mode "SEA|AIR|LAND"
        string contact_email
        bool is_active }
    locations { bigint id PK
        string name
        string type "PORT|AIRPORT|WAREHOUSE|CITY"
        string city
        string country
        decimal latitude
        decimal longitude }
    shipments { bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        bigint operator_id FK
        bigint created_by FK
        string transport_mode
        string cargo_type
        decimal weight_kg
        decimal volume_cbm
        datetime expected_departure_at
        datetime expected_arrival_at
        datetime estimated_arrival_at
        datetime delivered_at
        string status
        bool is_delayed
        decimal delay_hours
        string delay_severity }
    shipment_items { bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight_kg }
    tracking_events { bigint id PK
        bigint shipment_id FK
        string event_type
        string status
        datetime occurred_at
        bigint location_id FK
        string location_name
        decimal latitude
        decimal longitude
        text description
        bool is_exception
        datetime eta_snapshot
        bigint created_by FK }
    shipment_exceptions { bigint id PK
        bigint shipment_id FK
        string type
        string severity
        string status "OPEN|INVESTIGATING|RESOLVED"
        text description
        datetime detected_at
        datetime resolved_at
        bigint reported_by FK
        bigint resolved_by FK
        text resolution_note }
    notifications { bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        bigint shipment_request_id FK
        string link
        string type
        string title
        text message
        timestamp read_at }
    audit_logs { bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string ip_address }
    settings { bigint id PK
        string key UK
        string value }
```

## Cardinality explained

* One **customer** (user) has many **shipments**; every shipment has exactly one customer, one carrier, one origin and one destination.
* One **location** can be the origin or destination of many shipments (two separate foreign keys on `shipments`).
* One shipment has many **items**, many **tracking events** (append-only history) and many **exceptions**.
* A tracking event optionally references a known **location**; coordinates are copied so history stays correct if a location is edited.
* **Notifications** belong to one recipient and optionally relate to a shipment. **Audit logs** keep the actor (nullable for system actions).
* Foreign keys use `RESTRICT` for core references (customer, carrier, locations), `CASCADE` for child records (items, events, exceptions) and `SET NULL` for optional actor columns.
