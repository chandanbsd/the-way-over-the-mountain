# Deploying

The app ships as one Docker image that runs the web server, the queue worker and the scheduler. See the [five-step install](../../README.md#install-in-five-steps) for the basics.

## What is in the container

```mermaid
flowchart TB
    subgraph IMG["One container"]
        SUP["supervisord"]
        SUP --> WEB["FrankenPHP (web server + PHP) :8080"]
        SUP --> Q["queue:work (sends email)"]
        SUP --> S["schedule:work"]
    end
    VOL[("./data → /data<br/>database.sqlite, storage/, app_key")]
    WEB --> VOL
    Q --> VOL
    S --> VOL
    USER["Browser or reverse proxy"] --> WEB
```

On every start the entrypoint creates the folders it needs, migrates the database and seeds the first admin (only if no admin exists), then starts the three processes.

## Settings (`docker.env`)

| Variable | What it does |
|---|---|
| `APP_URL` | The public address. Use `https://` behind a TLS proxy: email links are built from it |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | The first admin, created once. The password must be changed at first sign-in |
| `APP_KEY` | Optional. If empty, one is generated and kept in `data/app_key` |
| `MAIL_*` | Your SMTP server. Without it, no confirmation or approval email is delivered |

## HTTPS

The container speaks plain HTTP on port 8080. Put a reverse proxy in front of it to provide HTTPS, for example Caddy:

```
hikes.example.org {
    reverse_proxy localhost:8080
}
```

and set `APP_URL=https://hikes.example.org`. The app trusts the proxy's `X-Forwarded-*` headers so it knows the original request was HTTPS (confirmation links depend on this). By default any proxy address is trusted, which is right when the container is only reachable through your proxy; set `TRUSTED_PROXIES` to the proxy's address to narrow it, and do not publish port 8080 to the internet.

## Email

Registration needs working email: people must confirm their address before an organizer sees them. Set `MAIL_MAILER=smtp` and the `MAIL_*` values. While the mailer is `log`, the Manage area shows a warning and messages are only written to the container log (`docker compose logs app`).

## Backup and restore

Everything is in `data/`. Stop the app, copy the folder, start the app (the database runs in WAL mode, so copy while it is stopped). To restore, stop it and put the folder back. **`data/app_key` is part of the backup**: restoring the database with a different key un-bans every rejected email.

## Troubleshooting

| Symptom | Check |
|---|---|
| Page does not load | `docker compose ps` (the health check hits `/up`); `docker compose logs app` |
| No emails arrive | the warning in Manage; `MAIL_*` values; the queue worker runs inside the container, so check the log for failed jobs |
| Photo upload fails | uploads up to 5 MB are allowed (PHP limits are set in `docker/php.ini`); a reverse proxy may need its own body-size limit raised |
| Confirmation links open the wrong address | `APP_URL` must match the public address, including `https://` |
| Forgot the admin password | use "Forgot your password?" with the admin email, which needs working mail |

## Starting over

```bash
docker compose down
rm -rf data
docker compose up -d
```

This deletes every member, photo and setting.
