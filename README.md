# SAMOSIR CARGO — Global Shipment Visibility & Tracking Platform

SAMOSIR CARGO is a full-stack Laravel & MySQL logistics management and global shipment visibility platform built to satisfy all engineering, business-rule, security, REST API, map visualization, external API, testing, and documentation requirements of the **CargoTrace Final Project Brief (Web Programming 2 — UAS)**.

---

## 1. Problem & Solution

### Problem Statement
- Shipment data across sea, air, and land carriers is fragmented and difficult to monitor centrally.
- Customers lack transparent visibility into live shipment status, chronological tracking history, ETA variances, and route coordinates.
- Delays and operational exceptions (customs holds, port congestion, weather advisories, documentation gaps) often go untracked without deterministic severity classification.

### SAMOSIR CARGO Solution
- **Centralized Shipment & Cargo Management**: Full CRUD with cargo line items, carrier assignments, origin/destination hubs, multi-filter search, sorting, and server-side pagination.
- **Validated Status Lifecycle**: Enforces `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED` in the backend (`TrackingService`), treating `DELIVERED` as a terminal state while preserving immutable historical `tracking_events`.
- **Deterministic ETA, Delay & Exception Engine**: Compares `estimated_arrival` against `expected_arrival` using configurable thresholds (`0–6h: LOW`, `>6–24h: MEDIUM`, `>24h: HIGH`) and manages exceptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`) through `OPEN -> INVESTIGATING -> RESOLVED`.
- **Interactive Maps & Live External APIs**: Plots origin, destination, and tracking coordinates on Leaflet.js + OpenStreetMap, integrates Nominatim OpenStreetMap Geocoding and Open-Meteo Weather via Laravel HTTP Client with timeout/error/empty-data handling.
- **Role-Based Access Control (RBAC)**: Strict backend enforcement for `ADMINISTRATOR`, `LOGISTICS_OPERATOR`, and `CUSTOMER` across both Web Blade routes and Sanctum-authenticated REST APIs.

---

## 2. Tech Stack

- **Backend**: PHP 8.3+, Laravel 13, Eloquent ORM, Laravel Sanctum, Laravel HTTP Client
- **Database**: MySQL 8+ (SQLite `:memory:` for fast automated test execution)
- **Frontend**: Blade Templates, Tailwind CSS, Vanilla JavaScript + Fetch API
- **Data Visualization & Mapping**: Chart.js 4, Leaflet.js 1.9.4 + OpenStreetMap
- **Design Theme**: Minimalist Pastel Pink (`#EFA7C4`, `#F8DCE8`, `#FFF7FA`, `#D875A0`, `#FFFFFF`, `#49323D`)
- **Testing**: PHPUnit 12

---

## 3. Demo Accounts

All seeded demo accounts use the password: **`password`**

| Role | Name | Email | Password | Permissions Summary |
|---|---|---|---|---|
| `ADMINISTRATOR` | Raka Pratama (Admin) | `admin@samosircargo.test` | `password` | Full access: Users, Carriers, Locations, Settings, Audit Logs, Reports, Shipments |
| `LOGISTICS_OPERATOR` | Nadia Kusuma (Operator) | `operator@samosircargo.test` | `password` | Create/Edit/Delete non-delivered Shipments, Add Tracking Events, Manage Exceptions, Reports |
| `LOGISTICS_OPERATOR` | Dimas Wijaya (Operator) | `operator2@samosircargo.test` | `password` | Same operator privileges |
| `CUSTOMER` | Budi Santoso | `customer@samosircargo.test` | `password` | View own Shipments (`SC-2026-0001`, `SC-2026-0002`, `SC-2026-0005`), Timeline, Map, Exceptions, Notifications |
| `CUSTOMER` | Elena Vance | `customer2@samosircargo.test` | `password` | View own Shipments (`SC-2026-0003`, `SC-2026-0006`, `SC-2026-0008`) |
| `CUSTOMER` | Siti Rahmawati | `customer3@samosircargo.test` | `password` | View own Shipments (`SC-2026-0004`, `SC-2026-0007`) |

---

## 4. Local Setup (XAMPP / Laravel)

1. **Prerequisites**
   - PHP 8.3+
   - Composer 2+
   - MySQL 8+ (or MariaDB via XAMPP)

2. **Install Dependencies & Configure Environment**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure MySQL in `.env`**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Create the `cargotrace` database in MySQL / phpMyAdmin before migrating.

4. **Run Migrations & Seed Demo Data**
   ```bash
   php artisan migrate --seed
   ```

5. **Run the Application**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser (or access via XAMPP Apache virtual host).

---

## 5. Running Automated Tests

The test suite uses SQLite in-memory (`phpunit.xml`) and covers authentication, unauthorized access, role authorization, Shipment CRUD, status lifecycle transitions, ETA/delay thresholds, exception workflows, live GPS/simulation tracking, public tracking, notifications, user/settings/audit management, and external API error/timeout handling (**76 tests, 378 assertions**):

```bash
php artisan test
```

---

## 6. Deployment (Railway / Render / Docker)

The repository is production-ready for cloud deployment using the included `Dockerfile`, `docker/entrypoint.sh`, `railway.json`, and `render.yaml`:
- Supports **PostgreSQL** (`DATABASE_URL` / `DB_URL`) and **MySQL 8+**.
- Automatically caches config, routes, and Blade views, runs `php artisan migrate --force`, and seeds initial demo data if the `users` table is empty.
- Enforces HTTPS proxy trust (`trustProxies`) and `URL::forceScheme('https')` in production.

See [Deployment Guide](docs/DEPLOYMENT_GUIDE.md) for step-by-step GitHub + Railway/Render instructions.

---

## 7. Project Documentation & ERD

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer_id / created_by"
    USERS ||--o{ TRACKING_EVENTS : "recorded_by"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reported_by / resolved_by"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "performs"

    CARRIERS ||--o{ SHIPMENTS : "transports"
    LOCATIONS ||--o{ SHIPMENTS : "origin_location_id / destination_location_id"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint"

    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "logs history"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "experiences"
    SHIPMENTS ||--o{ NOTIFICATIONS : "triggers"
```

- [ERD & Data Dictionary](docs/ERD_AND_DATA_DICTIONARY.md)
- [Architecture & RBAC Matrix](docs/ARCHITECTURE.md)
- [REST API Documentation](docs/API_DOCUMENTATION.md)
- [Postman Collection (v2.1)](docs/SAMOSIR_CARGO.postman_collection.json)
- [Deployment Guide](docs/DEPLOYMENT_GUIDE.md)

---

## 8. Known Limitations & Future Work

- **Live GPS Telemetry**: Supports both real-time coordinate ingestion (`POST /api/shipments/{id}/gps` & IoT webhook `POST /api/webhook/gps`) and a clearly labeled `SIMULATION` mode (`POST /api/shipments/{id}/simulate`) when physical GPS hardware is not connected.
- **Email Queue Dispatch**: Notifications are stored in-app in the `notifications` table; SMTP/queue email dispatch can be enabled by configuring `MAIL_MAILER=smtp` and running `php artisan queue:work`.
- **Tile & Geocoding Rate Limits**: Public OpenStreetMap Nominatim and tile servers are subject to fair-use policies; production deployments should configure a dedicated tile/geocoding provider key via `.env`.

---

## 9. External Libraries & Attributions

- **Laravel Framework & Sanctum** (MIT License) — https://laravel.com
- **Tailwind CSS** (MIT License) — https://tailwindcss.com
- **Leaflet.js** (BSD 2-Clause License) — https://leafletjs.com
- **OpenStreetMap & Nominatim** (ODbL / OpenStreetMap contributors) — https://www.openstreetmap.org
- **Chart.js** (MIT License) — https://www.chartjs.org
- **Open-Meteo Weather API** (CC BY 4.0) — https://open-meteo.com
