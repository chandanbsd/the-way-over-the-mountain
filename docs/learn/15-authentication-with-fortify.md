# 15. Authentication with Fortify

**Authentication** is proving who you are. Laravel's **Fortify** package provides the back end for it: the routes and logic for log in, log out, password reset and email verification. It brings no screens; we supply those in our own design.

```mermaid
flowchart LR
    subgraph ours["Ours"]
        V["Blade views<br/>resources/views/auth/*"]
        P["Livewire pages<br/>Account, ChangePassword"]
        A["Actions<br/>UpdateProfile, ChangePassword"]
    end
    subgraph fortify["Fortify"]
        R["POST /login, /logout<br/>/forgot-password, /reset-password<br/>/email/verify..."]
    end
    V -->|form posts| R
    P --> A
```

[ADR 0007](../adr/0007-email-login-with-fortify.md) and [ADR 0014](../adr/0014-own-registration-page-and-class-based-livewire.md) say what is whose: registration is ours, the rest here is Fortify's.

## Sessions and the logged-in person

When you log in, Laravel stores your id in the **session** (a row in the `sessions` table; the browser holds only a random cookie). On every later request:

```php
Auth::user();          // the User model, or null for a guest
$request->user();      // the same
Auth::login($user);    // log someone in (registration does this)
```

`->middleware('auth')` on a route redirects guests to the log in page.

## Screens

`FortifyServiceProvider` tells Fortify which view to show:

```php
Fortify::loginView(fn () => view('auth.login'));
Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
Fortify::verifyEmailView(fn () => view('auth.verify-email'));
```

These are plain Blade forms that `POST` to Fortify's routes. Every form needs `@csrf`, a hidden token that proves the form came from our site. Errors arrive in `$errors`, which `<x-input>` already shows.

## Everyone can log in

A pending, rejected or blocked person may log in, so they can see their banner and change their password. What they may *do* is decided by policies (chapter 11), not by whether they can sign in. Email is the login name; Fortify lowercases it.

## Rate limiting

```php
RateLimiter::for('login', function (Request $request) {
    $key = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

    return Limit::perMinute(5)->by($key);
});
```

Five attempts a minute for each email and IP address. The sixth gets `429 Too Many Requests`, even with the right password. This slows password guessing.

## Password reset

```mermaid
sequenceDiagram
    participant P as Person
    participant F as Fortify
    participant M as Mail
    P->>F: POST /forgot-password (email)
    F->>M: send a signed link with a token
    P->>F: open the link: the reset form
    P->>F: POST /reset-password (token, new password)
    F->>F: ResetUserPassword::reset()
    F-->>P: redirect to log in
```

`App\Actions\Fortify\ResetUserPassword` sets the new password (at least 10 characters, confirmed). Choosing a password here also clears `must_change_password`.

## The forced password change

The seeded admin starts with a default password everyone could read in the docs. So:

```php
if ($user?->must_change_password && ! $request->routeIs('account.password', 'logout', '*livewire*')) {
    return redirect()->route('account.password');
}
```

`EnsurePasswordIsChanged` is **middleware** added to every web request in `bootstrap/app.php`. Until the flag is cleared, the only things reachable are the change-password page, its Livewire requests and logging out.

```mermaid
flowchart TD
    REQ["any request"] --> Q{"must_change_password?"}
    Q -- no --> GO["continue"]
    Q -- yes --> W{"change-password page,<br/>Livewire update or logout?"}
    W -- yes --> GO
    W -- no --> RED["redirect to /account/password"]
```

## Account pages

| URL | Who | Rules |
|---|---|---|
| `/account` | pending or approved people, themselves only | `UserPolicy::updateProfile`; age still at least 22 |
| `/account/password` | everyone logged in | the current password is required; the new one must differ |

Both call **actions** (`UpdateProfile`, `ChangePassword`). `UpdateProfile` authorizes through the policy itself, so even a different page calling it could not edit someone else. A rejected person opening `/account` gets a 403 from `Gate::authorize` in `mount()`.

Replacing a photo stores the new file first (a bad image changes nothing), then updates the row, then deletes the old file.

## Testing

```php
$this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
$this->assertAuthenticatedAs($user);

$this->actingAs($admin)->get('/')->assertRedirect(route('account.password'));

Livewire::actingAs($rejected)->test(Account::class)->assertForbidden();
```

`actingAs($user)` pretends someone is logged in. The tests also cover wrong passwords, the five-attempt throttle, reset links, and a rejected person reaching the change-password page but not the profile page.

## Next

Chapter 16: actions, the home of our rules.
