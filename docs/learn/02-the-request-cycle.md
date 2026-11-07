# 02. The request cycle

What happens between typing a URL and seeing a page.

```mermaid
sequenceDiagram
    participant B as Browser
    participant W as public/index.php
    participant M as Middleware
    participant R as Route
    participant C as Controller or Livewire page
    participant V as View (Blade)
    B->>W: GET /about
    W->>M: boot Laravel, pass the request
    M->>R: checks pass (session, auth ...)
    R->>C: /about maps to this code
    C->>V: render with data
    V-->>B: HTML
```

## Step by step

1. **The entry point.** The web server hands every request to `public/index.php`. It boots Laravel and creates a *request* object.
2. **Middleware.** A stack of small checks run before your code: start the session, check the visitor is logged in, and so on. Each can let the request through or stop it (redirect, 403).
3. **The route.** `routes/web.php` maps a URL to code.
4. **The controller or page.** Our code runs, asks the database for what it needs and hands it to a view.
5. **The view.** A Blade template turns the data into HTML, which goes back as the *response*.

## Routes

```php
// routes/web.php
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));          // closure
Route::get('/about', [AboutController::class, 'show']); // controller method
Route::get('/photos/{user}', PhotoController::class);   // invokable controller
```

`{user}` is a placeholder. Laravel can turn it into the matching `User` row for you (*route model binding*).

Run `php artisan route:list` to see every route.

## Controllers

A class whose methods answer requests:

```php
class AboutController
{
    public function show()
    {
        return view('about');
    }
}
```

In this project most pages are **Livewire components** instead, which you will meet in chapter 17. The cycle above is the same.

## Middleware

```mermaid
flowchart LR
    REQ[Request] --> A[Session] --> B[Auth] --> C["EnsurePasswordIsChanged<br/>(ours, later)"] --> APP[Your code]
```

You attach middleware to routes: `Route::get(...)->middleware('auth');`. It is how "only logged-in people" or "only staff" is enforced before your code even runs.

## Where our rules live

Rules about *who may do what* are not in routes or views. They live in **policies** and **actions** (chapters 11 and 16), so every entry point, whether a web page today or a mobile API later, follows the same rules.

## Next

Chapter 03 (testing with Pest) arrives with the CI pull request.
