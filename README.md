# Centralized CCTV Management System

Production-oriented, self-hosted, centralized CCTV management and monitoring web application.

## Technology Stack

**Frontend:** Vue 3, TypeScript (strict), Vite, Composition API (`<script setup>`), Vue Router, Pinia, Tailwind CSS, shadcn-vue, Axios, VueUse.

**Backend:** Laravel API, PostgreSQL, Laravel Queue, Laravel Scheduler, REST API, WebSocket.

**Streaming Infrastructure:** MediaMTX (streaming server), FFmpeg (stream processing), WebRTC/WHEP (primary playback), HLS (fallback), RTSP (source protocol).

**Device Integration:** ONVIF (Profile T, Profile G), Dahua adapter, Hikvision adapter, Generic RTSP adapter.

**Deployment:** Docker, Docker Compose, Nginx reverse proxy, HTTPS.

## Repository Branching

- `DEVELOPMENT` — integration branch. All changes must land here first.
- `main` — release/deployment branch. Only the repository owner manually merges from
  `DEVELOPMENT`; no direct pushes or automatic merges.

See [BRANCHING.md](./BRANCHING.md) for the required workflow and GitHub protection rules.

## Security

Sensitive credentials and secrets must never be committed. This repository is enrolled with the
`https://github.com/Sultonisky/keep-it-out-of-git` security scanning integration to prevent
accidental secret leakage.

See `SECURITY.md` for the full security policy.

## Getting Started

The Docker Compose setup below is intended for a trusted local network. It runs the Vue
frontend with Vite's development server; do not expose port 5173 to the public internet.

```bash
# Clone into a directory owned by your normal server user (not with sudo).
cd ~
git clone https://github.com/masmbull/CENTRALIZED-CAM.git CENTRALIZED-CAM
cd ~/CENTRALIZED-CAM

# Use the active development branch
git switch DEVELOPMENT

# Copy environment files
cp .env.example .env
cp infra/mediamtx/media-mtx.example.yml infra/mediamtx/media-mtx.yml

# Edit .env before starting: set APP_URL to the server's LAN address,
# change DB_PASSWORD and MEDIAMTX_API_PASSWORD, and allow your camera subnet.

# Build and start services (PHP and Node dependencies are installed in the images)
docker compose config --quiet
docker compose up -d --build

# Generate the Laravel key, then migrate and seed the database
docker compose exec app php artisan key:generate --force
docker compose exec app php artisan migrate --seed
```

Open the frontend at `http://<server-lan-ip>:5173`. Nginx on port 80 serves the API
that the Vite development server proxies to. Allow ports 5173 and 80 only on the local
network. The host does not need `npm install` or `npm run build` for this Compose setup.

## CI/CD

The `CI` workflow runs backend tests, frontend type-check/build, Compose validation,
and builds both container images. Pull requests and pushes to `DEVELOPMENT` only
validate/build; they do not publish images or deploy. After `DEVELOPMENT` is merged to
`main`, a successful `CI` run publishes commit-SHA images to GHCR. A separate
`Deploy production` workflow then deploys those exact images to the self-hosted Linux
x64 runner, runs Laravel migrations, and checks `/up` and the frontend response.
Deployment is not triggered by pull requests or pushes to `DEVELOPMENT`.

One-time GitHub setup:

1. Keep the self-hosted runner on the Docker server and verify its service account can
   run `docker compose`. The workflow expects the standard `self-hosted`, `linux`, and
   `x64` runner labels.
2. Create the GitHub Actions environment named `production`, restrict it to the `main`
   branch, and add the `DEPLOY_ENV_FILE` secret with the complete runtime `.env`
   contents. Set `APP_ENV=production`, `APP_DEBUG=false`, and replace all default
   passwords. Generate an initial key with
   `echo "APP_KEY=base64:$(openssl rand -base64 32)"` and keep that key persistent. The
   workflow rejects a blank key, default passwords, and debug mode. It writes the
   secret to a mode-600 `.env` file on the runner; it is never committed.
3. Optionally add `MEDIAMTX_CONFIG` as an environment secret containing the complete
   MediaMTX YAML configuration. If omitted, the example config is used.
4. Protect `main` and require reviewed merges from `DEVELOPMENT`. The deployment
   deliberately does not run on `DEVELOPMENT` or pull requests.
5. If the repository accepts untrusted pull requests, restrict the self-hosted runner
   through an organization runner group to `Deploy production` from `main`. A
   repository-level runner in a public repository can be targeted by a malicious PR
   that changes workflow files; if workflow-level runner restrictions are unavailable,
   keep the repository private or deploy through an isolated runner instead.

No separate registry password is needed: the workflows publish and pull GHCR images
using the repository-scoped `GITHUB_TOKEN`. Use **Actions → Deploy production → Run
workflow** on `main` to trigger a manual deployment after the environment is configured.

For a brand-new database, run `docker compose exec app php artisan db:seed --force`
once after the first deployment to create the initial admin and demo records. The
current seeder uses `admin@cctv.local` / `admin123`; change that password immediately.
Do not run the seeders on every deployment because the demo-data seeder is not
idempotent.

## Implementation Phases

See `PLAN.md` for the detailed phased implementation plan, architecture, ERD, and API specification.

## License

Proprietary — internal use only.
