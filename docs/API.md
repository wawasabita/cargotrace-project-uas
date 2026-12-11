# CargoTrace REST API

This document lists the JSON endpoints defined in `routes/api.php`.
A ready-to-run Postman collection is available in `postman/CargoTrace.postman_collection.json`.

## Base URL

| Environment | URL |
|---|---|
| Local | `http://127.0.0.1:8000/api` |
| Live (Railway) | `https://cargotrace-production-2d6c478c.up.railway.app/api` |

## Authentication

The API uses Laravel Sanctum bearer tokens.

1. Log in with `POST /api/login` to obtain an access token.
2. Send the token with every protected request:

```
Authorization: Bearer <token>
Accept: application/json
```

Demo accounts are listed in the README (password: `password`).

## Rate limiting

`POST /api/register` and `POST /api/login` are limited to **10 requests per minute** (`throttle:10,1`).

## Public endpoints

| Method | Endpoint | Description |
|---|---|---|
| POST | `/register` | Register a new account |
| POST | `/login` | Log in and receive an access token |

## Protected endpoints (`auth:sanctum`)

### Account

| Method | Endpoint | Description |
|---|---|---|
| POST | `/logout` | Revoke the current token |
| GET | `/user` | Return the authenticated user |

### Shipments

| Method | Endpoint | Description |
|---|---|---|
| GET | `/shipments` | List shipments |
| POST | `/shipments` | Create a shipment |
| GET | `/shipments/{shipment}` | Show one shipment |
| PUT / PATCH | `/shipments/{shipment}` | Update a shipment |
| DELETE | `/shipments/{shipment}` | Delete a shipment |

These five routes come from `Route::apiResource('shipments', ShipmentController::class)`.

### Tracking events

| Method | Endpoint | Description |
|---|---|---|
| GET | `/shipments/{shipment}/tracking` | List the tracking history of a shipment |
| POST | `/shipments/{shipment}/tracking` | Add a tracking event |

Business rules enforced by the backend (covered by `TrackingTest`): status changes follow a valid order, a delivered shipment cannot go back, an event cannot be older than the latest event or in the future, tracking events cannot be modified or deleted, and an event needs a location or coordinates.

### Exceptions

| Method | Endpoint | Description |
|---|---|---|
| GET | `/shipments/{shipment}/exceptions` | List exceptions of a shipment |
| POST | `/shipments/{shipment}/exceptions` | Report an exception |
| PATCH | `/exceptions/{exception}` | Update an exception |

### External services

| Method | Endpoint | Description |
|---|---|---|
| GET | `/geocode` | Geocoding through Nominatim (OpenStreetMap) |
| GET | `/shipments/{shipment}/weather` | Weather data through Open-Meteo |

### Master data

| Method | Endpoint | Description |
|---|---|---|
| GET | `/carriers` | List carriers |
| POST | `/carriers` | Create a carrier |
| GET | `/corridors` | List corridors |
| POST | `/corridors` | Create a corridor |
| PATCH | `/corridors/{corridor}` | Update a corridor (for example blocked or restricted status) |
| GET | `/locations` | List locations |
| POST | `/locations` | Create a location |

### Dashboard

| Method | Endpoint | Description |
|---|---|---|
| GET | `/dashboard` | Dashboard metrics calculated from the database |

## Common responses

Standard Laravel behaviour for JSON requests (send the `Accept: application/json` header):

| Status | Meaning |
|---|---|
| 200 / 201 | Request succeeded / resource created |
| 401 | Missing or invalid token |
| 403 | Authenticated but not allowed to perform the action |
| 404 | Resource not found |
| 422 | Validation failed (the body lists the invalid fields) |
| 429 | Too many requests (rate limit reached) |

## Tests

API behaviour is covered by `tests/Feature/ShipmentApiTest.php`.
External service calls (Nominatim and Open-Meteo) are tested with `Http::fake()` in `tests/Feature/ExternalApiTest.php`, so the tests do not call the real internet services.