# CargoTrace REST API

Base URL: `{APP_URL}/api` - JSON only (send `Accept: application/json`). Authentication: Laravel Sanctum bearer token.
A ready-to-run [Postman collection](postman/CargoTrace.postman_collection.json) is included (run **Login** first; it stores the token).

## Conventions
| Topic | Rule |
|---|---|
| Success | `200` (read/update), `201` (create). Payload is under `data`; lists add `links` and `meta` (pagination). |
| Errors | `{ "success": false, "message": "...", "errors": { "field": ["..."] } }` (`errors` only for 422) |
| Status codes | `401` no/invalid token - `403` not allowed (or deactivated) - `404` not found - `405` method not allowed - `422` validation / business rule - `429` rate limited |
| Pagination | `?page=2&per_page=15` (max 100) |
| Dates | ISO-8601 or `Y-m-d H:i:s`, interpreted as UTC |
| Rate limits | 60 req/min per user; 10 req/min per IP on `register` / `login`; 20 req/min on geocoding |
| Security | no stack traces, class names or SQL in responses; `404` is returned as "Resource not found." |

## Authentication
| Method | Path | Body | Notes |
|---|---|---|---|
| POST | `/register` | `name, email, password, password_confirmation` | always creates a **CUSTOMER** (a `role` field is ignored) |
| POST | `/login` | `email, password, device_name?` | `200` with `data.token`; `401` on bad credentials or inactive account |
| POST | `/logout` | - | revokes the current token |
| GET | `/user` | - | current user |

## Shipments
| Method | Path | Who | Notes |
|---|---|---|---|
| GET | `/shipments` | all (customers: own only) | filters below |
| POST | `/shipments` | admin, operator | `customer_id` must be an active CUSTOMER; origin != destination |
| GET | `/shipments/{id}` | owner / staff | `403` for another customer's shipment |
| PUT/PATCH | `/shipments/{id}` | admin, operator | locked (`403`) once `DELIVERED` / `CANCELLED` |
| POST | `/shipments/{id}/cancel` | admin, operator | `{ "reason": "..." }`; only `CREATED` / `BOOKED` (else 422) |
| DELETE | `/shipments/{id}` | admin | only `CREATED` / `CANCELLED`; soft delete |
| GET | `/shipments/{id}/weather` | owner / staff | Open-Meteo at last known position; `503` if the provider is down |

**List filters**: `search` (number / cargo), `status`, `carrier_id`, `origin_id`, `destination_id`, `mode`, `delayed=true|false`,
`has_exception=1`, `date_from`, `date_to` (expected departure), `sort` (`id, shipment_number, current_status, expected_departure,
expected_arrival, estimated_arrival, delay_hours, created_at`), `direction=asc|desc`.

Shipment object (abridged):
```json
{ "data": { "id": 7, "shipment_number": "CT-2026-000107",
  "status": { "code": "IN_TRANSIT", "label": "In Transit", "is_terminal": false },
  "route": { "origin": {"code":"IDTPP"}, "destination": {"code":"NLRTM"}, "current_location": {} },
  "schedule": { "expected_arrival": "...", "estimated_arrival": "...", "actual_arrival": null },
  "delay": { "is_delayed": true, "delay_hours": 14, "severity": "MEDIUM", "reason": "ETA 2026-11-20 10:00 UTC (carrier ETA) is 14h later than expected arrival ...; delay > 6h and <= 24h => MEDIUM. SLA breach: ..." } } }
```

## Tracking (append-only)
| Method | Path | Who |
|---|---|---|
| GET | `/shipments/{id}/tracking` | owner / staff - chronological (oldest first) |
| POST | `/shipments/{id}/tracking` | admin, operator |

```json
POST /api/shipments/7/tracking
{ "status": "IN_TRANSIT", "event_timestamp": "2026-11-13 10:00:00", "location_id": 1,
  "latitude": 1.26, "longitude": 103.82, "description": "Departed origin terminal.",
  "estimated_arrival": "2026-12-22 20:00:00", "remarks": "internal note (hidden from customers)" }
```
Business-rule failures return `422` with the message under `errors.status` or `errors.event_timestamp`:
invalid transition (e.g. `BOOKED -> DELIVERED`), event older than the previous one, event in the future.
Events on `DELIVERED` / `CANCELLED` shipments are rejected (`403`).

## Exceptions
| Method | Path | Who |
|---|---|---|
| GET | `/shipments/{id}/exceptions` | owner / staff |
| POST | `/shipments/{id}/exceptions` | admin, operator |
| PATCH | `/exceptions/{id}` | admin, operator |

Create: `type` (`CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE`), `severity` (`LOW|MEDIUM|HIGH`),
`title`, `description`, optional `detected_at`, optional `new_estimated_arrival` (recalculates the delay).
Update: `status` (`OPEN -> INVESTIGATING -> RESOLVED`), `severity`, `resolution_notes` (required to resolve). `RESOLVED` is final.

## Master data & dashboard
| Method | Path | Who |
|---|---|---|
| GET | `/carriers`, `/locations` | admin, operator |
| POST | `/carriers`, `/locations` | admin |
| GET | `/locations/geocode?q=Port of Rotterdam` | admin (Nominatim; `422` short query, `404` no result, `503` provider down) |
| GET | `/dashboard` | all (customers: own data) |

## Examples
```bash
# 422 - invalid transition
curl -s -X POST $BASE/api/shipments/1/tracking -H "Authorization: Bearer $T" -H 'Accept: application/json' \
  -d status=DELIVERED -d event_timestamp='2026-11-13 10:00:00' -d description=skip
# {"success":false,"message":"The given data was invalid.","errors":{"status":["Invalid status transition from [BOOKED] to [DELIVERED]. ..."]}}

# 403 - customer reading someone else's shipment
# {"success":false,"message":"You are not allowed to perform this action."}
```
