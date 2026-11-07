# The Way Over The Mountain

A free, open-source, self-hosted website for an independent hiking group. Install it, give your group a name, and you have a working site: members register with a photo, organizers approve them, and (from phase 2) organizers post hikes.

> **Status:** phase 1 (foundation and membership) is complete. Hikes, attendance and data deletion are planned: see [`docs/superpowers/specs/`](docs/superpowers/specs/).

## Install in five steps

You need [Docker](https://docs.docker.com/get-docker/) with the Compose plugin.

1. **Get the code.**
   ```bash
   git clone https://github.com/chandanbsd/the-way-over-the-mountain.git
   cd the-way-over-the-mountain
   ```
2. **Create your settings.**
   ```bash
   cp docker.env.example docker.env
   ```
   Edit `docker.env`: set `APP_URL`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` and your mail server (`MAIL_*`).
3. **Start it.**
   ```bash
   docker compose up -d --build
   ```
4. **Sign in** at the address you set (by default <http://localhost:8080>) with your admin email and password. You will be asked to choose a new password.
5. **Name your group** under Manage → Group.

## Back it up

Everything lives in one folder, `data/`: the database, uploaded photos, logs and the app key.

```bash
docker compose stop
cp -R data data-backup
docker compose start
```

**Keep `data/app_key` (or your own `APP_KEY`) safe and never change it.** It protects the list of banned emails; losing it un-bans every rejected person.

## Update

```bash
git pull
docker compose up -d --build
```

Database changes are applied automatically on start.

More: [deploying behind HTTPS, mail and troubleshooting](docs/deploy/README.md).

## Develop

Requirements: PHP 8.4, Composer, Node 22.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run dev      # in one terminal
php artisan serve               # in another
```

Before every commit:

```bash
php artisan test
vendor/bin/pint --test
```

## Learn

The [`docs/`](docs/README.md) folder is a course in PHP, Laravel, Livewire, SQLite and Tailwind, taught through this codebase, alongside the living [architecture](docs/architecture.md), [decision records](docs/adr/README.md) and [design language](docs/design/README.md).

## Licence

Intended to be released under a permissive open-source licence (Apache 2.0 or similar). A `LICENSE` file will be added before the repository goes public.
