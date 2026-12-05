# The Way Over The Mountain
covers: the whole repository, how to run it and where things are

## What this is

The Way Over The Mountain is a self-hosted Laravel 13 and Livewire 4 web application for an independent hiking group. At this commit it covers group configuration, member registration with private portrait uploads and queued email verification, staff approval or rejection (with keyed-hash banned email storage), admin role management, profile and password management, and placeholder screens for upcoming and personal hikes, backed by SQLite and styled with hand-built Field Survey Blade components.

```mermaid
flowchart LR
    Visitor["Guest / Member / Staff browser"] -->|HTTPS or HTTP| Proxy["Reverse proxy (optional TLS)"]
    Proxy -->|"HTTP + X-Forwarded-*"| App["Laravel 13 + Livewire 4 app"]
    App -->|SQLite WAL| DB[("SQLite (users, banned_emails, group_settings, jobs, sessions, cache)")]
    App -->|"local disk"| Photos["Private profile photos"]
    App -->|"SMTP (when MAIL_MAILER=smtp)"| Mail["External SMTP server"]
```

## Prerequisites

| Tool | Required | Install | Checked with |
|---|---|---|---|
| **Docker & Compose** | Docker Engine with Compose plugin (for container run) | Install Docker Desktop or Docker Engine + Compose plugin | Docker `29.9.3` |
| **PHP** | `8.4` (`^8.3` in `composer.json`) with `mbstring`, `sqlite3`, `pdo_sqlite`, `gd`, `fileinfo` | Install via OS package manager or `php.new` / Homebrew | PHP `8.4.1` |
| **Composer** | `2.x` | Install via `getcomposer.org` or Homebrew (`brew install composer`) | Composer `2.8.12` |
| **Node.js & npm** | Node `22` (in `Dockerfile` and CI) | Install via `nodejs.org`, `nvm`, or Homebrew | Node `v26.13.0`, npm `11.20.0` |
| **Python & Mermaid CLI** | Python `3.9+` and optional `mmdc` (`@mermaid-js/mermaid-cli`) for `baseline/check.py` | System Python + `npm install -g @mermaid-js/mermaid-cli@12` | Python `3.9.6`, `mmdc` `12.2.0` |

## Get it running

### Local development

1. Clone the repository and enter it:
   ```bash
   git clone git@github.com:chandanbsd/the-way-over-the-mountain.git && cd the-way-over-the-mountain   # not run
   ```
2. Install PHP dependencies and configure `.env`:
   ```bash
   composer install                                                                                  # not run
   cp .env.example .env                                                                              # not run
   php artisan key:generate                                                                          # not run
   ```
3. Create the SQLite database file, run migrations, and seed the initial admin and group settings:
   ```bash
   touch database/database.sqlite                                                                    # not run
   php artisan migrate --seed                                                                        # not run
   ```
4. Install frontend packages and build or watch Vite assets:
   ```bash
   npm install                                                                                       # not run
   npm run build                                                                                     # ran on 1409819: built in 205ms (public/build/manifest.json + 17 assets)
   ```
   For hot reloading during editing, run `npm run dev` (`not run`) in one terminal and `php artisan serve` (`not run`) in another, plus `php artisan queue:work` (`not run`) when testing queued emails.
5. Run checks:
   ```bash
   vendor/bin/pint --test                                                                            # ran on 1409819: {"tool":"pint","result":"passed"}
   php artisan test                                                                                  # ran on c84e2e2: failed (Pest FatalException: tests/ directory does not exist)
   python3 baseline/check.py                                                                         # ran with this file added: 0 errors, 1 notice (26 Mermaid blocks rendered)
   ```

### Container quick start

```bash
cp docker.env.example docker.env   # not run
docker compose up -d --build       # not run
```

See [the deployment guide](deploy/README.md) for reverse-proxy headers, backups, and rollbacks.

## Repo map

Start with [the architecture overview](architecture/README.md), [the course index](course/README.md), [the features overview](features/README.md), [the deployment guide](deploy/README.md), [the glossary](reference/glossary.md), and [the file map](reference/file-map.md).

```text
.
├── .github/workflows/        # CI checks, Docker smoke tests, and baseline/check.py
├── app/
│   ├── Actions/              # Single-purpose domain actions (plus Fortify/ResetUserPassword)
│   ├── Enums/                # Role and MemberStatus backed enums
│   ├── Http/                 # ProfilePhotoController and EnsurePasswordIsChanged middleware
│   ├── Livewire/             # Class-based Manage/* and Pages/* components, Forms/*, MapsActionErrors
│   ├── Mail/                 # Queued MembershipApproved mailable
│   ├── Models/               # User, BannedEmail, GroupSetting
│   ├── Notifications/        # QueuedVerifyEmail notification
│   ├── Policies/             # UserPolicy authorization rules
│   ├── Providers/            # AppServiceProvider (gates, HTTPS) and FortifyServiceProvider
│   └── Rules/                # EmailCanRegister uniform registration/ban rule
├── baseline/
│   ├── adr/                  # Architecture Decision Records (0001-0015)
│   ├── docs/                 # Baseline documentation (architecture, course, features, deploy, reference)
│   └── standards/            # Coding and Field Survey UI standards
├── bootstrap/                # Application entry (app.php trustProxies & middleware, providers.php)
├── config/                   # Laravel, Fortify, SQLite, mail, queue, and hiking.php settings
├── database/                 # Migrations, AdminSeeder, DatabaseSeeder, UserFactory
├── docker/                   # Caddyfile, entrypoint.sh, php.ini, supervisord.conf
├── docs/                     # Pre-existing repository documentation outside baseline/docs/
├── public/images/            # Static placeholder-avatar.svg
├── resources/                # Tailwind CSS 4 tokens, Vite JS, auth/Livewire/component/mail Blade views
├── routes/                   # web.php HTTP routes and console.php CLI commands
└── storage/app/private/      # Private local disk root for uploaded profile photos
```

## Configuration

| Name | Purpose | Default | Where set | Secret |
|---|---|---|---|---|
| `APP_URL` | External base URL (`https://` enables `URL::forceScheme('https')`) | `http://localhost:8000` (`.env.example`) / `http://localhost:8080` (`docker.env.example`) | `.env` / `docker.env` | No |
| `APP_KEY` | Encryption key and HMAC key for `banned_emails` (never rotate) | Empty until `key:generate` or `/data/app_key` auto-generation | `.env` / `docker.env` | Yes |
| `APP_ENV` / `APP_DEBUG` | Runtime environment (`local` unlocks `/design`) and debug output | `local` / `true` (`.env.example`); `production` / `false` (`Dockerfile`) | `.env` / `Dockerfile` | No |
| `ADMIN_EMAIL` | Seeded initial admin account email | `admin@example.com` | `.env` / `docker.env` | No |
| `ADMIN_PASSWORD` | Initial admin password (must be changed at first sign-in) | `change-me-now` | `.env` / `docker.env` | Yes |
| `TRUSTED_PROXIES` | Reverse-proxy IP/CIDR list for `X-Forwarded-*` headers | Unset (`*` default in `bootstrap/app.php`) | `.env` / `docker.env` | No |
| `DB_CONNECTION` / `DB_DATABASE` | Database driver and SQLite file path | `sqlite` / `database/database.sqlite` (local) or `/data/database.sqlite` (Docker) | `.env` / `Dockerfile` | No |
| `SESSION_DRIVER` / `QUEUE_CONNECTION` / `CACHE_STORE` | Backends for sessions, jobs, and cache | `database` | `.env` / `Dockerfile` | No |
| `FILESYSTEM_DISK` | Default storage disk (`local` = private disk) | `local` | `.env` / `Dockerfile` | No |
| `MAIL_MAILER` | Mail transport (`log` or `smtp`) | `log` | `.env` / `docker.env` | No |
| `MAIL_HOST` / `MAIL_PORT` / `MAIL_SCHEME` | SMTP server connection details | `127.0.0.1` / `2525` / `null` (`.env.example`) | `.env` / `docker.env` | No |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | SMTP authentication credentials | Empty / `null` | `.env` / `docker.env` | `MAIL_PASSWORD`: Yes |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | Outgoing sender identity | `hello@example.com` / `${APP_NAME}` | `.env` / `docker.env` | No |
| `hiking.minimum_age` | Minimum allowed registration and profile age | `22` | `config/hiking.php` | No |

## Troubleshooting

| Symptom | Check | Fix |
|---|---|---|
| `ViteManifestNotFoundException` on first page load | Look for `public/build/manifest.json` or a running `npm run dev` server | Run `npm run build` or start `npm run dev` |
| `php artisan test` exits with `The test directory [.../tests/] does not exist` | Check `ls tests` | The `tests/` directory is absent at this commit; code style runs via `vendor/bin/pint --test` |
| Verification or approval emails do not arrive; Manage shows warning banner | Inspect `MAIL_MAILER` in `.env` / `docker.env` and confirm `queue:work` is running | Configure `MAIL_MAILER=smtp` with valid `MAIL_*` values and run `php artisan queue:work` |
| Signed verification or reset links fail signature checks behind HTTPS proxy | Compare browser URL scheme/host with `APP_URL` and check `TRUSTED_PROXIES` | Set `APP_URL=https://...` and pass `X-Forwarded-Proto` / `X-Forwarded-Host` from the proxy |
| `/design` returns HTTP 404 | Check `APP_ENV` in `.env` or container env | Set `APP_ENV=local` when reviewing the local design gallery |
