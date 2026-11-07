# 00. Setup: running the app and finding your way around

By the end of this chapter you will have the app running on your laptop and know what every top-level folder is for.

## The three tools

| Tool | What it does | Check it is installed |
|---|---|---|
| **PHP** | The language the app is written in. It runs our code on the server. | `php -v` (we use 8.4) |
| **Composer** | PHP's package manager. It downloads the libraries listed in `composer.json` into `vendor/`. | `composer -V` |
| **Node and npm** | Run the front-end build: Tailwind CSS and the bundler (Vite). Node is not used when the app is live. | `node -v` |

```mermaid
flowchart LR
    C["composer.json<br/>PHP libraries"] -->|composer install| V["vendor/<br/>Laravel, Livewire, Pest ..."]
    N["package.json<br/>front-end libraries"] -->|npm install| M["node_modules/<br/>Tailwind, Vite ..."]
    M -->|npm run build| B["public/build/<br/>compiled CSS + JS"]
```

## First run

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
php artisan serve
```

Open `http://localhost:8000`.

- **`.env`** holds settings that differ per machine (database, mail, secrets). It is never committed. `.env.example` is the template that is.
- **`php artisan`** is Laravel's command line. `php artisan list` shows everything it can do.
- **SQLite** keeps the whole database in one file, `database/database.sqlite`. There is no database server to install.

## The two quality commands

Every change in this project must pass both:

```bash
php artisan test        # runs the Pest tests
vendor/bin/pint --test  # checks code style (drop --test to fix it)
```

## A tour of the folders

```mermaid
flowchart TD
    ROOT["project root"] --> APP["app/<br/>our PHP code"]
    ROOT --> BOOT["bootstrap/<br/>starts the framework"]
    ROOT --> CONF["config/<br/>settings files"]
    ROOT --> DB["database/<br/>migrations, factories, seeders, the SQLite file"]
    ROOT --> PUB["public/<br/>the only folder the web server exposes"]
    ROOT --> RES["resources/<br/>views (HTML templates), CSS, JS"]
    ROOT --> ROUTES["routes/<br/>which URL runs which code"]
    ROOT --> STOR["storage/<br/>logs, cache, uploaded files"]
    ROOT --> TESTS["tests/<br/>Pest tests"]
    ROOT --> DOCS["docs/<br/>what you are reading"]
    ROOT --> VEND["vendor/<br/>downloaded libraries (never edited)"]
```

| Folder | You will spend time in it when... |
|---|---|
| `app/` | writing models, actions, policies, Livewire pages |
| `routes/web.php` | adding a page |
| `resources/views/` | changing what a page looks like |
| `database/migrations/` | changing the shape of the database |
| `tests/` | proving a rule works |
| `config/` | reading how a setting is wired |

Only `public/` is reachable from the internet. Everything else, including your `.env` and the database file, sits outside it on purpose.

## Next

[01. PHP essentials](01-php-essentials.md)
