# Centralized CCTV Management System

Self-hosted, centralized CCTV management and monitoring web application.

## Technology Stack

**Frontend:** Vue 3, TypeScript (strict), Vite, Composition API (`<script setup>`), Vue Router, Pinia, Tailwind CSS, shadcn-vue, Axios, VueUse.

**Backend:** Laravel API, PostgreSQL, Laravel Queue, Laravel Scheduler, REST API, WebSocket.

**Streaming Infrastructure:** MediaMTX (streaming server), FFmpeg (stream processing), WebRTC/WHEP (primary playback), HLS (fallback), RTSP (source protocol).

**Device Integration:** ONVIF (Profile T, Profile G), Dahua adapter, Hikvision adapter, Generic RTSP adapter.

**Deployment:** Docker, Docker Compose, Nginx reverse proxy. TLS must be configured
separately before exposing the service beyond a trusted LAN.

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

## Local Development

The Compose setup below is for development and trusted LAN testing. It serves the Vue
frontend with Vite's development server. Do not expose port 5173 or the streaming
services to the public internet.

```bash
git clone https://github.com/masmbull/CENTRALIZED-CAM.git
cd CENTRALIZED-CAM
git switch DEVELOPMENT

cp .env.example .env
cp infra/mediamtx/media-mtx.example.yml infra/mediamtx/media-mtx.yml
# Edit .env: set APP_URL, strong DB_PASSWORD and MEDIAMTX_API_PASSWORD,
# and ALLOWED_DEVICE_SUBNET to the network your server is allowed to reach.

docker compose config --quiet
docker compose up -d --build
docker compose exec app php artisan key:generate --force
docker compose exec app php artisan migrate --seed
```

Open `http://<server-lan-ip>:5173`. Nginx on host port 8080 serves the API used by the
Vite proxy. Dependencies are installed in the images; the host does not need `npm install`.
The development seed includes demo data and must not be used as the production bootstrap.

## First Production Deployment

Production deployment is intended for a **trusted local network**. The current frontend
container runs Vite's development server, and the checked-in Nginx configuration does
not enable TLS. Do not expose this setup directly to the public internet. For remote
access, put it behind a properly secured VPN or reverse proxy with HTTPS and restrict
access to the MediaMTX ports.

### 1. Prepare the Linux server

Use the Linux x64 machine that will host the application and has network access to the
NVRs/cameras. Install Docker Engine and the Docker Compose v2 plugin using Docker's
[official instructions](https://docs.docker.com/engine/install/), then verify:

```bash
docker --version
docker compose version
```

The server must be able to make outbound connections to each device's configured
ONVIF/HTTP(S) and RTSP ports. Allow inbound access only from the trusted LAN. By default,
the Compose stack publishes TCP ports 8080, 8443, 5173, 8554, and 8889; 5173 is the
frontend, 8080 is the API, 8554 is RTSP, and 8889 is used by MediaMTX/WebRTC. Port 8443
is mapped, but TLS is not configured by the current Nginx file. The API uses host port
8080 by default to avoid conflicts with existing services on port 80; set the GitHub
production environment variable `NGINX_HTTP_PORT` to choose another available port.
Restrict these ports to the trusted LAN with the host firewall; do not port-forward
them from the internet.

### 2. Install the self-hosted runner on that server

In the GitHub repository, open **Settings → Actions → Runners → New self-hosted runner**.
Choose Linux x64 and follow the current GitHub-provided download/configuration
commands. In the runner directory, install and start it as a service so it is available
after reboots:

```bash
sudo ./svc.sh install "$(whoami)"
sudo ./svc.sh start
sudo ./svc.sh status
```

The runner's service account must be able to run `docker compose` and access the Docker
daemon. The deployment workflow expects the default `self-hosted`, `linux`, and `x64`
labels.

If this is a public repository, treat runner access as a security boundary: untrusted
pull requests must not be able to execute on the production server. Restrict the
runner group to the deployment workflow, keep the `production` environment limited to
`main`, or use a private repository and an isolated runner.

### 3. Configure GitHub Actions

1. In **Settings → Environments**, create an environment named `production` and limit
   it to the `main` branch.
2. In **Settings → Actions → General**, allow the workflow to publish packages
   (read/write package permissions). The workflow uses `GITHUB_TOKEN`; no separate
   GHCR password is needed.
3. No environment secret is required for the first deployment. The workflow generates
   a production `.env` with a persistent Laravel key and unique database/MediaMTX
   passwords, and stores it with owner-only permissions at
   `~/.config/centralized-cam/.env` on the runner host. Back up this file; losing it
   can prevent access to the database and encrypted device credentials.
4. Optionally add `APP_URL`, `ALLOWED_DEVICE_SUBNET`, and `NGINX_HTTP_PORT` as
   environment variables if automatic server-IP detection, the example subnet, or the
   default API port is not right for your network. The workflow also accepts an
   optional `DEPLOY_ENV_FILE` environment secret as a full `.env` override. Never
   commit that file or paste secrets into issues/chat.
5. Optionally add `MEDIAMTX_CONFIG` as an environment secret containing the complete
   MediaMTX YAML configuration. If omitted, the example configuration is deployed.
6. Protect `main` so only you can merge to it, and require CI to pass. Follow
   [BRANCHING.md](./BRANCHING.md): changes go to `DEVELOPMENT`; only you merge them to
   `main`.

If you choose to provide `DEPLOY_ENV_FILE`, use all variables from `.env.example` and
at minimum set:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=http://<server-lan-ip>:8080
APP_KEY=base64:<generated-key>
DB_PASSWORD=<unique-long-random-password>
MEDIAMTX_API_PASSWORD=<different-unique-long-random-password>
ALLOWED_DEVICE_SUBNET=<your-camera-network-cidr>
```

The generated `APP_KEY` and database password must remain unchanged across deployments.
Laravel uses the key to encrypt saved device credentials. If you provide a custom
`.env`, generate the key with `printf 'base64:%s\n' "$(openssl rand -base64 32)"` and
replace all example passwords.

### 4. Deploy the first release

Once the runner and secrets are ready, the release flow is:

1. Changes are pushed to `DEVELOPMENT` and CI validates them.
2. You review and merge `DEVELOPMENT` into `main`.
3. CI tests the `main` commit and publishes both Docker images to GHCR.
4. On successful CI, **Deploy production** runs on the self-hosted server. It reuses
   the persistent configuration (or the optional GitHub secret), pulls the exact
   images for that commit, starts the services, runs database migrations, creates the
   initial admin if needed, and checks the API/frontend health.

No manual `git clone`, `npm install`, or image build is required on the production
server. For a retry, open **Actions → Deploy production → Run workflow** and select
`main`. Never run deployment from `DEVELOPMENT`.

### 5. Sign in for the first time

The deployment automatically creates the roles and initial admin only when the
database has no users. It does not insert demo cameras. Sign in at
`http://<server-lan-ip>:5173` with `admin@cctv.local` / `admin123`, then immediately
change the password in the user-management screen. Do not run the full `db:seed`
command on production; it also inserts sample data.

### 6. Verify and operate

```bash
curl -fsS http://127.0.0.1:8080/up
curl -I http://127.0.0.1:5173/
docker ps
docker logs --tail=100 cctv-app
```

Open `http://<server-lan-ip>:5173` from a machine on the trusted LAN. Add an NVR using
the address and ONVIF/HTTP port reachable **from the server**, not just from your PC.
Keep the Docker volumes `postgres_data`, `redis_data`, and `mediamtx_recordings`; do
not use `docker compose down -v` on a server with data. Back up PostgreSQL and
recordings separately.

### Troubleshooting

- **Deploy workflow cannot reach Docker:** check the runner service account can run
  `docker compose ps` without an interactive prompt, and confirm the runner is online.
- **GHCR pull denied:** check the workflow has package read permission and that
  repository Actions settings allow package access.
- **App does not start:** check the deployment configuration and inspect
  `docker logs cctv-app`.
- **NVR connection test fails:** confirm the server (not only your workstation) can
  route to the NVR and reach its configured HTTP/ONVIF port and RTSP port. Check
  firewall rules and the NVR's ONVIF account/permissions.
- **Frontend/API health check fails:** inspect `docker ps` and the `cctv-frontend`,
  `cctv-nginx`, and `cctv-app` logs. The deployment workflow also prints these logs
  when its health check fails.

## CI/CD

The `CI` workflow runs backend tests, frontend type-check/build, Compose validation,
and builds both images. Pull requests and pushes to `DEVELOPMENT` validate but do not
publish images or deploy. Only a successful CI run for `main` publishes commit-SHA
images to GHCR and triggers `Deploy production`; the deploy workflow runs migrations
and health checks on the self-hosted Linux x64 runner.

## Implementation Phases

See `PLAN.md` for the detailed phased implementation plan, architecture, ERD, and API specification.

## License

Proprietary — internal use only.
