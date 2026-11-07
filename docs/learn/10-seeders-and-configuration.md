# 10. Seeders and configuration

## Seeders: starting data

A **seeder** is a class that puts rows in the database. We need exactly one at install time: the first admin, so someone can sign in and approve everybody else.

```mermaid
flowchart LR
    CMD["php artisan db:seed"] --> DS["DatabaseSeeder"]
    DS --> AS["AdminSeeder: create the admin if none exists"]
    DS --> GS["GroupSetting::current(): create the settings row if missing"]
```

```bash
php artisan migrate:fresh --seed   # development: rebuild and seed
php artisan db:seed --force        # production: only seeds
```

### Safe to run twice

Seeders run on every container start (chapter 18), so they must be **idempotent**: running them again changes nothing.

```php
if (User::query()->where('role', Role::Admin)->exists()) {
    return;   // an admin already exists, do nothing
}
```

### Setting protected fields

`role`, `status` and `email_verified_at` are not mass-assignable (chapter 08), so the seeder uses `forceFill([...])`, which deliberately ignores that protection. It is acceptable here because the values are written by our code, never by a request.

The admin starts `approved`, with a verified email, and with `must_change_password = true`, so the first sign-in forces a new password (chapter 15).

## Configuration

Laravel reads settings from files in `config/`. Those files read **environment variables** from `.env` with `env('NAME', 'default')`.

```php
// config/hiking.php
'admin' => [
    'email' => env('ADMIN_EMAIL', 'admin@example.com'),
    'password' => env('ADMIN_PASSWORD', 'change-me-now'),
],
```

```mermaid
flowchart LR
    ENV[".env<br/>ADMIN_EMAIL=ada@trail.org"] --> CONF["config/hiking.php<br/>env('ADMIN_EMAIL', default)"] --> CODE["config('hiking.admin.email')"]
```

- Code reads settings with `config('hiking.admin.email')`, never `env()` directly. (Cached configuration ignores `env()` outside `config/`.)
- If `.env` has no value, the default is used. Our documented defaults are `admin@example.com` and `change-me-now`: fine for trying the app, forced to change at first sign-in.
- `.env.example` documents every variable and is committed; `.env` holds your real values and is not.

## Testing

```php
it('reads email and password from config', function () {
    config(['hiking.admin.email' => 'boss@trail.test', 'hiking.admin.password' => 'a-long-secret-1']);

    $this->seed(AdminSeeder::class);

    expect(User::query()->sole()->email)->toBe('boss@trail.test');
});
```

`config([...])` overrides a setting for one test. `$this->seed(Class::class)` runs a seeder. `->sole()` returns the only row, failing if there are none or several.

## Next

Chapter 11: who may do what.
