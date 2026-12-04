# Entity relationship diagram

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (has many)"
    users ||--o{ shipments : "created_by"
    carriers ||--o{ shipments : has
    route_corridors ||--o{ shipments : "corridor_id (optional)"
    route_corridors ||--o{ route_corridors : "detour_corridor_id"
    locations ||--o{ shipments : "origin_id"
    locations ||--o{ shipments : "destination_id"
    shipments ||--|{ shipment_items : contains
    shipments ||--o{ tracking_events : records
    shipments ||--o{ shipment_exceptions : has
    locations ||--o{ tracking_events : "location_id (optional)"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ notifications : receives
    shipments ||--o{ notifications : "about (optional)"
    users ||--o{ audit_logs : performs
    users ||--o{ settings : "updated_by"
```

## Cardinality and design decisions

- **users - shipments (1:N)**: a customer owns many shipments; each shipment belongs to exactly one customer. This relation drives customer access control. `created_by` is a separate nullable link to the staff member who created it.
- **carriers - shipments (1:N)** and **locations - shipments (2 x 1:N)**: origin and destination are two foreign keys to the same `locations` table. Foreign keys use `RESTRICT` so reference data cannot disappear under existing shipments.
- **shipments - shipment_items (1:N)**: items belong to a shipment and are deleted with it.
- **shipments - tracking_events (1:N)**: append-only history. Events are never updated or deleted by the application (the model blocks it). `location_id` is optional because an event can carry raw coordinates only. Index on `(shipment_id, occurred_at)` serves the timeline query.
- **shipments - shipment_exceptions (1:N)**: a shipment can have several exceptions over its life. Detection and resolution times are stored for KPI calculation.
- **notifications**: own table (not Laravel's polymorphic one) because recipients are always users and notifications optionally point to a shipment.
- **audit_logs**: stores actor, action, entity type and id, old and new values (JSON). `entity_type/entity_id` is a loose reference so logs survive deletion of the entity.
- **Soft delete** is used only on `shipments`, because history, exceptions and audit records must remain consistent after a shipment is "deleted".
- **Denormalised delay fields** on `shipments` (`is_delayed`, `delay_hours`, `delay_severity`) are recalculated by `EtaService` whenever the ETA changes. This keeps filtering and dashboard queries simple and indexed.
- **Multi-modal & corridor routing (`route_corridors`)**: shipments store `transport_mode` (`sea`, `air`, `land`, `multimodal`), `vehicle_name`, `voyage_number`, and optional `corridor_id`. Corridors hold ordered waypoints and an optional `detour_corridor_id` fallback when marked `BLOCKED`.
- **Runtime delay rules (`settings`)**: stores editable threshold overrides (`delay_low_max_hours`, `delay_threshold_hours`) managed by Admins, falling back to `config/cargotrace.php` defaults when unset.
- **Unique constraints**: `shipment_number`, `carriers.name`, `carriers.code`, `route_corridors.code`, `locations.code`, `settings.key`, `users.email`.
