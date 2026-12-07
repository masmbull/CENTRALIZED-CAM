# Centralized CCTV Management System

Production-oriented, self-hosted, centralized CCTV management and monitoring web application.

## Technology Stack

**Frontend:** Vue 3, TypeScript (strict), Vite, Composition API (`<script setup>`), Vue Router, Pinia, Tailwind CSS, shadcn-vue, Axios, VueUse.

**Backend:** Laravel API, PostgreSQL, Laravel Queue, Laravel Scheduler, REST API, WebSocket.

**Streaming Infrastructure:** MediaMTX (streaming server), FFmpeg (stream processing), WebRTC/WHEP (primary playback), HLS (fallback), RTSP (source protocol).

**Device Integration:** ONVIF (Profile T, Profile G), Dahua adapter, Hikvision adapter, Generic RTSP adapter.

**Deployment:** Docker, Docker Compose, Nginx reverse proxy, HTTPS.

## Repository Branching

- `DEVELOPMENT` — active development branch. All work targets this branch first.
- `main` — protected production release branch. Do **not** push directly without approval.

## Security

Sensitive credentials and secrets must never be committed. This repository is enrolled with the
`https://github.com/Sultonisky/keep-it-out-of-git` security scanning integration to prevent
accidental secret leakage.

See `SECURITY.md` for the full security policy.

## Getting Started

```bash
# Clone the repository
git clone https://github.com/masmbull/CENTRALIZED-CAM.git
cd CENTRALIZED-CAM

# Checkout development branch (default)
git checkout DEVELOPMENT

# Copy environment files
cp .env.example .env
cp infra/mediamtx/media-mtx.example.yml infra/mediamtx/media-mtx.yml

# Build and start services
docker compose up -d --build

# Run backend migrations and seeders
docker compose exec app php artisan migrate --seed

# Install frontend dependencies and build
npm install
npm run build
```

## Implementation Phases

See `PLAN.md` for the detailed phased implementation plan, architecture, ERD, and API specification.

## License

Proprietary — internal use only.
