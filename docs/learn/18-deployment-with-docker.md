# 18. Deployment with Docker

Running the app on your laptop is easy; running it for a group, reliably, on any server, is **deployment**. **Docker** packages the app and everything it needs into an **image**, so it runs the same everywhere.

```mermaid
flowchart LR
    SRC["source code"] -->|docker build| IMG["image<br/>(the app + PHP + web server)"]
    IMG -->|docker run| CON["container<br/>(a running copy)"]
    VOL[("data/ folder on the server")] <-->|mounted at /data| CON
```

- An **image** is a frozen, ready-to-run package.
- A **container** is a running instance of an image. Delete it and start another: nothing is lost, because the important data is outside it.
- A **volume** or **bind mount** connects a folder on the server to a path inside the container. Ours: `./data` ↔ `/data`.

## The Dockerfile: three stages

A `Dockerfile` lists the steps to build the image. Ours is **multi-stage**: early stages do the building, and only the results are copied into the final image, which keeps it small.

```mermaid
flowchart LR
    A["1. assets (Node)<br/>npm run build → public/build"] --> R
    B["2. vendor (Composer)<br/>composer install --no-dev"] --> R
    R["3. runtime (FrankenPHP)<br/>copy app + build + config"]
```

1. **assets**: a Node image builds the CSS and JavaScript. Node is not needed to *run* the app, so it never reaches the final image.
2. **vendor**: Composer installs only production libraries (`--no-dev`: no Pest, no Pint).
3. **runtime**: `dunglas/frankenphp`, a web server with PHP built in. We add the `gd` extension for photo resizing, copy the app and the built assets, then our small configuration files from `docker/`.

`.dockerignore` keeps secrets and clutter (`.env`, `node_modules`, `.git`, tests, docs) out of the build.

## Three programs, one container

```ini
[program:web]       command=frankenphp run --config /etc/caddy/Caddyfile
[program:queue]     command=php artisan queue:work ...
[program:scheduler] command=php artisan schedule:work
```

`supervisord` starts them and restarts any that die. The queue worker is what actually sends email (chapter 14); the scheduler will run the data-wipe job in phase 4. Everything logs to the container's output: `docker compose logs app`.

## The entrypoint

`docker/entrypoint.sh` runs every time the container starts:

```mermaid
flowchart TD
    A["create /data folders"] --> B{"APP_KEY given?"}
    B -- no --> C["generate one, save /data/app_key"]
    B -- yes --> D
    C --> D["chown /data to www-data"]
    D --> E["php artisan migrate --force"]
    E --> F["php artisan db:seed --force (first admin, only if none)"]
    F --> G["php artisan optimize (cache config + routes + views)"]
    G --> H["exec supervisord"]
```

Because migrating and seeding are **idempotent** (safe to repeat), updating is just "build a new image, start it": new migrations apply, and the existing admin is left alone.

## Configuration through the environment

Containers are configured with environment variables, the same ones `.env` holds in development. `compose.yaml` loads `docker.env`:

```yaml
services:
  app:
    build: .
    ports: ["8080:8080"]
    env_file: [docker.env]
    volumes: ["./data:/data"]
```

The Dockerfile sets defaults that point all state at `/data`: `DB_DATABASE=/data/database.sqlite` and `LARAVEL_STORAGE_PATH=/data/storage`.

## Why the app key is special

`APP_KEY` encrypts sessions and also keys the banned-email hashes ([ADR 0012](../adr/0012-banned-email-hash-is-keyed-with-app-key.md)). Change it and every rejected person is silently un-banned. So the entrypoint keeps a generated key *inside* `/data`: one backup covers both.

## Behind HTTPS

The container speaks HTTP; a reverse proxy adds HTTPS. Then the app sees plain HTTP while visitors use HTTPS, and confirmation links must still be `https://`. That is what this does in `AppServiceProvider`:

```php
if (str_starts_with((string) config('app.url'), 'https://')) {
    URL::forceScheme('https');
}
```

Set `APP_URL=https://your-domain` and every generated URL, including signed email links, uses HTTPS.

Generating `https://` is only half of it. A signed link carries a signature over its exact URL, and when it is clicked the app recomputes that signature from the request it received, which is plain HTTP from the proxy. So the app must also **trust the proxy's forwarded headers** (`X-Forwarded-Proto`, `-Host`, `-For`, `-Port`) to learn the original scheme:

```php
$middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'), headers: ...);
```

Without it every confirmation link answers 403. A test requests a signed https link over http with the forwarded headers and expects success.

## PHP limits matter

PHP refuses uploads over `upload_max_filesize` (2 MB by default). Photos may be 5 MB, so `docker/php.ini` raises it to 6 MB.

## Health check

Laravel answers `GET /up` with 200 when it is healthy. Docker's `HEALTHCHECK` calls it, and `docker compose ps` shows the result.

## Checked on every pull request

CI builds the image and starts it, then checks `/up`, the login page, the upload limit, and that the key and database were created. A broken Dockerfile therefore never merges.

## Done with phase 1

You can now read the whole chain: a request (02) reaches a route, a Livewire page (13, 17), an action (16) that asks a policy (11), changes the database (08) and queues an email (14), all inside a container (18). Phase 2 adds hikes.
