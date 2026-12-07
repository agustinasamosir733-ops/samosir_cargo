# System Architecture — SAMOSIR CARGO

## 1. Layered Application Architecture

SAMOSIR CARGO follows a clean **Controller -> Service -> Model** separation so HTTP transport concerns remain isolated from domain business rules and database transactions.

```mermaid
flowchart LR
    B["Browser / Postman Client"] --> R["Routes (web.php / api.php)"]
    R --> M["Middleware (auth, sanctum, active, role)"]
    M --> C["Web & API Controllers + FormRequests"]
    C --> P["Policies (ShipmentPolicy)"]
    C --> S["Service Layer"]
    S --> SS["ShipmentService"]
    S --> TS["TrackingService"]
    S --> ES["EtaService"]
    S --> EX["ExceptionService"]
    S --> AL["AuditLogService"]
    S --> EXT["ExternalIntegrationService"]
    SS --> DB[("MySQL 8+ / Eloquent ORM")]
    TS --> DB
    ES --> DB
    EX --> DB
    AL --> DB
    EXT --> NOM["Nominatim OSM Geocoding API"]
    EXT --> MET["Open-Meteo Weather API"]
```

---

## 2. Role-Based Access Control (RBAC) Matrix

All permissions are enforced server-side via `EnsureUserHasRole` middleware, `ShipmentPolicy`, and `FormRequest::authorize()`.

| Capability / Module | `ADMINISTRATOR` | `LOGISTICS_OPERATOR` | `CUSTOMER` |
|---|:---:|:---:|:---:|
| Dashboard & Analytics | Global | Global | Own Shipments Only |
| View Shipments & Timeline & Map | All | All | Own Shipments Only |
| Create / Edit Shipments | Yes | Yes | Denied (`403`) |
| Delete Shipments | Yes | Non-Delivered Only | Denied (`403`) |
| Add Tracking Events | Yes | Yes | Denied (`403`) |
| View Exceptions | All | All | Own Shipments Only |
| Report / Resolve Exceptions | Yes | Yes | Denied (`403`) |
| Notifications Inbox | Own | Own | Own |
| Carriers & Locations (View) | Yes | Yes | Denied (`403`) |
| Carriers & Locations (Create/Edit/Delete) | Yes | Denied (`403`) | Denied (`403`) |
| Reports & CSV Export | Yes | Yes | Denied (`403`) |
| User Management (`/users`) | Yes | Denied (`403`) | Denied (`403`) |
| Audit Logs (`/audit-logs`) | Yes | Denied (`403`) | Denied (`403`) |
| Threshold Settings (`/settings`) | Yes | Denied (`403`) | Denied (`403`) |
