# Entity Relationship Diagram (ERD) & Data Dictionary

## 1. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer_id (places)"
    USERS ||--o{ SHIPMENTS : "created_by (registers)"
    USERS ||--o{ TRACKING_EVENTS : "recorded_by"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reported_by / resolved_by"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "performs"

    CARRIERS ||--o{ SHIPMENTS : "transports"
    LOCATIONS ||--o{ SHIPMENTS : "origin_location_id"
    LOCATIONS ||--o{ SHIPMENTS : "destination_location_id"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint"

    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "logs history"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    SHIPMENTS ||--o{ NOTIFICATIONS : "triggers"
```

---

## 2. Cardinality & Design Decisions

- **`users` 1:N `shipments` (`customer_id`)**: One customer can own many shipments; `restrictOnDelete()` protects financial/operational shipment history from accidental user deletion.
- **`carriers` 1:N `shipments`**: Each shipment is assigned one primary carrier; `restrictOnDelete()` preserves historical freight records.
- **`locations` 1:N `shipments` (`origin_location_id`, `destination_location_id`)**: Normalized hub/port catalog ensures consistent latitude/longitude coordinates across routes and maps.
- **`shipments` 1:N `shipment_items`**: Multi-line cargo manifests cascade on shipment delete (`cascadeOnDelete()`).
- **`shipments` 1:N `tracking_events`**: Append-only historical timeline (`event_time`, `status`, `location_name`, `latitude`, `longitude`, `recorded_by`). Previous events are never overwritten when a new status arrives.
- **`shipments` 1:N `shipment_exceptions`**: Separates operational incidents (`OPEN` / `INVESTIGATING` / `RESOLVED`) with explicit `detected_at` and `resolved_at` timestamps from normal milestones.
- **`settings`**: Key-value configuration table allowing Administrators to adjust delay severity thresholds (`delay_low_max_hours`, `delay_medium_max_hours`) at runtime without redeploying code.

---

## 3. Data Dictionary

### `users`
| Column | Type | Constraints / Indexes | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, Auto Increment | User identifier |
| `name` | VARCHAR(255) | NOT NULL | Full name |
| `email` | VARCHAR(255) | UNIQUE, NOT NULL | Login email |
| `password` | VARCHAR(255) | NOT NULL | Bcrypt hashed password |
| `role` | VARCHAR(30) | INDEX, DEFAULT `CUSTOMER` | `ADMINISTRATOR`, `LOGISTICS_OPERATOR`, `CUSTOMER` |
| `company_name` | VARCHAR(150) | NULLABLE | Organization name |
| `phone` | VARCHAR(30) | NULLABLE | Contact phone |
| `is_active` | BOOLEAN | INDEX, DEFAULT `1` | Account active flag |
| `timestamps` | TIMESTAMP | NULLABLE | `created_at`, `updated_at` |

### `carriers`
| Column | Type | Constraints / Indexes | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Carrier identifier |
| `name` | VARCHAR(150) | NOT NULL | Carrier name |
| `code` | VARCHAR(32) | UNIQUE | Short carrier code (e.g. `MAERSK`) |
| `mode` | VARCHAR(30) | INDEX, DEFAULT `SEA` | `SEA`, `AIR`, `LAND`, `MULTIMODAL` |
| `contact_email` | VARCHAR(150) | NULLABLE | Operations email |
| `contact_phone` | VARCHAR(40) | NULLABLE | Operations phone |
| `tracking_url_template` | VARCHAR(255) | NULLABLE | External tracking template |
| `is_active` | BOOLEAN | INDEX, DEFAULT `1` | Active status |

### `locations`
| Column | Type | Constraints / Indexes | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Location identifier |
| `name` | VARCHAR(150) | NOT NULL | Facility / port name |
| `code` | VARCHAR(32) | UNIQUE | UN/LOCODE or hub code |
| `type` | VARCHAR(30) | INDEX | `PORT`, `AIRPORT`, `WAREHOUSE`, `HUB`, `CITY` |
| `city` | VARCHAR(100) | INDEX (`country_code`, `city`) | City name |
| `country` | VARCHAR(100) | NOT NULL | Country name |
| `country_code` | CHAR(2) | NOT NULL | ISO 3166-1 alpha-2 code |
| `latitude` | DECIMAL(10,7) | NOT NULL | WGS84 Latitude |
| `longitude` | DECIMAL(10,7) | NOT NULL | WGS84 Longitude |
| `timezone` | VARCHAR(64) | DEFAULT `UTC` | IANA timezone |
| `is_active` | BOOLEAN | INDEX, DEFAULT `1` | Active flag |

### `shipments`
| Column | Type | Constraints / Indexes | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Shipment identifier |
| `shipment_number` | VARCHAR(50) | UNIQUE | Tracking number (`SC-2026-0001`) |
| `reference_number` | VARCHAR(80) | INDEX, NULLABLE | Customer PO/BL reference |
| `customer_id` | BIGINT UNSIGNED | FK -> `users.id` | Owning customer |
| `carrier_id` | BIGINT UNSIGNED | FK -> `carriers.id` | Assigned carrier |
| `origin_location_id` | BIGINT UNSIGNED | FK -> `locations.id` | Origin hub |
| `destination_location_id` | BIGINT UNSIGNED | FK -> `locations.id` | Destination hub |
| `created_by` | BIGINT UNSIGNED | FK -> `users.id`, NULLABLE | Creator user |
| `cargo_type` | VARCHAR(80) | NOT NULL | Cargo category |
| `total_weight` | DECIMAL(12,2) | NOT NULL | Gross weight (kg) |
| `total_volume` | DECIMAL(12,3) | NOT NULL | Volume (m³) |
| `expected_departure` | DATETIME | NULLABLE | Planned departure |
| `actual_departure` | DATETIME | NULLABLE | Actual departure |
| `expected_arrival` | DATETIME | INDEX, NOT NULL | Contractual expected arrival |
| `estimated_arrival` | DATETIME | NULLABLE | Latest ETA |
| `actual_arrival` | DATETIME | NULLABLE | Actual delivery timestamp |
| `status` | VARCHAR(30) | INDEX, DEFAULT `CREATED` | Lifecycle state |
| `is_delayed` | BOOLEAN | INDEX, DEFAULT `0` | Computed delay flag |
| `delay_hours` | DECIMAL(8,2) | DEFAULT `0.00` | Computed delay duration |
| `delay_severity` | VARCHAR(20) | INDEX, NULLABLE | `LOW`, `MEDIUM`, `HIGH` |
| `delay_reason` | VARCHAR(255) | NULLABLE | Delay explanation |

### `shipment_items`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Line item ID |
| `shipment_id` | BIGINT UNSIGNED | FK -> `shipments.id` (Cascade) | Parent shipment |
| `sku`, `name`, `description` | VARCHAR / TEXT | `name` NOT NULL | Cargo item metadata |
| `quantity`, `unit` | INT / VARCHAR(30) | DEFAULT `1` / `PCS` | Packaging count |
| `weight`, `volume`, `declared_value` | DECIMAL | - | Item metrics |
| `hs_code` | VARCHAR(20) | NULLABLE | Customs HS code |

### `tracking_events`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Event ID |
| `shipment_id` | BIGINT UNSIGNED | FK -> `shipments.id` (Cascade) | Parent shipment |
| `location_id` | BIGINT UNSIGNED | FK -> `locations.id` (Null) | Optional hub |
| `recorded_by` | BIGINT UNSIGNED | FK -> `users.id` (Null) | Operator/Admin actor |
| `event_type` | VARCHAR(40) | INDEX | `STATUS_UPDATE`, `DEPARTED`, `ARRIVED_HUB`, `CUSTOMS_CHECK`, `IN_TRANSIT`, `OUT_FOR_DELIVERY`, `DELIVERED`, `EXCEPTION` |
| `status` | VARCHAR(30) | NULLABLE | Shipment status at event time |
| `location_name` | VARCHAR(180) | NOT NULL | Display location |
| `latitude`, `longitude` | DECIMAL(10,7) | NULLABLE | Event coordinates |
| `description` | TEXT | NOT NULL | Milestone description |
| `event_time` | DATETIME | INDEX (`shipment_id`, `event_time`) | Chronological timestamp |

### `shipment_exceptions`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Exception ID |
| `shipment_id` | BIGINT UNSIGNED | FK -> `shipments.id` (Cascade) | Parent shipment |
| `reported_by`, `resolved_by` | BIGINT UNSIGNED | FK -> `users.id` (Null) | Actors |
| `type` | VARCHAR(40) | INDEX | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| `severity` | VARCHAR(20) | INDEX | `LOW`, `MEDIUM`, `HIGH` |
| `status` | VARCHAR(20) | INDEX | `OPEN`, `INVESTIGATING`, `RESOLVED` |
| `title`, `description`, `resolution_notes` | VARCHAR / TEXT | - | Incident details |
| `detected_at`, `resolved_at` | DATETIME | INDEX | Lifecycle timestamps |

### `notifications`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Notification ID |
| `user_id` | BIGINT UNSIGNED | FK -> `users.id` (Cascade) | Recipient |
| `shipment_id` | BIGINT UNSIGNED | FK -> `shipments.id` (Cascade) | Related shipment |
| `type`, `title`, `message`, `data` | VARCHAR / TEXT / JSON | - | Alert payload |
| `read_at` | TIMESTAMP | INDEX, NULLABLE | Read timestamp |

### `audit_logs`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK | Audit record ID |
| `user_id` | BIGINT UNSIGNED | FK -> `users.id` (Null) | Actor |
| `action`, `entity_type`, `entity_id` | VARCHAR / BIGINT | INDEX | Audited operation |
| `old_values`, `new_values` | JSON | NULLABLE | Before/after state |
| `ip_address`, `user_agent`, `created_at` | VARCHAR / TIMESTAMP | INDEX | Request context |

### `settings` & `personal_access_tokens`
- `settings`: `id`, `key` (UNIQUE), `value`, `description`, `timestamps`
- `personal_access_tokens`: Sanctum API token store
