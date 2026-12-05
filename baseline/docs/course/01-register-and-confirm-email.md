# Register and confirm an email
covers: registering a new member with a photo upload, checking the ban list, and confirming email asynchronously

This chapter traces [the registration and email verification flow](../architecture/README.md#registration-and-email-verification) from `GET /register` to `GET /email/verify/{id}/{hash}`.

## The flow

```mermaid
flowchart LR
    GetReg["GET /register"] --> Page["Pages\\Register + RegisterForm"]
    Page -->|"Validates + RateLimiter"| Action["RegisterMember::handle"]
    Action --> Rule["EmailCanRegister rule"]
    Action --> Photo["StoreProfilePhoto::handle"]
    Photo -->|"GD JPEG <= 800px"| Disk["local disk (storage/app/private)"]
    Action --> DB[("SQLite users table")]
    Action -->|"event(new Registered)"| Queue["QueuedVerifyEmail -> jobs table"]
    Queue -->|"queue:work"| Mail["Verification email"]
    Mail -->|"Signed GET /email/verify/id/hash"| Verified["email_verified_at set"]
```

Notice two guards in the path: `EmailCanRegister` runs in both the form and the action so callers cannot bypass the ban check, and `StoreProfilePhoto` processes the uploaded file before any `users` row is written.

## Walkthrough

### 1. Routing to a class-based Livewire page

`routes/web.php` maps `GET /register` directly to a Livewire component class rather than a traditional controller:

```php
// routes/web.php
Route::livewire('/register', Register::class)->name('register');
```

In Laravel, `->name('register')` assigns a route name so Blade templates generate URLs with `route('register')`. `Route::livewire(...)` tells Livewire 4 to render the component as a full page wrapped in the layout named by its PHP `#[Layout]` attribute.

### 2. Defining form state and validation rules

`app/Livewire/Forms/RegisterForm.php` subclasses `Livewire\Form` to group input fields and validation rules:

```php
// app/Livewire/Forms/RegisterForm.php
class RegisterForm extends Form
{
    public string $first_name = '';
    public string $last_name = '';
    public string $age = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public ?TemporaryUploadedFile $photo = null;

    protected function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'age' => ['required', 'integer', 'min:'.config('hiking.minimum_age'), 'max:120'],
            'email' => ['required', 'email', 'max:255', new EmailCanRegister],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
```

Public typed properties on a `Livewire\Form` bind to HTML inputs through `wire:model="form.email"` in `resources/views/livewire/pages/register.blade.php`. The `'confirmed'` rule checks that `password_confirmation` matches `password`, and `config('hiking.minimum_age')` reads `22` from `config/hiking.php`.

### 3. Uniform email checks in `EmailCanRegister`

`app/Rules/EmailCanRegister.php` implements Laravel's `ValidationRule` contract:

```php
// app/Rules/EmailCanRegister.php
public const MESSAGE = "This email can't be used to register.";

public function validate(string $attribute, mixed $value, Closure $fail): void
{
    $email = mb_strtolower(trim((string) $value));

    $registered = User::query()->whereRaw('lower(email) = ?', [$email])->exists();

    if ($registered || BannedEmail::isBanned($email)) {
        $fail(self::MESSAGE);
    }
}
```

Both already-registered emails and banned email hashes trigger the exact same `MESSAGE`, preventing anyone probing the form from learning whether an address belongs to an active member or a rejected applicant.

### 4. Handling submission, rate limiting, and error re-keying

`app/Livewire/Pages/Register.php` uses Livewire attributes (`#[Layout]`, `#[Title]`), traits (`MapsActionErrors`, `WithFileUploads`), and method injection:

```php
// app/Livewire/Pages/Register.php
#[Layout('components.layouts.app')]
#[Title('Register')]
class Register extends Component
{
    use MapsActionErrors;
    use WithFileUploads;

    public RegisterForm $form;

    public function register(RegisterMember $registerMember): void
    {
        $this->form->email = Str::lower(trim($this->form->email));
        $data = $this->form->validate();

        $throttleKey = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'form.email' => 'Too many registrations from your address. Please try again later.',
            ]);
        }
        RateLimiter::hit($throttleKey, 3600);
```

When Livewire invokes `register(RegisterMember $registerMember)`, Laravel's service container resolves `RegisterMember` (and its dependency `StoreProfilePhoto`) automatically. If `RegisterMember::handle()` throws a `ValidationException` keyed as `'email'` or `'photo'`, `MapsActionErrors::rethrowForForm()` prefixes each key with `'form.'` so `<x-input name="form.email">` and `<x-file-input name="form.photo">` display the message inline. After the action succeeds, `Auth::login($user)` starts a session, `session()->regenerate()` rotates the session ID, and `$this->redirect('/')` navigates home.

### 5. Re-validating, storing the photo, and saving the user

`app/Actions/RegisterMember.php` injects `StoreProfilePhoto` via PHP 8 constructor property promotion (`public function __construct(private StoreProfilePhoto $storePhoto) {}`), re-validates `EmailCanRegister`, processes the photo, creates the user with `forceFill()`, and fires `Registered`:

```php
// app/Actions/RegisterMember.php
$user = (new User)->forceFill([
    'first_name' => $data['first_name'],
    'last_name' => $data['last_name'],
    'age' => $data['age'],
    'email' => $email,
    'password' => $data['password'],
    'photo_path' => $this->storePhoto->handle($photo),
    'role' => Role::Member,
    'status' => MemberStatus::Pending,
]);
$user->save();

event(new Registered($user));
```

`User` restricts mass-assignment with `#[Fillable(['first_name', 'last_name', 'age', 'email', 'password', 'photo_path'])]`, so callers cannot pass `role` or `status` from request data; `RegisterMember` uses `forceFill()` explicitly and sets PHP 8.1 backed enums (`Role::Member`, `MemberStatus::Pending`). Setting `'password'` triggers Laravel's `'hashed'` cast on `User::casts()`.

Inside `app/Actions/StoreProfilePhoto.php`, `assertReasonableSize()` calls `@getimagesize($file->getRealPath())` before decoding to reject images over `8000` px wide/tall or `25_000_000` pixels, then `ImageManager::usingDriver(Driver::class)` orients, scales down to at most `800` px, encodes JPEG at quality `85` (stripping EXIF/GPS metadata), and writes to `Storage::disk('local')->put($path, $jpeg)` under `storage/app/private/profile-photos/<uuid>.jpg`.

### 6. Queueing email verification

Because `User` implements `MustVerifyEmail`, Laravel's built-in listener for `Registered` calls `User::sendEmailVerificationNotification()`, which dispatches `App\Notifications\QueuedVerifyEmail`:

```php
// app/Notifications/QueuedVerifyEmail.php
class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;
}
```

Implementing `ShouldQueue` serializes the notification into SQLite's `jobs` table (`QUEUE_CONNECTION=database`). The `queue` worker runs `php artisan queue:work` to send the signed verification URL. Until the user clicks it, `User::bannerTone()` returns `'unverified'` and `resources/views/components/site-header.blade.php` displays the banner `"Check your email to confirm your address"`. Clicking the link hits Fortify's `verification.verify` route (`GET /email/verify/{id}/{hash}`) and populates `email_verified_at`.

## Alternatives and why this one

- **Custom Livewire registration instead of Fortify registration:** Fortify's registration feature is commented out in `config/fortify.php`. Chosen because registration requires photo upload, minimum-age validation, and silent banned-email checks backed by reusable action rules ([ADR 0014](../../adr/0014-own-registration-page-and-class-based-livewire.md)).
- **`intervention/image` with PHP GD instead of ImageMagick:** Isolated inside `StoreProfilePhoto`. Chosen because GD ships with PHP inside the single container, handles JPEG/PNG/WebP with no extra system binaries, and keeps the library behind one action class ([ADR 0013](../../adr/0013-intervention-image-with-gd.md)).
- **Keyed HMAC-SHA256 ban lookup instead of plaintext or unkeyed SHA-256:** Implemented in `BannedEmail::hash()`. Chosen so bans survive account deletion without keeping plaintext emails and without exposing hashes to offline dictionary attacks ([ADR 0008](../../adr/0008-banned-emails-stored-hashed.md), [ADR 0012](../../adr/0012-banned-email-hash-is-keyed-with-app-key.md)).
- **Queued email verification instead of synchronous SMTP:** Implemented in `QueuedVerifyEmail`. Chosen so unconfirmed addresses stay out of the approval queue and slow or down SMTP servers do not break registration ([ADR 0011](../../adr/0011-email-for-verification-and-approval.md), docblock in `app/Notifications/QueuedVerifyEmail.php`).
- **Rate limit of 5 registrations per hour per IP (`3600` seconds):** Set in `app/Livewire/Pages/Register.php` with comment `"Each registration stores a photo and sends an email, so cap them per address"`. The specific `5` / `3600` threshold is `inferred` as a small-group anti-abuse balance rather than a documented constant.

## Pitfalls and failure modes

- **No worker running (`queue:work`):** Registration still succeeds and logs the user in, but the verification link sits in `jobs` until a worker runs (or `MAIL_MAILER=log` writes it to the log without delivering mail).
- **Large dimensions in small files (image bombs):** A tiny compressed PNG/WebP can expand to hundreds of megabytes in memory; `StoreProfilePhoto::assertReasonableSize()` checks header dimensions before decoding and throws `ValidationException` on `'photo'`, which `MapsActionErrors` maps to `form.photo`.
- **Rotating `APP_KEY`:** Changing `APP_KEY` changes every `BannedEmail::hash()` output, allowing previously rejected email addresses to pass `EmailCanRegister`.
- **Reverse proxy stripping HTTPS:** Without `TRUSTED_PROXIES` (`bootstrap/app.php`) and `URL::forceScheme('https')` (`AppServiceProvider`), Fortify's signed verification link signature fails when checked against `http://` behind an HTTPS proxy.

## Practice

1. Trace what happens if someone uploads a corrupt `.jpg` that passes MIME sniffing in `RegisterForm` but fails decoding in `StoreProfilePhoto`.
   Expected answer: `ImageManager::decodePath()` throws `DecoderException`, `StoreProfilePhoto` throws `ValidationException` for `'photo'`, `MapsActionErrors` re-keys it to `'form.photo'`, and no `User` row is inserted.
2. Find where the minimum registration age (`22`) is configured and how `RegisterForm` reads it.
   Expected answer: `config/hiking.php` defines `'minimum_age' => 22`, read via `config('hiking.minimum_age')` in `app/Livewire/Forms/RegisterForm.php` (and `ProfileForm.php`).
3. Trace which field displays the error if `RateLimiter::tooManyAttempts()` triggers on `Pages\Register`.
   Expected answer: `Pages\Register::register()` throws `ValidationException::withMessages(['form.email' => ...])`, displaying under the email `<x-input name="form.email">` component.
