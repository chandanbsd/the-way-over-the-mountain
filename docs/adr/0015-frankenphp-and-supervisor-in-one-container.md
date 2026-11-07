# 0015. FrankenPHP and a process supervisor in one container

- **Status:** Accepted
- **Date:** 2026-11-07

## Context
[ADR 0009](0009-single-container-deployment.md) decided on a single container with one data folder. It must run a web server with PHP, a queue worker (email) and a scheduler (later, the data wipe), and be easy for a small group to install.

## Decision
- **Web server and PHP:** FrankenPHP (the official `dunglas/frankenphp` image), which embeds Caddy and PHP in one binary, so no separate PHP-FPM process and web server configuration are needed. The Caddyfile is six lines. TLS is left to a reverse proxy.
- **Processes:** `supervisord` runs the web server, `queue:work` and `schedule:work`, all as `www-data`, logging to the container's output.
- **State:** `/data` only (`DB_DATABASE`, `LARAVEL_STORAGE_PATH`). If `APP_KEY` is not supplied, the entrypoint generates one and keeps it in `/data/app_key`, so a backup of the data folder always includes it.
- **PHP limits** in `docker/php.ini` allow the 5 MB photo upload (PHP's default of 2 MB would break registration).

## Consequences
- One image, one command to start, one folder to back up.
- The image is larger than an Alpine PHP-FPM stack; we accept that for simplicity.
- Three processes in one container goes against the one-process-per-container habit; it is the point of ADR 0009, and the supervisor restarts any that fail.
- Replacing the web server later changes only `docker/Caddyfile`, `docker/supervisord.conf` and the Dockerfile.
- CI builds the image and smoke-tests it on every pull request (`/up`, the login page, the upload limit, the data folder).
