# REST API

Base URL: `/api`. JSON only. Authenticated routes need `Authorization: Bearer <token>`.
Postman collection: `postman/CargoTrace.postman_collection.json`.

| Method | Path | Access | Description |
|---|---|---|---|
| POST | /register | public | Register a customer (role cannot be chosen) |
| POST | /login | public | Returns a Sanctum token |
| POST | /logout | any | Revokes the current token |
| GET | /user | any | Current user |
| GET | /shipments | any (customers: own only) | List with `q`, `status`, `transport_mode`, `carrier_id`, `origin_id`, `destination_id`, `date_from`, `date_to`, `delayed`, `sort`, `direction`, `per_page` |
| POST | /shipments | admin, operator | Create shipment (includes optional `transport_mode`, `vehicle_name`, `voyage_number`, `corridor_id`) |
| GET | /shipments/{id} | owner or staff | Detail with current location, ETA calculation, and resolved corridor/detour route in `meta` |
| PUT/PATCH | /shipments/{id} | admin, operator (non-terminal) | Update; status cannot be changed here |
| DELETE | /shipments/{id} | admin | Soft delete |
| GET | /shipments/{id}/tracking | owner or staff | Chronological timeline |
| POST | /shipments/{id}/tracking | admin, operator | Add event; optional `status` and `estimated_arrival_at` |
| GET | /shipments/{id}/exceptions | owner or staff | List exceptions |
| POST | /shipments/{id}/exceptions | admin, operator | Open exception |
| PATCH | /exceptions/{id} | admin, operator | Change status/severity |
| GET, POST | /carriers | read: staff; write: admin | |
| GET, POST | /corridors | staff | List or create sea/air/land route corridors |
| PATCH | /corridors/{id} | staff | Update corridor status (`ACTIVE`/`RESTRICTED`/`BLOCKED`), advisory, and detour fallback |
| GET, POST | /locations | read: staff; write: admin | |
| GET | /shipments/{id}/weather | owner or staff | Weather at the current location (external API) |
| GET | /geocode?q= | staff | Geocoding (external API) |
| GET | /dashboard | any (scoped) | Metrics |

Error format: `{ "message": "...", "errors": { "field": ["..."] } }` (`errors` only for 422).
