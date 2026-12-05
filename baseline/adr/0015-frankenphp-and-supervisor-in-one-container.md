# 0015. FrankenPHP and a process supervisor in one container

## Decision
Build the production Docker image on `dunglas/frankenphp` with `supervisord` running the Caddy/FrankenPHP web server, `php artisan queue:work`, and `php artisan schedule:work` as `www-data`, persisting `/data` (including `/data/app_key` and SQLite) and configuring PHP limits in `docker/php.ini` for 5 MB uploads.

## Why
Embedding Caddy and PHP in FrankenPHP avoids separate PHP-FPM and web-server containers, while `supervisord` keeps all three required runtime processes supervised in one container per [0009](0009-single-container-deployment.md).
