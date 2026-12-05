# Deployment
covers: how the single-container application is built, configured, verified in CI, deployed, backed up, rolled back, and troubleshot

## Topology

The production runtime packages the web server, queue worker, and scheduler inside one Docker container (`the-way-over-the-mountain`) built from `Dockerfile` and run via `compose.yaml` (see [ADR 0009](../../adr/0009-single-container-deployment.md), [ADR 0015](../../adr/0015-frankenphp-and-supervisor-in-one-container.md), and [Big picture](../architecture/README.md#big-picture)).

```mermaid
flowchart LR
    Users["Browsers"] -->|HTTPS| Proxy["Reverse proxy (TLS termination)"]
    Proxy -->|"HTTP :8080 + X-Forwarded-*"| Caddy["web: FrankenPHP + Caddy (:8080)"]
    subgraph Host["Docker host (compose.yaml)"]
        subgraph Container["app container (supervisord as www-data)"]
            Caddy
            Queue["queue: php artisan queue:work"]
            Sched["scheduler: php artisan schedule:work"]
        end
        Data["Bind mount ./data -> /data"]
    end
    Caddy --> Data
    Queue --> Data
    Queue -->|"SMTP (MAIL_MAILER=smtp)"| SMTP["External SMTP server"]
```

Trust boundaries:
- Only port `8080` (`HTTP`) is exposed by `compose.yaml`; `docker/Caddyfile` disables Caddy admin (`admin off`) and automatic HTTPS (`auto_https off`) because TLS terminates at an upstream reverse proxy.
- `bootstrap/app.php` trusts `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port`, and `X-Forwarded-Proto` from `TRUSTED_PROXIES` (defaulting to `*`) so signed verification and password-reset URLs match the external origin when `APP_URL` starts with `https://`.
- `supervisord` launches all three runtime processes as `www-data`.

## Environments

| Environment | How created | Database & storage | Mail & debug behavior |
|---|---|---|---|
| **Local** | `composer install`, `cp .env.example .env`, `php artisan key:generate`, `touch database/database.sqlite`, `php artisan migrate --seed`, `npm install && npm run dev`, `php artisan serve` | `database/database.sqlite`, `storage/app/private`, local Vite dev server | `APP_ENV=local`, `APP_DEBUG=true`, `MAIL_MAILER=log`, `/design` gallery enabled |
| **CI** | `.github/workflows/ci.yml` (`checks` + `image`) and `.github/workflows/baseline.yml` | Ephemeral runner SQLite + container `/data` created on boot | Smoke-checks `/up`, `/login`, `upload_max_filesize=6M`, `/data/app_key`, `/data/database.sqlite`, `queue:monitor` |
| **Production (Docker)** | `cp docker.env.example docker.env`, `docker compose up -d --build` | `./data:/data` bind mount (`/data/database.sqlite`, `/data/storage`, `/data/app_key`) | `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, OPcache `validate_timestamps=0`, `/design` returns 404 |

## Configuration and secrets

### User-supplied settings (`docker.env` / `.env`)

| Name | Purpose | Default (`docker.env.example` / `.env.example`) | Where read | Secret |
|---|---|---|---|---|
| `APP_URL` | Canonical external URL (`https://` enables `URL::forceScheme('https')`) | `http://localhost:8080` (Docker) / `http://localhost:8000` (local) | `config/app.php`, `AppServiceProvider`, `config/fortify.php`, `config/filesystems.php` | No |
| `ADMIN_EMAIL` | Email of the initial seeded admin | `admin@example.com` | `config/hiking.php`, `AdminSeeder` | No |
| `ADMIN_PASSWORD` | Initial admin password (forced change on first sign-in) | `change-me-now` | `config/hiking.php`, `AdminSeeder` | Yes |
| `TRUSTED_PROXIES` | Comma-separated proxy IPs or `*` for forwarded headers | unset (`*` fallback in `bootstrap/app.php`) | `bootstrap/app.php` | No |
| `APP_KEY` | App encryption key and HMAC key for `banned_emails` | empty in `docker.env.example` (auto-generated into `/data/app_key`) | `config/app.php`, `BannedEmail::hash()`, `docker/entrypoint.sh` | Yes |
| `MAIL_MAILER` | Mail driver (`log` writes to stderr/logs; `smtp` delivers email) | `log` | `config/mail.php`, `layouts/manage.blade.php` | No |
| `MAIL_SCHEME` | Optional SMTP scheme (`smtps`, etc.) | unset (`null`) | `config/mail.php` | No |
| `MAIL_HOST` | SMTP hostname | commented (`smtp.example.org` example) / `127.0.0.1` | `config/mail.php` | No |
| `MAIL_PORT` | SMTP port | commented (`587` example) / `2525` | `config/mail.php` | No |
| `MAIL_USERNAME` | SMTP authentication username | empty | `config/mail.php` | No |
| `MAIL_PASSWORD` | SMTP authentication password | empty | `config/mail.php` | Yes |
| `MAIL_FROM_ADDRESS` | Sender email address | commented (`hello@example.org`) / `hello@example.com` | `config/mail.php` | No |
| `MAIL_FROM_NAME` | Sender display name | commented (`"The Way Over The Mountain"`) / `${APP_NAME}` | `config/mail.php` | No |

### Baked container defaults (`Dockerfile`)

| Name | Value | Purpose |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | Disables debug stack traces and `/design` route |
| `LOG_CHANNEL` | `stderr` | Routes Laravel logs to container stdout/stderr |
| `DB_CONNECTION` / `DB_DATABASE` | `sqlite` / `/data/database.sqlite` | Points SQLite inside the persistent `/data` mount |
| `LARAVEL_STORAGE_PATH` | `/data/storage` | Persists private photos, logs, sessions, and views in `/data` |
| `SESSION_DRIVER` / `QUEUE_CONNECTION` / `CACHE_STORE` | `database` | Stores sessions, queue jobs, and cache in SQLite |
| `FILESYSTEM_DISK` | `local` | Writes private photos under `/data/storage/app/private` |
| `XDG_CONFIG_HOME` / `XDG_DATA_HOME` | `/tmp/caddy-config` / `/tmp/caddy-data` | Keeps Caddy runtime state writable for `www-data` |

## Pipeline

Two GitHub Actions workflows run on every `pull_request` (and pushes to `main` / `master`):

```mermaid
flowchart LR
    PR["Pull request or push to main"] --> Checks["ci.yml: checks (PHP 8.4 + Node 22)"]
    PR --> Image["ci.yml: image (Docker Buildx)"]
    PR --> Baseline["baseline.yml: check (Python 3.12 + mmdc 12)"]
    Checks -->|"composer install, npm ci && npm run build, pint --test"| PassC["Style and asset gate"]
    Image -->|"docker build + run -> curl /up, /login, php.ini, /data checks"| PassI["Container smoke gate"]
    Baseline -->|"python3 baseline/check.py"| PassB["Docs & Mermaid gate"]
```

Neither workflow pushes a container image to a registry or deploys to a host; releases are built on the target host from Git commits via `compose.yaml`.

## Deploying and rolling back

### First-time deployment (Docker Compose)

1. Clone and enter the repository:
   `git clone https://github.com/chandanbsd/the-way-over-the-mountain.git && cd the-way-over-the-mountain` — `not run`
2. Create and edit `docker.env` (set `APP_URL`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `TRUSTED_PROXIES`, and `MAIL_*` SMTP credentials):
   `cp docker.env.example docker.env` — `not run`
3. Build and start the container:
   `docker compose up -d --build` — `not run`
   On boot, `docker/entrypoint.sh` creates `/data/storage/*` and `/data/database.sqlite`, generates `/data/app_key` (mode `600`) if `APP_KEY` is unset, runs `php artisan migrate --force`, runs `php artisan db:seed --class=DatabaseSeeder --force`, runs `php artisan optimize`, and hands over to `supervisord`.
4. Verify the container healthcheck (`curl -fsS http://localhost:8080/up`) and sign in as `ADMIN_EMAIL` / `ADMIN_PASSWORD`; change the forced initial password immediately — `not run`.
5. Configure group name, description, and default timezone under `Manage -> Group` — `not run`.

### Back up before upgrading

Always stop writes and copy `./data` before pulling and rebuilding:

```bash
docker compose stop          # not run
cp -R data data-backup       # not run
docker compose start         # not run
```

### Upgrading to a new commit

```bash
git pull                     # not run
docker compose up -d --build # not run
```

Code checks run before documenting at commit `c84e2e2`:
- `vendor/bin/pint --test` — `ran on c84e2e2: {"tool":"pint","result":"passed"}`
- `php artisan test` — `ran on c84e2e2: failed (Pest FatalException: tests/ directory does not exist at this commit)`

### Rolling back and irreversible changes

1. Stop the container (`docker compose stop`) — `not run`.
2. Check out the earlier commit (`git checkout <previous-commit>`) — `not run`.
3. If the newer version ran database migrations, restore your pre-upgrade `./data` backup (`rm -rf data && cp -R data-backup data`), because `docker/entrypoint.sh` only runs `migrate --force` forward and does not automatically roll back migrations on downgrade — `not run`.
4. Rebuild and start (`docker compose up -d --build`) — `not run`.

Irreversible without a `./data` backup:
- Losing or replacing `/data/app_key` (or `APP_KEY`) invalidates every existing HMAC hash in `banned_emails`, un-banning previously rejected emails.
- Replaced profile photos deleted by `UpdateProfile` and `banned_emails` rows written by `RejectMember` cannot be restored except from `./data` backups.

## Security and hardening

- `docker/php.ini` sets `upload_max_filesize = 6M`, `post_max_size = 8M`, `memory_limit = 256M`, `opcache.enable = 1`, and `opcache.validate_timestamps = 0`.
- `docker/entrypoint.sh` sets ownership of `/data` to `www-data:www-data` and sets `chmod 600 /data/app_key`.
- Narrow `TRUSTED_PROXIES` from the `*` default to the reverse proxy's IP or CIDR in `docker.env`.

## Troubleshooting

| Symptom | Check | Fix |
|---|---|---|
| Registration or approval emails never arrive; Manage shows mail warning banner | Check `MAIL_MAILER` in `docker.env` / `.env` and container stdout logs | Set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and recreate the container (`docker compose up -d`) |
| Email verification or password reset links fail signature validation or use `http://` | Inspect `APP_URL` and `TRUSTED_PROXIES`, and verify reverse proxy passes `X-Forwarded-Proto` / `X-Forwarded-Host` | Set `APP_URL=https://...` in `docker.env` and confirm proxy headers reach port `8080` |
| Profile photo upload fails over 5 MB or shows `"That image is too large"` | Check `docker/php.ini` (`6M` upload / `8M` post) and image dimensions | Upload JPEG/PNG/WebP <= 5 MB and <= 8000 px / 25,000,000 pixels |
| Container healthcheck (`/up`) fails on boot | Inspect `docker logs <container>` for entrypoint or permission errors | Ensure `./data` is writable, `APP_KEY` / `/data/app_key` is readable by `www-data`, and port `8080` is free |
| Previously rejected email can register again | Verify `/data/app_key` (or `APP_KEY`) matches the backup from when the rejection occurred | Restore `/data/app_key` and `/data/database.sqlite` together from the matching backup |
| `/design` returns HTTP 404 | Check `APP_ENV` | Expected in production; `/design` is enabled only when `APP_ENV=local` |
