# Architecture

```mermaid
flowchart LR
    B[Browser: Blade + JS Fetch] --> R[Routes + Middleware]
    API[API client / Postman] --> R
    R --> C[Controllers + Form Requests]
    C --> P[Policies / Gates]
    C --> S[Service layer]
    S --> M[Eloquent models]
    M --> DB[(MySQL)]
    S --> H[HTTP Client]
    H --> N[Nominatim geocoding]
    H --> W[Open-Meteo weather]
```

## Layers

| Layer | Responsibility |
|---|---|
| Routes + middleware | `auth`, `auth:sanctum`, `role:*`, throttling |
| Controllers (Web and Api) | HTTP only: validate via Form Requests, authorize, call a service, return view or JSON |
| Policies and gates | `ShipmentPolicy` (view/create/update/delete/addTracking/manageExceptions), master-data and admin gates |
| Services | Business rules and transactions |
| Models | Relations, casts, query scopes (`visibleTo`, `filter`, `sorted`) |

## Services

- `ShipmentService`: create (number generation, first tracking event, audit, notification), update, delete.
- `TrackingService`: locks the shipment row, validates status transition and event time, stores the event, updates status and ETA, re-evaluates delay.
- `EtaService`: pure delay calculation (`calculate`) and persistence plus notifications (`evaluate`).
- `ExceptionService`: open and update exceptions, creates an exception tracking event, audit and notifications.
- `GeoService`: geocoding and weather via HTTP Client with timeout, error handling and caching.
- `DashboardService`: aggregate metrics scoped to the current user.
- `AuditService`, `NotificationService`: cross-cutting records.

## Status transitions

```mermaid
stateDiagram-v2
    [*] --> CREATED
    CREATED --> BOOKED
    CREATED --> CANCELLED
    BOOKED --> PICKED_UP
    BOOKED --> CANCELLED
    PICKED_UP --> IN_TRANSIT
    IN_TRANSIT --> DELIVERED
    DELIVERED --> [*]
    CANCELLED --> [*]
```

The transition table lives in one place, the `ShipmentStatus` enum (`allowedNext()`), and is enforced in `TrackingService` inside a database transaction.
