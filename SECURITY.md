# Security Policy

## Supported Versions

| Version | Supported | Branch |
|---------|-----------|--------|
| 1.0.x   | :white_check_mark: | DEVELOPMENT |

## Reporting a Vulnerability

Please disclose security vulnerabilities responsibly. Do not open public issues for security
concerns. Contact the project maintainer directly.

## Secret Prevention

This repository is enrolled with `https://github.com/Sultonisky/keep-it-out-of-git` to scan for
and prevent accidental commitment of secrets, credentials, API keys, and private keys.

Never commit:
- `.env` files containing real values
- `APP_KEY`, database passwords, MediaMTX admin credentials
- RTSP credentials or DVR/NVR passwords
- Private SSH keys or TLS private keys

## Runtime Security

- Device credentials are encrypted at rest (Laravel encryption, `APP_KEY`).
- RTSP URLs containing credentials are never returned to the frontend.
- MediaMTX administrative API is bound to the internal network only.
- All device access occurs over VPN; device ports are never exposed to the public internet.
- HTTPS enforced via Nginx reverse proxy (Let's Encrypt).

## Dependencies

All dependencies are pinned via `composer.lock` (PHP) and `package-lock.json` (Node). Run
`composer audit` and `npm audit` regularly.
