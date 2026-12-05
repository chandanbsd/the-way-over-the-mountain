# Sign in and manage passwords
covers: authenticating with Fortify, resetting forgotten passwords, and enforcing the seeded admin password change

This chapter traces [the forced password change flow](../architecture/README.md#seeded-admin-forced-password-change) alongside Fortify login and password resets across `config/fortify.php`, `EnsurePasswordIsChanged`, `AdminSeeder`, and `ChangePassword`.

## The flow

```mermaid
flowchart LR
    Seed["AdminSeeder (first run)"] -->|"must_change_password = true"| UserRow[("users table")]
    Login["POST /login (Fortify)"] -->|"RateLimiter login (5/min)"| Auth["Session authenticated"]
    Auth --> MW["EnsurePasswordIsChanged"]
    MW -->|"must_change_password == true"| Force["Redirect /account/password"]
    MW -->|"must_change_password == false"| App["Requested route"]
    Force --> Page["Pages\\ChangePassword + PasswordForm"]
    Page --> Action["Actions\\ChangePassword"]
    Action -->|"must_change_password = false"| Home["Redirect /"]
    Forgot["POST /forgot-password (Fortify)"] --> Reset["ResetUserPassword::reset"]
    Reset -->|"must_change_password = false"| Login
```

Notice that `must_change_password` can be cleared either through the dedicated `ChangePassword` page or by completing a Fortify password reset (`ResetUserPassword`), and `EnsurePasswordIsChanged` exempts `logout` and Livewire's internal endpoints so the user can submit the form or sign out.

## Walkthrough

### 1. Seeding the initial admin account

`database/seeders/AdminSeeder.php` runs during startup (`DatabaseSeeder`) and creates the initial admin only when no `Role::Admin` row exists:

```php
// database/seeders/AdminSeeder.php
if (User::query()->where('role', Role::Admin)->exists()) {
    return;
}

(new User)->forceFill([
    'first_name' => 'Admin',
    'last_name' => 'Admin',
    'age' => 22,
    'email' => Str::lower(trim(config('hiking.admin.email'))),
    'password' => config('hiking.admin.password'),
    'role' => Role::Admin,
    'status' => MemberStatus::Approved,
    'email_verified_at' => now(),
    'must_change_password' => true,
])->save();
```

The email and temporary password come from `config/hiking.php` (`ADMIN_EMAIL` and `ADMIN_PASSWORD`). Setting `email_verified_at => now()` skips email confirmation for the seeded admin, while `must_change_password => true` locks the account to the password-change screen until updated.

### 2. Configuring Fortify login, reset, and rate limiting

`config/fortify.php` enables `Features::resetPasswords()` and `Features::emailVerification()` while omitting registration. `app/Providers/FortifyServiceProvider.php` points Fortify at the custom Blade views in `resources/views/auth/`, binds `ResetUserPassword`, and sets the login rate limiter:

```php
// app/Providers/FortifyServiceProvider.php
Fortify::loginView(fn () => view('auth.login'));
Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
Fortify::verifyEmailView(fn () => view('auth.verify-email'));

Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

RateLimiter::for('login', function (Request $request) {
    $key = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

    return Limit::perMinute(5)->by($key);
});
```

Those four auth templates (`resources/views/auth/*.blade.php`) are plain Blade views posting standard HTML forms with `@csrf` to Fortify's named routes (`login.store`, `password.email`, `password.update`, `verification.send`), rather than Livewire components.

### 3. Enforcing `must_change_password` in web middleware

`bootstrap/app.php` appends `EnsurePasswordIsChanged` to the `web` middleware group:

```php
// bootstrap/app.php
$middleware->web(append: [EnsurePasswordIsChanged::class]);
```

On every web request, `app/Http/Middleware/EnsurePasswordIsChanged.php` inspects the authenticated user before the route runs:

```php
// app/Http/Middleware/EnsurePasswordIsChanged.php
$user = $request->user();

if ($user?->must_change_password && ! $request->routeIs('account.password', 'logout', '*livewire*')) {
    return redirect()->route('account.password');
}

return $next($request);
```

Using PHP's null-safe operator (`$user?->must_change_password`) lets guests browse public pages without triggering an error. Including `'*livewire*'` in `routeIs(...)` is essential because Livewire submits component actions over `POST /livewire-*/update`; blocking that endpoint would prevent `Pages\ChangePassword` from saving.

### 4. Changing and resetting passwords

`app/Livewire/Pages/ChangePassword.php` validates input with `PasswordForm` (`current_password` required, `password` min 10 chars and `confirmed`) and delegates to `app/Actions/ChangePassword.php`:

```php
// app/Actions/ChangePassword.php
if (! Hash::check($currentPassword, $user->password)) {
    throw ValidationException::withMessages(['current_password' => 'That is not your current password.']);
}

if (Hash::check($newPassword, $user->password)) {
    throw ValidationException::withMessages(['password' => 'Choose a password different from your current one.']);
}

$user->forceFill([
    'password' => $newPassword,
    'must_change_password' => false,
])->save();
```

Notice `ChangePassword::handle()` does not call `Gate::authorize(...)` on membership status: its docblock explicitly notes that pending, rejected, and blocked people may still secure their account. Similarly, `app/Actions/Fortify/ResetUserPassword.php` validates `min:10` and `confirmed` and sets `must_change_password => false` after a valid reset token link.

## Alternatives and why this one

- **Laravel Fortify without a starter kit:** Chosen so the project avoids starter-kit frontend libraries and external OAuth dependencies while retaining standard authentication, password reset, and email verification endpoints ([ADR 0007](../../adr/0007-email-login-with-fortify.md)).
- **Plain Blade views for Fortify screens instead of Livewire:** Documented as an explicit exception in [the Livewire standard](../../standards/class-based-livewire-and-blade-components.md) because Fortify routes standard `GET`/`POST` controller endpoints directly.
- **Requiring a password different from the current one on `ChangePassword`:** Checked via `Hash::check($newPassword, $user->password)` so a seeded admin cannot keep `ADMIN_PASSWORD` when forced to change (`inferred` from the `must_change_password` workflow).

## Pitfalls and failure modes

- **Locking out Livewire updates in middleware:** If `*livewire*` were removed from `EnsurePasswordIsChanged`, submitting the Livewire form on `/account/password` would redirect instead of running `ChangePassword::save()`.
- **Non-admin pending or rejected users logging in:** Fortify authenticates credentials regardless of `MemberStatus`; access control happens afterward via route middleware (`can:access-manage`), policies (`UserPolicy`), and the status banner rendered by `components/site-header.blade.php`.
- **Signed reset or verification links over HTTP behind TLS termination:** Without `trustProxies` in `bootstrap/app.php` and `URL::forceScheme('https')` in `AppServiceProvider`, reset and verification URLs would generate `http://` schemes or fail proxy host checks.
- **Throttled logins:** Five failed attempts per minute for the same lowercased email and IP pair trigger Fortify's `login` rate limiter.

## Practice

1. Find why `AdminSeeder` is safe to run on every container restart in `docker/entrypoint.sh`.
   Expected answer: `AdminSeeder::run()` checks `User::query()->where('role', Role::Admin)->exists()` and returns early if any admin exists.
2. Trace what happens if a `MemberStatus::Blocked` user visits `/account/password` and changes their password.
   Expected answer: `EnsurePasswordIsChanged` allows `account.password`, `route('account.password')` uses only `auth` middleware, and `Actions\ChangePassword` updates their password regardless of status.
3. Locate where the 10-character minimum password rule is enforced for both password resets and in-app password changes.
   Expected answer: `app/Actions/Fortify/ResetUserPassword.php` and `app/Livewire/Forms/PasswordForm.php` both validate `'min:10'`.
