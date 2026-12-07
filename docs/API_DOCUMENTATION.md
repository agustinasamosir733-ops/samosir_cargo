# REST API Documentation — SAMOSIR CARGO

Base URL: `http://127.0.0.1:8000/api`  
Authentication: **Laravel Sanctum** Bearer Token (`Authorization: Bearer <token>`)  
Machine-to-Machine GPS Webhook Auth: `X-GPS-API-Key: <GPS_WEBHOOK_API_KEY>`  
Content-Type: `application/json`, `Accept: application/json`

---

## Standard HTTP Status Codes
- `200 OK` — Successful read, update, delete, login, or logout
- `201 Created` — Resource successfully created
- `401 Unauthorized` — Missing/invalid Sanctum token, invalid login credentials, or invalid GPS API key
- `403 Forbidden` — Role or ownership authorization failure, or deactivated user
- `404 Not Found` — Resource does not exist
- `422 Unprocessable Entity` — Validation or business rule violation (e.g., invalid status transition)

---

## 1. Authentication

### `POST /api/register` (Public — registers as `CUSTOMER`)
Request:
```json
{
  "name": "Andi Wijaya",
  "email": "andi@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "company_name": "PT Samudera Jaya",
  "phone": "+62-812-0000-1111"
}
```
Response (`201`): Returns `{ "message", "user", "token", "token_type": "Bearer" }`.

### `POST /api/login` (Public)
Request:
```json
{
  "email": "operator@samosircargo.test",
  "password": "password"
}
```
Response (`200`): Returns `{ "message", "user", "token", "token_type": "Bearer" }`.

### `POST /api/logout` (Auth Required)
Revokes current Sanctum personal access token (`200`).

### `GET /api/user` (Auth Required)
Returns authenticated user profile (`200`).

---

## 2. Public Tracking (No Login Required)

### `GET /api/track/{shipmentNumber}` (Public)
Returns limited shipment tracking details, `eta_evaluation`, `tracking_timeline`, and `active_exceptions` without exposing customer PII (`200`). Case-insensitive shipment number lookup; returns `404` if not found.

---

## 3. GPS IoT Webhook (API Key Auth)

Requires header `X-GPS-API-Key` matching `GPS_WEBHOOK_API_KEY` in `.env`.

### `POST /api/webhook/gps`
Records a single real-time GPS ping (`tracking_source = GPS_REALTIME`, `is_simulation = false`).
```json
{
  "shipment_number": "SC-2026-0001",
  "latitude": -6.2088,
  "longitude": 106.8456,
  "location_name": "Jakarta Hub",
  "speed_kmh": 45.5,
  "heading": 120.0,
  "device_id": "TRUCK-001"
}
```

### `POST /api/webhook/gps/batch`
Records up to 50 GPS pings in a single request (`pings: [...]`).

---

## 4. Dashboard & Reports (Auth Required)

All endpoints below are scoped to the customer's own shipments when accessed by a `CUSTOMER`:
- `GET /api/dashboard/stats` — Summary counts (`total_shipments`, `in_transit`, `delivered`, `delayed`, `created`, `booked`, `picked_up`, `open_exceptions`, `delay_rate`, `exception_rate`)
- `GET /api/dashboard/chart/status` — Shipment counts grouped by lifecycle status
- `GET /api/dashboard/chart/carrier` — Shipment counts grouped by carrier
- `GET /api/dashboard/chart/delay?days=30` — Daily total & delayed shipment trend (7–90 days)
- `GET /api/dashboard/recent-activity?limit=20` — Recent audit logs (**Admin Only**)

---

## 5. Shipments & Shipment Items

### Shipments
- `GET /api/shipments` — List shipments (filters: `search`, `status`, `carrier_id`, `origin_location_id`, `destination_location_id`, `is_delayed`, `date_from`, `date_to`, `sort_by`, `sort_dir`, `per_page`). Customers see only their own shipments.
- `POST /api/shipments` — Create shipment (Admin / Operator Only). Returns `201` with `eta_evaluation`.
- `GET /api/shipments/{shipment}` — Show shipment detail (Owner Customer / Operator / Admin).
- `PUT/PATCH /api/shipments/{shipment}` — Update shipment metadata & recalculate ETA (Admin / Operator Only). Direct `status` change returns `422`.
- `DELETE /api/shipments/{shipment}` — Delete shipment (Admin / Operator Only; non-admin operators cannot delete `DELIVERED` shipments).

### Shipment Items
- `GET /api/shipments/{shipment}/items` — List items for a shipment (Owner Customer / Operator / Admin)
- `POST /api/shipments/{shipment}/items` — Add item to shipment (Admin / Operator Only)
- `GET /api/shipments/{shipment}/items/{item}` — Show single item
- `PUT/PATCH /api/shipments/{shipment}/items/{item}` — Update item (Admin / Operator Only)
- `DELETE /api/shipments/{shipment}/items/{item}` — Delete item (Admin / Operator Only)

---

## 6. Tracking Timeline & Live Tracking

- `GET /api/shipments/{shipment}/tracking` — Chronological timeline, `current_location`, `origin`, `destination`
- `POST /api/shipments/{shipment}/tracking` — Add manual tracking event & enforce lifecycle `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED` (Admin / Operator Only)
- `GET /api/shipments/{shipment}/live-tracking` — Live map state (origin, destination, current position, route points, speed/heading, simulation flag)
- `POST /api/shipments/{shipment}/gps` — Record real-time GPS coordinate from authenticated operator/admin (`tracking_source = GPS_REALTIME`)
- `POST /api/shipments/{shipment}/simulate` — Advance simulation step (`tracking_source = SIMULATION`, `is_simulation = true`)

---

## 7. Exceptions

- `GET /api/shipments/{shipment}/exceptions` — List shipment exceptions (Owner Customer / Operator / Admin)
- `POST /api/shipments/{shipment}/exceptions` — Report exception (Admin / Operator Only)
- `PATCH /api/exceptions/{shipmentException}` — Update exception status `OPEN -> INVESTIGATING -> RESOLVED` (Admin / Operator Only)

---

## 8. Carriers, Locations & External Integrations

### Carriers
- `GET /api/carriers` — List carriers (Auth required)
- `GET /api/carriers/{carrier}` — Carrier detail with shipment count
- `POST /api/carriers` — Create carrier (**Admin Only**)
- `PUT/PATCH /api/carriers/{carrier}` — Update carrier (**Admin Only**)
- `DELETE /api/carriers/{carrier}` — Delete carrier (**Admin Only**; blocked with `422` if shipments exist)

### Locations
- `GET /api/locations` — List locations (Auth required)
- `GET /api/locations/{location}` — Location detail with origin/destination shipment counts
- `POST /api/locations` — Create location (**Admin Only**)
- `PUT/PATCH /api/locations/{location}` — Update location (**Admin Only**)
- `DELETE /api/locations/{location}` — Delete location (**Admin Only**; blocked with `422` if shipments exist)

### External APIs
- `GET /api/external/geocode?q=Singapore` — Nominatim OSM Geocoding lookup
- `GET /api/external/weather?latitude=1.2644&longitude=103.8220` — Open-Meteo current weather snapshot

---

## 9. Notifications (Auth Required, Own Scope)

- `GET /api/notifications?unread_only=1&per_page=15` — List authenticated user's notifications & `unread_count`
- `GET /api/notifications/unread-count` — Get unread notification count
- `POST /api/notifications/mark-all-read` — Mark all unread notifications as read
- `PATCH /api/notifications/{notification}` — Mark a single notification as read
- `DELETE /api/notifications/{notification}` — Delete a notification

---

## 10. Administration (Admin Role Only)

### User Management
- `GET /api/users` — List users (filters: `role`, `search`, `active_only`, `per_page`)
- `POST /api/users` — Create user
- `GET /api/users/{user}` — Show user detail
- `PUT/PATCH /api/users/{user}` — Update user
- `DELETE /api/users/{user}` — Delete user (cannot delete self)
- `PATCH /api/users/{user}/toggle-active` — Toggle `is_active` (cannot deactivate self)

### Audit Logs
- `GET /api/audit-logs` — List audit logs (filters: `action`, `entity_type`, `entity_id`, `user_id`, `date_from`, `date_to`, `search`, `per_page`)
- `GET /api/audit-logs/{auditLog}` — Show single audit log

### Settings
- `GET /api/settings` — List all system settings
- `GET /api/settings/{key}` — Get setting by key
- `PUT /api/settings/{key}` — Create or update setting (`value`, optional `description`)
- `DELETE /api/settings/{key}` — Delete setting by key
