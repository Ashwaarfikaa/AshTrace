# Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "owns (customer_id)"
    CARRIERS ||--o{ SHIPMENTS : "transports"
    LOCATIONS ||--o{ SHIPMENTS : "origin_id"
    LOCATIONS ||--o{ SHIPMENTS : "destination_id"
    LOCATIONS |o--o{ SHIPMENTS : "current_location_id"
    SHIPMENTS ||--|{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--|{ TRACKING_EVENTS : "history (append-only)"
    LOCATIONS |o--o{ TRACKING_EVENTS : "happened at"
    USERS ||--o{ TRACKING_EVENTS : "created_by"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "raises"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reported_by / resolved_by"
    SHIPMENT_EXCEPTIONS |o--o{ TRACKING_EVENTS : "exception_id (EXCEPTION / RESOLUTION events)"
    USERS ||--o{ NOTIFICATIONS : "notifiable"
    USERS |o--o{ AUDIT_LOGS : "actor"
    USERS |o--o{ SYSTEM_SETTINGS : "updated_by"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "API tokens"
```

## Cardinality and design decisions

| Relationship | Why |
|---|---|
| `users 1 - N shipments` (customer) | A customer owns many shipments; a shipment belongs to exactly one customer. This is the key used for "customers only see their own shipments". Staff users never own shipments (validated). |
| `carriers 1 - N shipments` | One carrier moves many shipments. FK is `RESTRICT`: a carrier with history cannot be deleted - deactivate it (`is_active`). |
| `locations 1 - N shipments` (3 roles) | A location is reused as origin, destination and current location. Three separate FKs keep the roles explicit; `current_location_id` is nullable and denormalised for fast lists. |
| `shipments 1 - N shipment_items` | Cargo manifest lines; a shipment has many items, an item belongs to one shipment (`hasMany` / `belongsTo`). |
| `shipments 1 - N tracking_events` | The timeline is **append-only history**. A single "status" column would overwrite the past, so every milestone is a row; `shipments.current_status` is only the denormalised latest value. FK `RESTRICT` protects history. |
| `shipments 1 - N shipment_exceptions` | A shipment can have several exceptions over its life (customs hold, later damage). Each has its own severity, status and detection/resolution times. |
| `shipment_exceptions 0..1 - N tracking_events` | Opening/resolving an exception writes `EXCEPTION` / `RESOLUTION` timeline events that point back to it (`exception_id`, indexed soft reference). |
| `users 1 - N notifications` | Laravel database notifications (polymorphic `notifiable`). Read state is `read_at`. |
| `audit_logs` | Append-only (no `updated_at`); `user_id` is `SET NULL` so history survives user removal. Old/new values are JSON. |
| `system_settings` | Key/value rows that override `config/cargotrace.php` (delay thresholds) at runtime. |

### Constraints and indexes
* Unique: `users.email`, `carriers.code`, `locations.code`, `shipments.shipment_number`, `system_settings.key`.
* Foreign keys everywhere with explicit `ON DELETE` behaviour (`RESTRICT` for history, `SET NULL` for optional actors, `CASCADE` for items).
* Indexes for the filters actually used: `shipments(current_status, is_delayed, carrier_id, origin_id, destination_id, expected_departure, customer_id)`,
  `tracking_events(shipment_id, event_timestamp, event_type)`, `shipment_exceptions(shipment_id, status)`, `audit_logs(entity_type, entity_id, created_at, action)`.
* **Soft delete only on `shipments`**: a deleted shipment must not erase its tracking and exception history. Other tables do not need it (YAGNI).
* Coordinates are `DECIMAL(10,7)` (about 1 cm precision) everywhere, so they are stored consistently.
