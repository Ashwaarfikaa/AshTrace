# Architecture

```mermaid
flowchart LR
    B[Browser / API client] --> R[Routes + Middleware<br/>auth, active, role, throttle, security headers]
    R --> C[Controllers<br/>HTTP only]
    C --> FR[Form Requests<br/>validation + authorize]
    C --> P[Policies<br/>who may do what]
    C --> S[Service layer]
    S --> M[Eloquent models]
    M --> DB[(MySQL)]
    S --> X1[GeocodingService -> Nominatim]
    S --> X2[WeatherService -> Open-Meteo]
    S --> N[NotificationService -> database / mail]
    S --> A[AuditLogger]
```

| Service | Responsibility |
|---|---|
| `ShipmentService` | create (with items + first timeline event), update, cancel, soft delete; transactional |
| `TrackingService` | the only place that changes `current_status`: state machine, chronology, terminal protection, location resolving, ETA refresh |
| `EtaService` | pure ETA / delay evaluation + persistence + alerts on worsening delay |
| `ExceptionService` | open / update exceptions, workflow rules, timeline events, notifications |
| `DashboardService` | role-scoped aggregates and KPIs |
| `SettingService` | runtime thresholds with `.env` fallback |
| `NotificationService`, `AuditLogger` | cross-cutting concerns |
| `GeocodingService`, `WeatherService` | external HTTP with timeout, retry, cache, never throwing |

## Request flow: adding a tracking event
```mermaid
sequenceDiagram
    participant U as Operator
    participant C as TrackingController / API
    participant FR as TrackingEventStoreRequest
    participant T as TrackingService
    participant E as EtaService
    U->>C: POST /shipments/{id}/tracking
    C->>FR: authorize (policy: update) + validate
    FR-->>C: validated data
    C->>T: addTrackingEvent()
    T->>T: lock row, terminal check, state machine, chronology
    T->>T: resolve location (master data / coordinates / geocode)
    T->>T: insert event, update shipment status
    T->>E: refresh() -> ETA, delay, severity
    E-->>T: notify if worse / SLA breach
    T->>T: audit log + customer notification
    T-->>C: event (transaction committed)
```

## Where the rules are enforced
* **Authorization**: `ShipmentPolicy`, `ExceptionPolicy`, `CarrierPolicy`, `LocationPolicy`, `role:ADMIN` middleware, plus query scoping `Shipment::forUser()`.
* **Validation**: FormRequests for shipments, tracking, exceptions, cancel; inline validation for small admin CRUD.
* **Business rules**: services only (so web and API behave identically).
