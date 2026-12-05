# Architecture
covers: how the system is built: its parts, how they talk and the main flows

## What the system is

The Way Over The Mountain is a self-hosted web application for an independent hiking group. At this tip it implements group identity and settings, member registration with portrait upload and email verification, an organizer/admin approval queue with permanent keyed-hash bans on rejection, admin role management, personal profile and password management, and placeholder pages for upcoming hikes and a member's hikes.

Technology choices follow the records in `baseline/adr/`:

- **Runtime and UI:** PHP 8.4, Laravel 13, and class-based Livewire 4 components with `Livewire\Form` objects and Alpine.js ([ADR 0002](../../adr/0002-laravel-with-livewire.md), [ADR 0014](../../adr/0014-own-registration-page-and-class-based-livewire.md)).
- **Database:** SQLite with `WAL` journal mode, `IMMEDIATE` transactions, `busy_timeout = 5000`, `synchronous = NORMAL`, and foreign keys enabled for application tables, database sessions, database queue, and database cache ([ADR 0003](../../adr/0003-sqlite-as-the-database.md)).
- **UI primitives and visual system:** Anonymous Blade components in `resources/views/components/` styled with Tailwind CSS 4 (`@tailwindcss/vite`) and locally bundled Fontsource fonts (`@fontsource-variable/archivo`, `@fontsource/eb-garamond`, `@fontsource/barlow-condensed`) with zero third-party runtime requests ([ADR 0004](../../adr/0004-hand-built-ui-components.md), [ADR 0010](../../adr/0010-field-survey-design-language.md)).
- **Domain rules:** Single-purpose action classes in `app/Actions/` and authorization rules in `app/Policies/` ([ADR 0005](../../adr/0005-business-rules-in-actions-and-policies.md)).
- **Authentication and mail:** Laravel Fortify for email/password login, password resets, and email verification (with Fortify registration disabled in favor of `App\Livewire\Pages\Register`), plus queued Laravel Mail (`ShouldQueue`) over SMTP or `log` ([ADR 0007](../../adr/0007-email-login-with-fortify.md), [ADR 0011](../../adr/0011-email-for-verification-and-approval.md), [ADR 0014](../../adr/0014-own-registration-page-and-class-based-livewire.md)).
- **Private photos and image processing:** Local private disk storage served only through `ProfilePhotoController`, resized and re-encoded as EXIF-stripped JPEG via `intervention/image` v4 with the PHP `gd` driver ([ADR 0006](../../adr/0006-private-profile-photos.md), [ADR 0013](../../adr/0013-intervention-image-with-gd.md)).
- **Banned-email storage:** HMAC-SHA256 hashes keyed with `APP_KEY` stored in `banned_emails` ([ADR 0008](../../adr/0008-banned-emails-stored-hashed.md), [ADR 0012](../../adr/0012-banned-email-hash-is-keyed-with-app-key.md)).
- **Packaging and decisions:** Single-container `dunglas/frankenphp:1-php8.4` image managed by `supervisord` with all state under `/data` ([ADR 0009](../../adr/0009-single-container-deployment.md), [ADR 0015](../../adr/0015-frankenphp-and-supervisor-in-one-container.md)), and append-only decision records ([ADR 0001](../../adr/0001-record-architecture-decisions.md)).
- **Choices without an ADR:** Vite 8 asset bundling (`vite.config.js`), Laravel Pint formatting (`vendor/bin/pint`), Laravel Boost dev tooling (`boost.json`), and Pest dependencies in `composer.json` (no `tests/` directory exists at this commit).

## Big picture

### System context

```mermaid
flowchart LR
    Guest["Guest browser"] -->|HTTPS or HTTP| Proxy["Reverse proxy (optional TLS)"]
    Member["Member / Organizer / Admin browser"] -->|HTTPS or HTTP| Proxy
    Proxy -->|"HTTP + X-Forwarded-*"| App["The Way Over The Mountain container"]
    App -->|"SMTP (when MAIL_MAILER=smtp)"| Mail["External SMTP server"]
```

Only the optional reverse proxy and external SMTP server sit outside the application boundary; fonts, CSS, and JavaScript are bundled in `public/build/` so browsers make no external network requests.

### Container and runtime processes

```mermaid
flowchart TB
    Browser["Browser"] -->|HTTP :8080| Web["web: FrankenPHP + Caddy"]
    subgraph Container["Single Docker container (supervisord as www-data)"]
        Web
        Queue["queue: php artisan queue:work"]
        Scheduler["scheduler: php artisan schedule:work"]
    end
    subgraph Data["Mounted /data volume"]
        DB[("SQLite /data/database.sqlite")]
        Private["/data/storage/app/private/profile-photos/*.jpg"]
        Logs["/data/storage/logs/ + framework cache"]
        Key["/data/app_key"]
    end
    Web -->|SQLite WAL| DB
    Web -->|Read/write| Private
    Web -->|Reads APP_KEY| Key
    Queue -->|Polls jobs table| DB
    Queue -->|SMTP or log| OutMail["Mail transport"]
    Scheduler -->|Runs routes/console.php| AppCode["Laravel CLI"]
    Web -.->|Writes| Logs
    Queue -.->|Writes| Logs
```

`docker/entrypoint.sh` initializes `/data`, generates `/data/app_key` if `APP_KEY` is empty, runs `php artisan migrate --force`, seeds the initial admin and `GroupSetting` row (`DatabaseSeeder`), runs `php artisan optimize`, and starts `supervisord`.

## Components

Dependencies point strictly inward from HTTP and Livewire entry points to single-purpose actions, policies, and models. Following [the actions-and-policies standard](../../standards/actions-and-policies.md), Livewire components, forms, controllers, routes, and Blade views contain no domain mutations or authorization logic; actions reload mutable models inside `DB::transaction` and call `Gate::forUser($actor)->authorize(...)`.

```mermaid
flowchart TD
    Routes["routes/web.php & Fortify routes"] --> MW["Middleware: EnsurePasswordIsChanged, auth, can:*"]
    MW --> Pages["app/Livewire/Pages/* & Manage/*"]
    MW --> PhotoCtrl["app/Http/Controllers/ProfilePhotoController"]
    MW --> AuthViews["resources/views/auth/* (Fortify)"]
    Pages --> Forms["app/Livewire/Forms/* & MapsActionErrors"]
    Pages --> Actions["app/Actions/*"]
    AuthViews --> ResetAction["app/Actions/Fortify/ResetUserPassword"]
    Actions --> Policies["app/Policies/UserPolicy & AppServiceProvider Gates"]
    PhotoCtrl --> Policies
    Pages -.->|"View gating only"| Policies
    Actions --> Models["app/Models/* & app/Enums/*"]
    Actions --> Rules["app/Rules/EmailCanRegister"]
    Actions --> Mail["app/Mail/* & app/Notifications/*"]
    Forms --> Rules
    Pages --> Views["resources/views/livewire/* & components/*"]
```

| Module | Path | Responsibility |
|---|---|---|
| Routes & bootstrap | `routes/web.php`, `bootstrap/app.php` | Maps public, account, manage, `/design`, `/photos/{user}`, and `/up` routes; configures `trustProxies` and `EnsurePasswordIsChanged`. |
| Providers | `app/Providers/AppServiceProvider.php`, `FortifyServiceProvider.php` | Forces HTTPS scheme when `app.url` is `https://`; defines `access-manage` and `edit-group` gates; wires Fortify auth views, password reset action, and `login` rate limiter. |
| Middleware | `app/Http/Middleware/EnsurePasswordIsChanged.php` | Redirects authenticated users with `must_change_password = true` to `account.password` (allowing only `account.password`, `logout`, and `*livewire*`). |
| Photo controller | `app/Http/Controllers/ProfilePhotoController.php` | Checks `UserPolicy::viewPhoto` and streams private JPEG files or `public/images/placeholder-avatar.svg` with `Cache-Control: private, no-store`. |
| Actions | `app/Actions/*.php`, `app/Actions/Fortify/ResetUserPassword.php` | Implements one operation per class (`RegisterMember`, `StoreProfilePhoto`, `ApproveMember`, `RejectMember`, `ChangeMemberRole`, `UpdateProfile`, `ChangePassword`, `UpdateGroupSettings`, `ResetUserPassword`). |
| Policies & rules | `app/Policies/UserPolicy.php`, `app/Rules/EmailCanRegister.php` | Centralizes membership visibility, approval/rejection, role-change, and profile-edit authorization; checks existing or banned email uniformly. |
| Livewire pages & forms | `app/Livewire/Pages/*`, `Manage/*`, `Forms/*`, `Concerns/*` | Renders screens, validates input via `Livewire\Form`, translates action `ValidationException` keys with `MapsActionErrors`, and dispatches UI toasts. |
| Models & enums | `app/Models/*`, `app/Enums/*` | Defines `User`, `BannedEmail`, `GroupSetting`, query scopes (`publicStaff`, `memberList`, `awaitingReview`), `Role`, and `MemberStatus`. |
| Mail & notifications | `app/Mail/MembershipApproved.php`, `app/Notifications/QueuedVerifyEmail.php` | Sends queued verification and approval emails styled with `resources/views/vendor/mail/html/themes/default.css`. |
| UI components | `resources/views/components/*`, `resources/css/app.css` | Provides Field Survey CSS tokens and anonymous Blade UI primitives (`button`, `card`, `modal`, `toast`, `avatar`, `banner`, `input`, `file-input`, `tabs`, `site-header`, `badge`, `legend`, `stones`, `contours`). |

## Key flows

### Registration and email verification

```mermaid
sequenceDiagram
    actor Guest
    participant Page as "Pages\Register"
    participant Action as RegisterMember
    participant Photo as StoreProfilePhoto
    participant Disk as "local disk"
    participant DB as SQLite
    participant Queue as "queue:work"

    Guest->>Page: Submit form + photo
    Page->>Page: Validate RegisterForm + EmailCanRegister
    Page->>Page: RateLimiter register:ip (5/hour)
    Page->>Action: handle(data, photo)
    Action->>Action: Re-validate EmailCanRegister
    Action->>Photo: handle(photo)
    Photo->>Photo: Check header size, orient, scale <= 800px, encode JPEG
    Photo->>Disk: Write profile-photos/uuid.jpg
    Action->>DB: Insert User (role=member, status=pending)
    Action->>DB: Dispatch Registered -> enqueue QueuedVerifyEmail
    Page->>Page: Auth::login(user), regenerate session
    Page-->>Guest: Redirect to /
    Queue->>DB: Read jobs table
    Queue-->>Guest: Send signed verification link
    Guest->>Page: GET /email/verify/id/hash
    Page->>DB: Set email_verified_at
```

### Approval and rejection

```mermaid
sequenceDiagram
    actor Staff as "Approved Organizer or Admin"
    participant UI as "Manage\Approvals"
    participant Approve as ApproveMember
    participant Reject as RejectMember
    participant Policy as UserPolicy
    participant DB as SQLite

    alt Approve applicant
        Staff->>UI: Click Approve
        UI->>Approve: handle(actor, member)
        Approve->>DB: BEGIN IMMEDIATE transaction
        Approve->>DB: refresh actor and member
        Approve->>Policy: authorize('approve', member)
        Policy-->>Approve: staff & approved & not self & pending & verified
        Approve->>DB: Update status = approved, COMMIT
        Approve->>DB: Enqueue MembershipApproved mail
        UI-->>Staff: Toast "Member approved"
    else Reject applicant
        Staff->>UI: Confirm Reject in modal
        UI->>Reject: handle(actor, member)
        Reject->>DB: BEGIN IMMEDIATE transaction
        Reject->>DB: refresh actor and member
        Reject->>Policy: authorize('reject', member)
        Reject->>DB: Update status = rejected
        Reject->>DB: Insert BannedEmail (HMAC-SHA256 with APP_KEY), COMMIT
        UI-->>Staff: Toast "Registration rejected"
    end
```

### Role change

```mermaid
sequenceDiagram
    actor Admin as "Approved Admin"
    participant UI as "Manage\Members"
    participant Action as ChangeMemberRole
    participant Policy as UserPolicy
    participant DB as SQLite

    Admin->>UI: Select new role
    UI->>UI: Role::tryFrom(role) or abort 422
    UI->>Action: handle(actor, member, newRole)
    Action->>DB: BEGIN IMMEDIATE transaction
    Action->>DB: refresh actor and member
    Action->>Policy: authorize('changeRole', [member, newRole])
    Policy-->>Action: actor is approved admin & target is approved & not self
    Action->>DB: Update role, COMMIT
    UI-->>Admin: Toast "Role updated"
```

### Private profile photo delivery

```mermaid
sequenceDiagram
    actor Viewer as "Browser (Guest or Authenticated)"
    participant Ctrl as ProfilePhotoController
    participant Policy as UserPolicy
    participant Disk as "local disk (storage/app/private)"

    Viewer->>Ctrl: GET /photos/{user}
    Ctrl->>Ctrl: ctype_digit(user) ? User::find(user) : null
    alt owner exists and photo_path not null
        Ctrl->>Policy: allows('viewPhoto', owner)
        Policy-->>Ctrl: true for self, approved staff, approved member->approved member, or staff->pending/rejected
    end
    alt visible and file exists on local disk
        Ctrl->>Disk: Read photo_path
        Ctrl-->>Viewer: 200 JPEG (Cache-Control: private, no-store)
    else missing, unauthorized, or hidden status
        Ctrl-->>Viewer: 200 public/images/placeholder-avatar.svg (Cache-Control: private, no-store)
    end
```

### Seeded admin forced password change

```mermaid
sequenceDiagram
    actor Admin
    participant Fortify as "POST /login"
    participant MW as EnsurePasswordIsChanged
    participant Page as "Pages\ChangePassword"
    participant Action as ChangePassword
    participant DB as SQLite

    Admin->>Fortify: Submit ADMIN_EMAIL + ADMIN_PASSWORD
    Fortify-->>Admin: Authenticated session (must_change_password = true)
    Admin->>MW: Request any app route except account.password or logout
    MW-->>Admin: Redirect to /account/password
    Admin->>Page: Submit current and new password
    Page->>Action: handle(user, current, new)
    Action->>DB: Update password hash, set must_change_password = false
    Page-->>Admin: Redirect to /
```

## Data

Domain state lives in three tables alongside Laravel's standard framework tables (`sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`):

```mermaid
erDiagram
    users {
        bigint id PK
        string first_name
        string last_name
        int age
        string email UK
        timestamp email_verified_at
        string password
        string photo_path
        string role
        string status
        boolean must_change_password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    banned_emails {
        bigint id PK
        string email_hash UK
        string reason
        timestamp banned_at
        timestamp created_at
        timestamp updated_at
    }
    group_settings {
        bigint id PK
        string name
        text description
        string default_timezone
        timestamp created_at
        timestamp updated_at
    }
```

- **`users`:** Written by `AdminSeeder` (initial admin with `must_change_password = true`), `RegisterMember` (`role = member`, `status = pending`), Fortify (`email_verified_at`, `password`, `remember_token`), `ResetUserPassword` (`password`, `must_change_password = false`), `ChangePassword`, `UpdateProfile`, `ApproveMember`, `RejectMember`, and `ChangeMemberRole`. `role` and `status` are excluded from `User` `#[Fillable]` and set only via `forceFill()`.
- **`banned_emails`:** Written inside `RejectMember`'s transaction via `BannedEmail::ban($member->email, 'rejected')`. Read by `EmailCanRegister` during registration.
- **`group_settings`:** Single-row table lazily initialized by `GroupSetting::current()` (with defaults `name = 'My Hiking Group'`, `default_timezone = 'UTC'`) and updated by `UpdateGroupSettings`.

## State machines

`User::$status` uses `App\Enums\MemberStatus`. Email verification (`email_verified_at`) is a separate prerequisite gate before a `Pending` user enters `User::awaitingReview()`.

```mermaid
stateDiagram-v2
    [*] --> Pending: RegisterMember
    state Pending {
        [*] --> Unverified: email_verified_at is null
        Unverified --> AwaitingReview: Email verified (Fortify)
    }
    AwaitingReview --> Approved: ApproveMember (staff)
    AwaitingReview --> Rejected: RejectMember (staff + BannedEmail)
```

`MemberStatus` also defines `Blocked` and `Deleted` cases. `User::isHidden()`, `User::bannerTone()`, `User::displayName()` (returns `"Deleted User"`), `User::memberList()`, `UserPolicy::viewPhoto()`, and `UserPolicy::updateProfile()` all enforce hiding and read restrictions for `Blocked` and `Deleted` users, though no action in the codebase transitions a record into `Blocked` or `Deleted` at this tip.

## Security

- **Authorization boundary:** Every mutating action authorizes via `Gate::forUser($actor)->authorize(...)` against `UserPolicy` or `AppServiceProvider` gates (`access-manage`, `edit-group`). Routes enforce `auth`, `can:access-manage`, and `can:edit-group` before rendering Manage pages.
- **Anti-enumeration:** `EmailCanRegister` returns `"This email can't be used to register."` for both already-registered and banned emails. `ProfilePhotoController` returns `placeholder-avatar.svg` with HTTP 200 and `Cache-Control: private, no-store` for non-existent users, missing files, hidden users, and unauthorized viewers alike.
- **Keyed ban hashes:** `BannedEmail::hash()` computes `hash_hmac('sha256', strtolower(trim($email)), config('app.key'))` so leaked hashes cannot be dictionary-checked without `APP_KEY`.
- **Upload defenses:** `RegisterForm` and `ProfileForm` validate `image`, `mimes:jpg,jpeg,png,webp`, `max:5120` (5 MB). `StoreProfilePhoto` reads image headers (`getimagesize`) to reject dimensions over `8000` px or `25,000,000` pixels before GD decoding, re-encodes to JPEG quality 85 (stripping metadata), and saves under a random UUID on the private `local` disk (`storage/app/private`).
- **Rate limiting and proxy trust:** `FortifyServiceProvider` limits `login` to 5 attempts per minute per lowercased email + IP. `Pages\Register` limits `register:<ip>` to 5 attempts per hour. `bootstrap/app.php` trusts forwarded headers (`TRUSTED_PROXIES`, defaulting to `*`) and `AppServiceProvider` forces `https` URL generation when `APP_URL` starts with `https://` so signed verification and password-reset URLs validate behind TLS-terminating proxies.

## Failure model

- **Concurrency and stale-actor protection:** `config/database.php` sets SQLite `transaction_mode` to `IMMEDIATE` and `busy_timeout` to `5000` ms. `ApproveMember`, `RejectMember`, and `ChangeMemberRole` wrap `refresh()` + policy check + save inside `DB::transaction`, preventing two concurrent admins from demoting each other or two organizers from double-approving and sending duplicate welcome emails.
- **Asynchronous mail:** `QueuedVerifyEmail` and `MembershipApproved` implement `ShouldQueue` on the `database` queue connection (`jobs` table). `supervisord` runs `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`, moving exhausted jobs to `failed_jobs`. When `MAIL_MAILER` is `log` or `array`, `resources/views/components/layouts/manage.blade.php` renders a warning banner in the Manage area.
- **Photo replacement ordering:** `UpdateProfile` writes and encodes the new photo before saving `photo_path` to SQLite, and deletes the previous file only after the database update succeeds.

## Known limits

- **Unimplemented hikes and account blocking/deletion actions:** `UpcomingHikes` (`/`), `MyHikes` (`/my-hikes`), and `MemberStatus::Blocked` / `MemberStatus::Deleted` UI/model hooks exist, but posting hikes, joining hikes, and blocking or deleting accounts are not implemented at this tip.
- **Single-writer SQLite:** `IMMEDIATE` transactions serialize concurrent writes under one file lock (`busy_timeout = 5000`), suited to small-group traffic.
- **No test suite directory at tip:** `composer.json` includes `pestphp/pest`, `pestphp/pest-plugin-laravel`, and `pestphp/pest-plugin-drift`, and `README.md` documents `php artisan test`, but the `tests/` directory is absent at this commit.
