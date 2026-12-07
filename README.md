# mdrrmo-api

PHP REST API of the **MDRRMO Disaster & Emergency Response System** – Municipality of Malitbog, Southern Leyte.
It receives emergency reports from the **MDRRMO Constituents Website** (Hatchable), validates them and stores them in
**Render PostgreSQL + PostGIS** (`public.emergency_incidents`). The **MDRRMO Command Center** reads them from `list.php`.

```
Constituent's phone → Hatchable Constituents Website → PHP REST API on Render → PostgreSQL + PostGIS (mdrrmo-postgres)
```

## Repository structure
```
mdrrmo-api/
├── public/                        ← copied to /var/www/html (web root)
│   ├── index.php                  ← "Malitbog MDRRMO API is running."
│   └── api/
│       ├── incidents/create.php   ← POST new emergency report
│       ├── incidents/list.php     ← GET reports (newest first)
│       ├── incidents/view.php     ← GET one report ?id=1
│       ├── incidents/update_status.php ← POST status change (Command Center)
│       └── assistant/chat.php     ← POST AI Emergency Assistant (OpenAI, server-side)
├── src/                           ← copied to /var/www/src (NOT public)
│   ├── db_connection.php          ← getDatabaseConnection() using DATABASE_URL
│   ├── database.php               ← CORS, JSON helpers, validation lists
│   └── schema.sql                 ← table definition (same as sql/04)
├── sql/                           ← pgAdmin 4 scripts for Part 7 / Part 8
│   ├── 01_test_connection.sql  02_check_postgis.sql  03_enable_postgis.sql
│   └── 04_create_table.sql     05_verify_columns.sql  06_view_reports.sql
├── Dockerfile  .dockerignore  .gitignore  README.md
└── test-db.php                    ← optional connection test on your laptop
```

## Render settings (mdrrmo-api → Environment)
| Key | Value |
|---|---|
| `DATABASE_URL` | **Internal Database URL** of `mdrrmo-postgres` (required) |
| `ALLOWED_ORIGINS` | Your Hatchable site URLs, comma-separated, e.g. `https://mdrrmo-constituents-xxxx.hatchable.site,https://mdrrmo-command-xxxx.hatchable.site` (empty = all origins allowed) |
| `OPENAI_API_KEY` | Optional – enables the AI Emergency Assistant. OpenAI API billing is separate from a ChatGPT subscription. |
| `OPENAI_MODEL` | Optional – default `gpt-4o-mini` |
| `ADMIN_KEY` | Optional – if set, `update_status.php` requires header `X-Admin-Key` |

Never put the database password or API keys in GitHub, HTML or JavaScript.

## API contract
**POST `/api/incidents/create.php`** – `multipart/form-data`

| Field | Required | Rule |
|---|---|---|
| `emergency_type` | yes | Flood, Fire, Landslide, Road Accident, Medical Emergency, Storm/Typhoon, Earthquake, Other |
| `description` | yes | up to 5000 characters |
| `persons_affected` | yes | whole number ≥ 0 |
| `latitude` | yes | −90 to 90 |
| `longitude` | yes | −180 to 180 |
| `gps_accuracy` | no | number ≥ 0 (meters) |
| `photo` | no | JPEG/PNG/WEBP/GIF ≤ 5 MB – validated only, **not stored** (`photo_path` stays NULL) |

Success `201`: `{ "success": true, "message": "Emergency report submitted successfully.", "incident_id": 12, "reported_at": "2026-12-07T12:36:39+08:00" }`
Validation error `422`: `{ "success": false, "message": "...", "errors": { "field": "reason" } }`

**GET `/api/incidents/list.php`** – `?status=`, `?type=`, `?limit=` (default 100, max 500), `?format=geojson`
→ `{ "success": true, "message": "Emergency reports retrieved successfully.", "count": N, "data": [ ... ] }`

**GET `/api/incidents/view.php?id=1`** → `{ "success": true, "data": { ... } }` (404 `Incident not found.`)

**POST `/api/incidents/update_status.php`** – `{ "id": 1, "status": "reported | under_assessment | dispatched | resolved" }`

## Test with curl
```bash
curl https://YOUR-API.onrender.com/
curl -X POST https://YOUR-API.onrender.com/api/incidents/create.php \
  -F emergency_type=Flood -F "description=TEST ONLY flood report" -F persons_affected=2 \
  -F latitude=10.1712 -F longitude=124.9886 -F gps_accuracy=10
curl https://YOUR-API.onrender.com/api/incidents/list.php
```
