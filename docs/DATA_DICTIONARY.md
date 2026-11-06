# Data dictionary

## users
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name, email | string | email unique |
| password | string | hashed |
| role | string(20) | `admin`, `operator`, `customer`; never mass-assigned |

## carriers
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | string(100) | unique |
| code | string(10) | unique |
| contact_email | string, null | |
| is_active | boolean | inactive carriers cannot be chosen for new shipments |

## locations
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name, city, country | string | |
| code | string(10) | unique |
| type | string(20) | port, airport, warehouse, hub |
| latitude, longitude | decimal(10,7) | WGS84 |

## shipments
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| shipment_number | string(30) | unique, generated (`CT-YYYYMMDD-XXXXX`) |
| reference_number | string(50), null | customer reference, indexed |
| customer_id | FK users | RESTRICT |
| carrier_id | FK carriers | RESTRICT |
| origin_id, destination_id | FK locations | RESTRICT, must differ |
| cargo_type | string(100) | |
| weight_kg, volume_cbm | decimal(12,2) | |
| status | string(20) | enum `ShipmentStatus`, indexed |
| expected_departure_at, expected_arrival_at | datetime | planned values |
| estimated_arrival_at | datetime, null | current ETA |
| actual_arrival_at | datetime, null | set when delivered |
| is_delayed, delay_hours, delay_severity | bool, decimal(8,2), string(10) | calculated by `EtaService` |
| created_by | FK users, null | |
| created_at, updated_at, deleted_at | timestamps | soft delete |

## shipment_items
| Column | Type | Notes |
|---|---|---|
| shipment_id | FK shipments | cascade delete |
| description | string | |
| quantity | unsigned int | |
| weight_kg | decimal(12,2), null | |

## tracking_events
| Column | Type | Notes |
|---|---|---|
| shipment_id | FK shipments | cascade delete |
| location_id | FK locations, null | |
| created_by | FK users, null | |
| event_type | string(20) | `CREATED`, `STATUS_CHANGE`, `CHECKPOINT`, `EXCEPTION` |
| status | string(20), null | shipment status at the time of the event |
| occurred_at | datetime | index with shipment_id |
| latitude, longitude | decimal(10,7), null | |
| description | text, null | |
| is_exception | boolean | distinguishes exception events on the timeline |

## shipment_exceptions
| Column | Type | Notes |
|---|---|---|
| shipment_id | FK shipments | |
| type | string(30) | enum `ExceptionType` |
| severity | string(10) | `LOW`, `MEDIUM`, `HIGH` |
| status | string(20) | `OPEN`, `INVESTIGATING`, `RESOLVED` |
| description | text, null | |
| detected_at, resolved_at | datetime | resolved_at null until resolved |
| created_by, resolved_by | FK users, null | |

## notifications
| Column | Type | Notes |
|---|---|---|
| user_id | FK users | recipient |
| shipment_id | FK shipments, null | |
| title, message | string, text | |
| read_at | timestamp, null | |

## audit_logs
| Column | Type | Notes |
|---|---|---|
| user_id | FK users, null | actor |
| action | string(60) | e.g. `shipment.status_changed` |
| entity_type, entity_id | string, bigint | |
| old_values, new_values | json, null | |
| ip_address | string(45), null | |
| created_at | timestamp | |
