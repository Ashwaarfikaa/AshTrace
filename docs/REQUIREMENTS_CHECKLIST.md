# Brief -> implementation checklist (use it before the demo / code interview)

| Requirement from the brief | Where it lives | Proof |
|---|---|---|
| Shipment lifecycle + validated transitions | `app/Enums/ShipmentStatus.php`, `TrackingService::addTrackingEvent` | `Unit/ShipmentStatusTest`, `Feature/TrackingTest` |
| Terminal status cannot go back | `ShipmentStatus::isTerminal()`, `ShipmentPolicy::update` | `test_delivered_shipment_cannot_return_to_an_earlier_status` |
| Minimal shipment data | `database/migrations/*create_shipments_table`, `ShipmentStoreRequest` | `ShipmentTest` |
| Append-only tracking, chronology validation | `TrackingService`, `tracking_events` | `TrackingTest` |
| Timeline: chronological, normal vs exception, current location | `resources/views/shipments/show.blade.php`, `Shipment::mapPayload()` | `test_map_payload_...` |
| Customers only access own shipments | `ShipmentPolicy::view`, `Shipment::forUser()` | `ShipmentTest`, `SearchFilterTest`, `TrackingTest` |
| ETA vs expected arrival, delay duration, reason + values | `app/Services/EtaService.php` | `Unit/EtaServiceTest` |
| Severity 0-6 / >6-24 / >24, configurable | `SettingService`, `Admin\SettingController`, `config/cargotrace.php` | `test_severity_boundaries`, `test_thresholds_are_configurable` |
| Exception types, severity, OPEN/INVESTIGATING/RESOLVED, detected/resolved time | `ExceptionService`, `shipment_exceptions` | `ExceptionTest` |
| Leaflet + OSM, markers, popups, attribution, consistent coordinates | `resources/js/shipment-map.js`, decimal(10,7) | manual demo |
| External API (geocoding + weather), HTTP Client, timeout/error/empty, no key in repo | `GeocodingService`, `WeatherService` | `ExternalApiTest` |
| Dashboard from DB | `DashboardService`, `dashboard.blade.php` | `DashboardTest` |
| Search / filter / sort / server-side pagination | `Shipment::scopeFilter`, `ShipmentController@index` | `SearchFilterTest` |
| In-app notifications (email = advanced) | `NotificationService`, `ShipmentAlert` | `NotificationTest` |
| Audit log (actor, action, time, entity) | `AuditLogger`, `Admin\AuditLogController` | `AdminTest` |
| RBAC on every route/endpoint | policies + `role:ADMIN` middleware | `AdminTest`, `ApiContractTest` |
| 9 minimum tables | `database/migrations` | `docs/ERD.md` |
| REST endpoints (auth, shipments, tracking, exceptions, carriers, locations) | `routes/api.php`, `app/Http/Controllers/Api` | `ApiContractTest` |
| JSON, status codes, no stack trace, Postman | `bootstrap/app.php`, `docs/postman` | `test_404_does_not_leak_model_names` |
| Service layer, thin controllers | `app/Services` | `docs/ARCHITECTURE.md` |
| Security (hashing, CSRF, XSS, SQLi, mass assignment, .env) | see README "Security" | tests + `.gitignore` |
| Migrations/seeders runnable, MySQL | `database/` | verified on MySQL 8 |
| English README, ERD, data dictionary, architecture, API docs, tests evidence, limitations, attribution | `README.md`, `docs/` | - |
| CI (advanced), Docker (advanced) | `.github/workflows/ci.yml`, `Dockerfile`, `docker-compose.yml` | - |

## Likely interview changes and where to make them
* **Change the delay threshold (e.g. 12/18/24h)**: Admin -> Settings, or `.env` (`CARGOTRACE_*`), logic in `EtaService::severityFor()`.
* **"How do you prevent an invalid status?"** `ShipmentStatus::transitions()` + `TrackingService::addTrackingEvent()` (single entry point; controllers cannot bypass it).
* **"Why hasMany?"** `Shipment::trackingEvents()`: one shipment, many historical events; the denormalised `current_status` is only the latest value.
* **"What if validation is removed?"** The service layer still enforces state machine and chronology; FormRequests only add input validation.
