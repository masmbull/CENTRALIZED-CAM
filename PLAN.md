# Centralized CCTV Management System — Research & Implementation Plan

**Project:** Centralized CCTV Management System  
**Location:** `C:\Projects\CENTRALIZED-CAM`  
**Status:** Greenfield (empty repository)  
**Date:** 2026-12-07

---

## A. Existing Repository Analysis

The repository at `C:\Projects\CENTRALIZED-CAM` is empty. There is no existing code, Docker configuration, package manifests, or git history to reuse.

**Implication:** Everything must be built from scratch. No existing working components to preserve; no risk of breaking existing functionality. The implementation plan below defines the full initial structure.

---

## B. Reference Repository Findings

### 1. MediaMTX (https://mediamtx.org/docs/kickoff/introduction)
- Single-binary, zero-dependency media server/media proxy (formerly rtsp-simple-server).
- Ingest: RTSP, RTMP, WebRTC, SRT, MPEG-TS, RTP, HLS.
- Read: WebRTC, HLS, RTSP, RTMP, MPEG-TS, fMP4/MSE.
- Protocol conversion/remuxing automatic; optional re-encoding via FFmpeg.
- Per-path streams; hot-reload config without disconnecting clients.
- Control API (REST) for path/stream management; Prometheus metrics; webhooks/hooks.
- Built-in record (fMP4 or MPEG-TS) and playback of its own recordings.
- Authentication: internal, HTTP, or JWT.
- Security note: the Control API is powerful (can run insecure echo/exec via hooks) and must not be exposed to untrusted clients. Bind admin API to localhost/reverse proxy only.

### 2. go2rtc (https://github.com/AlexxIT/go2rtc)
- Go-based streaming server with ONVIF client, Hikvision ISAPI, Dahua/RTS, vendor-specific adapters (EZVIZ, Reolink, Tapo, Tuya, etc.).
- WebRTC/WHEP output; HLS/MP4/MSE output; RTSP output.
- FFmpeg-based transcoding only when codec mismatch requires it (codec negotiation).
- Browser codec matrix: H264 universal; H265 limited (Chrome 136+, Safari 18+); HLS required for iOS/Safari fallback; WebRTC lowest latency.
- Security: API should be locked down (`allow_paths`, `local_auth`), reverse proxy (Nginx/Caddy) recommended for web UI protection.
- Vendor notes: Dahua reference-quality RTSP/ONVIF; Hikvision uses proprietary ISAPI; cheap/EZVIZ/Reolink RTSP implementations can be buggy (SDP issues).

### 3. Mediamtx-UI (https://github.com/Raed-IT/mediamtx-ui)
- Vue 3 + TypeScript + Pinia reference for a media-server management UI.
- Connection/path management, recording management UI.
- Licence must be inspected before any code reuse; prefer original implementation.

### 4. CamGrid / Camera Dashboard
- Multi-camera video wall, WebRTC streaming, camera inventory, RTSP validation, diagnostics, health monitoring, bulk import.

### 5. ONVIF
- Profile T = media streaming (RTSP media control).
- Profile G = recording search/playback, playback control, storage search.
- Not all devices expose Profile G; vendor adapters required for Dahua/Hikvision.

---

## C. Proposed Architecture

```
┌─────────────┐     RTSP/ONVIF/Vendor     ┌──────────────────┐
│  CCTV DVR/  │◄────────────────────────►│   MediaMTX       │
│  NVR / IPC  │   (VPN tunnel)           │  (streaming SRV)│
└─────────────┘                          └────────┬─────────┘
                                                 │ WebRTC/WHEP/HLS
┌─────────────┐                                  ▼
│   Nginx     │──── HTTPS/WSS ───────────────►│ Vue 3 Frontend│
│ (reverse    │   Auth, API, static assets     │ (Vite + TS)  │
│  proxy + TLS)│                                  │
└─────────────┘                                  │
                                                 │ Axios API calls
┌─────────────┐                                  ▼
│  PostgreSQL │◄──────────────────────────────│ Laravel API │
│  (DB)       │   (auth, inventory, RBAC,      │ (Laravel)   │
└─────────────┘    credentials, events, audit) │             │
                                               │ Laravel     │
                                               │ Queue +     │
                                               │ Scheduler   │
                                               └─────────────┘
```

**Responsibilities:**
- Laravel: auth, RBAC, location/device/camera inventory, encrypted credentials, device integration orchestration, playback session mgmt, audit logging, health-check job dispatch, rate limiting, input validation.
- MediaMTX: stream ingestion from RTSP sources, protocol conversion (RTSP→WebRTC/HLS), WebRTC delivery, optional recording/playback of its own recordings, per-path stream reuse for multi-viewer.
- Nginx: TLS termination, reverse proxy to Laravel (API) + MediaMTX control API (admin-only, internal), static frontend serving, WSS proxy.
- FFmpeg: on-demand transcoding only when browser/codec mismatch requires it (codec passthrough preferred).

**Stream flow (live):**
1. Laravel validates RTSP source, checks user camera permission.
2. Laravel asks MediaMTX Control API to create/start a path sourcing `rtsp://user:pass@device:554/stream` (credentials server-side only).
3. MediaMTX ingests RTSP once (shared upstream); exposes path via WebRTC/WHEP (primary) and HLS (fallback).
4. Frontend requests playback URL from Laravel (signed/short-lived token), then plays via WebRTC client or HLS (`hls.js`/native `<video>`).
5. Multiple viewers on same camera reuse the single MediaMTX upstream path; Laravel tracks active viewers.
6. When no viewers, Laravel stops the MediaMTX path to release the RTSP connection.

**Stream flow (DVR playback):**
1. Frontend requests recording search (camera + date range) via Laravel.
2. Laravel selects the recording adapter (ONVIF Profile G / Dahua / Hikvision / none) based on device type.
3. Adapter queries the device for available recording segments.
4. Laravel returns a timeline of available segments; frontend renders playback timeline.
5. On play, Laravel negotiates segment URL (MediaMTX record playback if centralized, or device/vendor stream URL proxied through Laravel-signed endpoint) and returns a playback session token.
6. Unsupported capability → clear error reported to frontend ("Recording playback not supported by this device").

---

## D. Database ERD (PostgreSQL)

All tables use `uuid` primary keys (`gen_random_uuid()`), `created_at`/`updated_at` timestamptz, soft-delete via `deleted_at` where appropriate.

```
users (id uuid PK, email, name, password_hash, role_id FK, is_active, last_login_at, created_at, updated_at)
roles (id uuid PK, name, description, is_system)
permissions (id uuid PK, name, resource, action, description)
role_permissions (role_id FK, permission_id FK, PK composite)
user_location_permissions (user_id FK, location_id FK, PK composite)
user_camera_permissions (user_id FK, camera_id FK, PK composite)

locations (id uuid PK, company_id FK→locations (self, nullable), name, type (company|building|floor|area), path (ltree), address, created_at, updated_at, deleted_at)
devices (id uuid PK, location_id FK, name, manufacturer, model, type (dvr|nvr|ipc|encoder), ip_address, port, protocol (rtsp|onvif|vendor), onvif_supported bool, recording_capable bool, last_connected_at, last_error text, status (online|offline|error|unknown), health_check_interval_sec, created_at, updated_at, deleted_at)
device_credentials (id uuid PK, device_id FK U1, encrypted_username text, encrypted_password text, encrypted_rtsp_url text, credential_version int, created_at, updated_at)  -- secrets isolated
cameras (id uuid PK, device_id FK, location_id FK, name, channel int, mainstream_url_ref text, substream_url_ref text, supported_protocols text[], recording_capable bool, connection_status, streaming_status, last_health_check_at, notes, created_at, updated_at, deleted_at)
camera_streams (id uuid PK, camera_id FK, stream_type (main|sub), mediamtx_path text, webrtc_endpoint text, hls_endpoint text, active_viewers int default 0, is_active bool, last_started_at, last_stopped_at, created_at, updated_at)
recording_sources (id uuid PK, camera_id FK, source_type (centralized|dvr_nvr|onvif_g|vendor), adapter_type (none|onvif_g|dahua|hikvision), device_id FK, config jsonb, created_at, updated_at)
playback_sessions (id uuid PK, camera_id FK, user_id FK, source_id FK, status (active|completed|failed), started_at, ended_at, segment_url text, token text, created_at)
health_checks (id uuid PK, target_type (device|camera|stream|mediamtx), target_id uuid, status (ok|warning|error), latency_ms, error_message, checked_at, created_at)
system_events (id uuid PK, event_type, severity, source, message, actor_id FK nullable, camera_id FK nullable, device_id FK nullable, location_id FK nullable, metadata jsonb, created_at)
audit_logs (id uuid PK, user_id FK nullable, action, resource_type, resource_id, old_values jsonb, new_values jsonb, ip_address, user_agent, created_at)
```

**Indexes:** FK columns, `locations.path` (ltree GIST), `devices.ip_address`, `cameras.device_id`, `cameras.location_id`, `health_checks.checked_at`, `system_events.created_at`, `audit_logs.created_at`, `audit_logs.user_id`.

**Security:** `device_credentials` isolated; never joined into camera/device responses to frontend. Passwords/RTSP credentials encrypted at rest (Laravel encryption, APP_KEY).

---

## E. Docker Service Topology (`docker-compose.yml`)

| Service | Image | Ports | Role |
|---|---|---|---|
| `app` | `php:8.2-fpm` (+ composer, pdo_pgsql) | 9000 | Laravel API (FPM) |
| `worker` | same as app | — | Laravel queue worker (health checks, jobs) |
| `scheduler` | same as app | — | `php artisan schedule:work` (cron) |
| `queue-listener` | same | — | `php artisan queue:work` |
| `nginx` | `nginx:alpine` | 80, 443 | Reverse proxy + TLS termination |
| `postgres` | `postgres:15-alpine` | 5432 | Database |
| `redis` | `redis:7-alpine` | 6379 | Queue/cache/sessions driver |
| `mediamtx` | `bluenviron/mediamtx:latest` | 8554 (RTSP), 8889 (HTTP control/API), 8889 WebRTC | Streaming server |
| `frontend` | `node:20-alpine` (build) + nginx serve | — | Vite-built static assets served by nginx |

**Networks:** `cctv-frontend` (nginx↔app/frontend), `cctv-backend` (app↔postgres/redis/mediamtx). MediaMTX control API bound to internal network only; exposed to nginx via internal reverse proxy with admin auth.

**Volumes:** postgres data, mediamtx recordings/config, nginx certbot (Let's Encrypt), app storage/logs.

**Environment:** `.env` for APP_KEY, DB credentials, Redis, MediaMTX API URL, MediaMTX admin secret, ENCRYPTION_KEY.

---

## F. API Endpoint Specification (Laravel)

All API under `/api`, versioned implicitly. Auth via Sanctum/stateful sessions + CSRF for web, or Sanctum tokens for SPA. Rate-limit auth and sensitive routes.

### Auth
- `POST /api/auth/login`
- `POST /api/auth/logout`
- `POST /api/auth/refresh`
- `GET /api/auth/me`
- `GET /api/auth/login-history` (audit)

### Locations (hierarchical)
- `GET /api/locations` (tree + stats)
- `POST /api/locations`
- `GET /api/locations/{id}`
- `PATCH /api/locations/{id}`
- `DELETE /api/locations/{id}`
- `GET /api/locations/{id}/cameras`
- `GET /api/locations/{id}/devices`

### Devices
- `GET /api/devices` (filter by location, type, status)
- `POST /api/devices` (register; credentials stored encrypted, never returned)
- `GET /api/devices/{id}`
- `PATCH /api/devices/{id}`
- `DELETE /api/devices/{id}`
- `POST /api/devices/{id}/test-connection` (job → health check)
- `POST /api/devices/{id}/discover-channels` (ONVIF/vendor)
- `POST /api/devices/bulk-import` (CSV/JSON)
- `GET /api/devices/{id}/health` (latest health checks)

### Cameras
- `GET /api/cameras` (permission-filtered)
- `POST /api/cameras`
- `GET /api/cameras/{id}`
- `PATCH /api/cameras/{id}`
- `DELETE /api/cameras/{id}`
- `GET /api/cameras/{id}/streams` (stream config, credentials excluded)
- `POST /api/cameras/{id}/stream/start` (allocate MediaMTX path)
- `POST /api/cameras/{id}/stream/stop` (release path)
- `GET /api/cameras/{id}/playback-url` (signed, short-lived)
- `GET /api/cameras/{id}/recordings` (timeline via adapter)

### Streaming / MediaMTX orchestration (server-side)
- `GET /api/streams/active` (active paths/viewer counts)
- `POST /api/streams/{path}/proxy` (internal MediaMTX control proxy, admin only)

### Recording Playback
- `GET /api/recordings/search?camera_id=&start=&end=` (adapter-driven timeline)
- `POST /api/playback/sessions` (create session)
- `GET /api/playback/sessions/{id}`

### Health Monitoring
- `GET /api/health/devices`
- `GET /api/health/cameras`
- `GET /api/health/mediamtx`
- `POST /api/health/check-now` (trigger ad-hoc job)

### Events / Audit
- `GET /api/events` (system events, filterable)
- `GET /api/audit-logs` (admin/operator)

### Users & RBAC
- `GET /api/users`, `POST /api/users`, `PATCH /api/users/{id}`, `DELETE /api/users/{id}`
- `GET /api/roles`, `POST /api/roles`, ...
- `GET /api/permissions`
- `GET /api/users/{id}/location-permissions`, `POST ...`
- `GET /api/users/{id}/camera-permissions`, `POST ...`

**Security rule:** No endpoint returns RTSP URLs with credentials, device passwords, or MediaMTX admin credentials. `device_credentials` table excluded from all public serializers.

---

## G. ONVIF & Vendor Integration Strategy

**Integration layer (Laravel):**
- `DeviceIntegration` abstract contract: `testConnection()`, `discoverChannels()`, `searchRecordings(camera, start, end)`, `getRecordingSegmentUrl(...)`.
- Adapters registered in a container map keyed by manufacturer/model/protocol:
  - `OnvifAdapter` — ONVIF Profile T (media/streaming) + Profile G (recording search) where supported. Uses ONVIF SOAP client (guzzle + XML). Discovers RTSP media URLs via `GetStreamUri`/`GetProfiles`.
  - `DahuaAdapter` — Dahua CGI/ISAPI-like endpoints; RTSP `rtsp://user:pass@ip:554/cam/realmonitor?channel=X&subtype=0`. Recording search via Dahua playback/search APIs where available.
  - `HikvisionAdapter` — Hikvision ISAPI (`/ISAPI/Streaming/channels/X`, `/ISAPI/ContentMgmt/search` for recordings). RTSP `rtsp://user:pass@ip:554/Streaming/Channels/X01`.
  - `GenericRtspAdapter` — RTSP URL validation via FFmpeg probe; no channel discovery or recording search.

**Device registration flow:**
1. Admin submits device (IP, port, manufacturer, protocol, credentials).
2. Credentials encrypted and stored in `device_credentials`; never returned.
3. Laravel dispatches `TestDeviceConnection` job → adapter `testConnection()` → attempts RTSP/ONVIF handshake, records latency, populates `devices.status`, `last_error`.
4. On success, `DiscoverChannels` job → adapter discovers channels → creates `cameras` rows (channel, mainstream/substream refs) assigned to location.
5. Status refreshed by scheduled health checks.

**Assumptions & limits:** ONVIF Discovery (Probe) requires multicast/WS-Discovery on the VPN subnet — not guaranteed across all VPN topologies; fallback to manual IP registration. Recording search (Profile G) only where device supports it; otherwise report limitation clearly.

---

## H. Streaming & Playback Feasibility Analysis

| Capability | Feasibility | Notes |
|---|---|---|
| Live RTSP ingestion | High | MediaMTX native RTSP client; single upstream shared across viewers. |
| WebRTC/WHEP browser playback | High | MediaMTX native WebRTC; lowest latency; H264 universal. |
| HLS fallback | High | MediaMTX HLS output; required for Safari/iOS; higher latency (~6-30s). |
| Codec passthrough | High (H264/AAC) | Avoid FFmpeg unless codec mismatch (e.g. H265 on unsupported browser, PCMA audio). |
| Multi-viewer stream reuse | High | One MediaMTX path per camera; frontend viewers attach to same path. |
| Stream lifecycle (start/stop on demand) | High | MediaMTX Control API `startPath`/`stopPath`; Laravel orchestrates. |
| Centralized recording | Medium | MediaMTX record to fMP4/MPEG-TS; playback of its own recordings supported. |
| DVR/NVR recording playback | Low–Medium | Requires ONVIF Profile G or vendor APIs; not universal; adapter per vendor. |
| Playback timeline (play/pause/seek/speed) | Medium | Depends on adapter segment URLs; centralized recordings easiest. |
| Audio | Medium | RTSP audio codec must map to browser (PCMA/PCMU→WebRTC OK; AAC OK; transcoding via FFmpeg if needed). |
| Two-way audio | Low | Out of scope for Phase 1–2; can be added later via WebRTC data/audio. |

**Decision:** MediaMTX as primary streaming server (per stack mandate). go2rtc findings used as reference only (codec matrix, vendor quirks); not introduced as an additional dependency to avoid overlapping streaming implementations.

**Unresolved:** Exact RTSP URL path per camera model/manufacturer (e.g. Dahua `/cam/realmonitor?channel=1&subtype=0`, Hikvision `/Streaming/Channels/101`). Must be configured per device or discovered via ONVIF `GetStreamUri`.

---

## I. Security Considerations

- **Encrypted credentials at rest:** `device_credentials` encrypted with Laravel `encrypt()` (APP_KEY). Isolated table; excluded from API resources.
- **HTTPS:** Nginx TLS termination (Let's Encrypt certbot) in Docker Compose; HSTS.
- **Authentication:** Laravel Sanctum; password hashing (bcrypt/argon2); login rate limiting; failed-login lockout.
- **Authorization:** Gate/Policy per resource; location-level and camera-level permissions; middleware enforces `can:view,camera`.
- **Camera-level access control:** Frontend only receives cameras the user has `view` permission on; backend enforces on every camera/stream endpoint.
- **Audit logs:** `audit_logs` + `system_events` for all mutations, auth events, stream start/stop, playback sessions.
- **Rate limiting:** `throttle` middleware on auth, device test-connection, recording search.
- **Input validation:** Form requests; IP allowlists for device registration (VPN subnet only); URL validation for RTSP.
- **MediaMTX admin API:** Not exposed publicly; bound to internal Docker network; Nginx proxies only to Laravel; Laravel proxies to MediaMTX with admin secret for stream ops.
- **No credential leakage:** RTSP URLs never returned to frontend; credentials never logged (Laravel logging redacted; disable `APP_DEBUG` in prod).
- **Network:** Device RTSP ports (554, etc.) never exposed to public internet; all access via VPN or Nginx reverse proxy + auth.

---

## J. Phased Implementation Plan

### Phase 1 — Foundation & Inventory (working functionality + tests before Phase 2)
- Docker Compose: app, worker, scheduler, nginx, postgres, redis, mediamtx.
- Laravel API: auth (login/logout/me), RBAC (roles/permissions), locations (CRUD + tree), devices (CRUD + encrypted credentials), cameras (CRUD).
- Vue 3 + Vite + TS + Pinia + Tailwind + shadcn-vue; router; axios instance with auth interceptors.
- Login page, protected routes, RBAC-aware navigation.
- Tests: Pest/PHPUnit for auth, locations, devices, cameras; Vitest + Testing Library for frontend auth + location forms.
- Exit criteria: admin can register location → device → camera; RTSP credentials never in responses; backend tests pass.

### Phase 2 — MediaMTX + Live Monitoring
- MediaMTX integration service (Laravel): create/start/stop paths via Control API; track `camera_streams` + active viewers.
- RTSP source validation job (FFmpeg probe or MediaMTX path probe).
- Live monitoring page: 1×1, 2×2, 3×3, 4×4 layouts; fullscreen; online/offline indicator; loading/reconnection; stream recovery; favorite cameras; mainstream/substream; responsive dark UI.
- WebRTC primary / HLS fallback playback components.
- Stream lifecycle: stop unused paths, release RTSP connections.
- Tests: MediaMTX path lifecycle, stream start/stop, frontend wall layouts, playback component.
- Exit criteria: authorized user watches actual live feed in browser; multiple cameras simultaneous; failed streams show accurate errors.

### Phase 3 — ONVIF + Vendor Adapters + DVR Playback
- ONVIF Profile T client (streaming URI discovery); Profile G recording search where supported.
- Dahua adapter, Hikvision (ISAPI) adapter, generic RTSP adapter.
- Recording timeline UI; search by camera/date/time-range; play/pause/seek; graceful unavailable-period handling.
- Clear "recording playback not supported" reporting.
- Tests: adapter unit tests (mocked device responses), playback timeline, search.
- Exit criteria: DVR/NVR playback works through ≥1 supported adapter; unsupported capability clearly reported.

### Phase 4 — Health Monitoring, Events, RBAC hardening
- Laravel Scheduler + Queue: periodic device/camera/stream/MediaMTX health checks; configurable interval; avoid duplicate RTSP connections (reuse single probe).
- `system_events`, `health_checks`, error history.
- Events page; location/camera statistics on dashboard.
- User management, location/camera permissions, login history, audit logs.
- Tests: health-check jobs, event emission, permission enforcement.
- Exit criteria: health monitoring runs on schedule; RBAC enforced end-to-end; audit logs complete.

### Phase 5 — Optimization & Hardening
- Bandwidth: substation for tile walls, codec passthrough, stream reuse metrics.
- Performance: DB indexes, query eager-loading, queue concurrency.
- Production hardening: Nginx rate limiting, TLS, non-Debug env, log rotation, backup strategy for postgres/recordings.
- Documentation: deployment runbook, env reference, adapter support matrix.
- Tests: full suite + load smoke test (multi-viewer).
- Exit criteria: Docker deployment works from documented instructions; acceptance criteria met.

---

## K. Identified Risks & Unresolved Dependencies

| Risk | Category | Mitigation |
|---|---|---|
| RTSP URL path varies by camera model/vendor | Integration | Per-device configurable mainstream/substream URL refs; ONVIF `GetStreamUri` discovery; document known paths (Dahua/Hikvision). |
| ONVIF Profile G not universal | Playback | Vendor adapters (Dahua/Hikvision); clear "unsupported" reporting; fallback to centralized recordings only. |
| WS-Discovery/ONVIF Probe may not traverse VPN | Discovery | Manual IP registration as primary; discovery as best-effort optional. |
| H265 / unsupported audio codecs in browser | Streaming | Codec passthrough for H264/AAC; FFmpeg transcoding only on mismatch; HLS fallback for Safari/iOS. |
| MediaMTX Control API security | Security | Bind to internal network; Laravel-mediated access; admin secret; never expose to browsers. |
| Credential handling / logs | Security | Encrypt at rest; redact logs; `APP_DEBUG=false` prod; never return credentials to frontend. |
| Real device testing access | Validation | Acceptance criteria 5, 10 require actual CCTV devices; plan for lab/test devices or VPN-accessible test cameras. |
| WebRTC STUN/TURN across VPN | Streaming | Test WebRTC over VPN; add TURN if NAT traversal fails. |

### Implementable immediately (no device needed)
A, B (analysis), C–E (architecture/ERD/Docker/endpoints), G (adapter interfaces), J Phase 1 (foundation, auth, inventory, Docker), security foundations, tests with mocks.

### Requiring actual device testing
RTSP path validation per camera model, live stream playback, stream recovery/reconnect, WebRTC over VPN, health-check latency, multi-viewer bandwidth.

### Requiring vendor APIs/SDKs
ONVIF Profile G recording search, Dahua/Hikvision recording search & playback, channel discovery, vendor-specific PTZ (out of scope).

### Cannot be guaranteed across all manufacturers
Universal recording playback, universal ONVIF conformance, RTSP URL patterns, audio codec support, WebRTC support on embedded/old cameras.

---

**Next step:** Await approval of this plan before scaffolding the repository and writing code. No substantial architectural changes will be made without sign-off.
