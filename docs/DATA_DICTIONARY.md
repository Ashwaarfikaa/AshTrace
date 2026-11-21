# Data dictionary

Types are MySQL types. "FK" = foreign key. All tables have `created_at` / `updated_at` unless stated.

## users
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name, email (unique), password | varchar | password is bcrypt-hashed |
| role | enum `ADMIN, OPERATOR, CUSTOMER` | cast to `UserRole` |
| phone, company_name | varchar null | |
| is_active | boolean default true | inactive users cannot sign in / use tokens |

## carriers
`code` (unique), `name`, `mode` (SEA/AIR/ROAD/MULTIMODAL), `contact_email`, `contact_phone`, `tracking_url_template`, `is_active`.

## locations
`code` (UN/LOCODE, unique), `name`, `country_code` (ISO-2), `city`, `type` (PORT/AIR_HUB/...), `latitude`, `longitude` (decimal 10,7), `timezone`, `is_active`.

## shipments
| Column | Type | Notes |
|---|---|---|
| shipment_number | varchar unique | `CT-YYYY-NNNNNN`, generated under a row lock |
| customer_id, carrier_id, origin_id, destination_id | FK | origin != destination (validated) |
| current_location_id | FK null | latest known position |
| cargo_type, transport_mode, total_weight_kg, total_volume_cbm | | |
| expected_departure / expected_arrival | datetime | planning baseline |
| actual_departure / actual_arrival | datetime null | set automatically by `PICKED_UP` / `DELIVERED` events |
| estimated_arrival | datetime null | **computed** by `EtaService` |
| current_status | enum `CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED, CANCELLED` | only changed through `TrackingService` |
| is_delayed, delay_hours, delay_severity (`NONE/LOW/MEDIUM/HIGH`), delay_reason | | computed result and the explanation text |
| notes | text null | |
| deleted_at | timestamp null | soft delete |

## shipment_items
`shipment_id` (FK, cascade), `description`, `hs_code`, `quantity`, `weight_kg`, `package_type`.

## tracking_events (append-only)
| Column | Notes |
|---|---|
| shipment_id | FK, RESTRICT |
| status | lifecycle status at that moment |
| event_type | `STATUS_CHANGE`, `CHECKPOINT`, `EXCEPTION`, `RESOLUTION` |
| location_id (FK null), location_name | master data reference and/or free text |
| latitude, longitude | decimal(10,7), nullable |
| event_timestamp | when it happened (validated chronological, not future) |
| estimated_arrival | optional updated ETA reported with the event |
| description, remarks | `remarks` is internal (hidden from customers) |
| created_by | FK users |
| exception_id | soft reference to `shipment_exceptions.id` |

## shipment_exceptions
`shipment_id`, `type` (6 types), `severity` (LOW/MEDIUM/HIGH), `status` (OPEN/INVESTIGATING/RESOLVED), `title`, `description`,
`detected_at`, `resolved_at`, `resolution_notes`, `reported_by`, `resolved_by`.

## notifications
Laravel standard: `id` uuid, `type`, `notifiable_type/id`, `data` JSON (`kind, title, message, level, shipment_id, shipment_number`), `read_at`.

## audit_logs (no updated_at)
`user_id` (null), `action` (e.g. `shipment.status_changed`), `entity_type`, `entity_id`, `description`, `old_values` JSON, `new_values` JSON, `ip_address`, `user_agent`, `created_at`.

## system_settings
`key` (unique: `delay.low_hours`, `delay.medium_hours`, `delay.group_threshold_hours`), `value`, `updated_by`.
