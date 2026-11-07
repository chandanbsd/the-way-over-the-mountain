# Architecture

The current architecture of The Way Over The Mountain. This document always describes the system **as it is now**. It has no history; for why a choice was made, see the decision records in [`docs/adr/`](adr/).

> **Status:** phase 1 (foundation and membership) is implemented. Hikes (phase 2), attendance and moderation (3) and data deletion (4) are planned, not built. This file is updated in the same pull request as any code that changes it.

## 1. What the system is

A self-hosted, single-group web app for small hiking groups. One installation serves exactly one group. Members register, an organizer approves them, and approved members sign up for hikes that organizers post.

| Concern | Choice |
|---|---|
| Language and framework | PHP 8.4, Laravel 13.40 |
| Screens | Livewire 4.4 components with Blade views |
| Styling and small interactions | Tailwind CSS 4 and Alpine.js, with hand-built components |
| Database | SQLite (one file) |
| Authentication | Laravel Fortify behind our own screens |
| Background work | Laravel queue (database driver) and scheduler |
| Email | Laravel Mail over SMTP from the environment: confirmation, password reset, approval notice (queued) |
| File storage | Laravel Storage, local disk; Intervention Image (GD) for resizing |
| Tests, style | Pest, Laravel Pint |
| Agent tooling | Laravel Boost |
| Packaging | One Docker container and one data folder |

## 2. Layers

Each layer calls only the layer below it.

```mermaid
flowchart TB
    subgraph UI["Presentation"]
        DS["Design system<br/>Tailwind tokens in app.css"]
        COMP["UI components<br/>resources/views/components"]
        PAGES["Pages<br/>Livewire component classes + Blade views"]
    end
    subgraph HTTP["HTTP layer"]
        ROUTES["Routes<br/>routes/web.php"]
        MW["Middleware"]
        POL["Policies<br/>who may do what"]
        REQ["Validation rules"]
    end
    subgraph DOMAIN["Domain"]
        ACT["Action classes<br/>one business rule each"]
        MODELS["Eloquent models + enums"]
    end
    subgraph INFRA["Infrastructure"]
        DB[("SQLite file")]
        FILES["Local disk<br/>photos"]
        QUEUE["Queue worker + scheduler"]
    end
    DS --> COMP --> PAGES
    ROUTES --> MW --> PAGES
    PAGES --> POL
    PAGES --> REQ
    PAGES --> ACT
    ACT --> MODELS
    MODELS --> DB
    ACT --> FILES
    QUEUE --> ACT
```

**The rule that keeps the codebase portable:** business rules live in action classes and policies, never in Livewire components, Blade views or controllers. Pages call actions. A future JSON API for a mobile app would call the same actions and policies.

## 3. One request, end to end

```mermaid
sequenceDiagram
    participant B as Browser
    participant R as Route + middleware
    participant L as Livewire component
    participant P as Policy
    participant A as Action
    participant M as Model
    participant S as SQLite
    B->>R: GET /
    R->>L: mount the page component
    L->>P: may this viewer see this?
    P-->>L: yes / no
    L->>M: query upcoming hikes
    M->>S: SELECT
    S-->>M: rows
    M-->>L: models
    L-->>B: HTML rendered from the Blade view
    Note over B,L: Later clicks (for example "Sign up") send a small request;<br/>the component runs an action and re-renders only what changed.
```

### Registration flow

```mermaid
sequenceDiagram
    participant P as Register page (Livewire)
    participant F as RegisterForm
    participant A as RegisterMember
    participant S as StoreProfilePhoto
    participant Q as Queue
    P->>F: validate (age ≥ 22, photo, EmailCanRegister ...)
    F-->>P: errors, or clean data
    P->>A: handle(data, photo)
    A->>A: EmailCanRegister again (banned or registered: one generic message)
    A->>S: resize and store on the private disk
    A->>A: create a pending member
    A->>Q: Registered event queues the confirmation email
    P->>P: log the person in, redirect to /
```

### Signing in

Fortify provides log in, log out, password reset and email verification; our Blade views in `resources/views/auth/` supply the screens. Login is limited to five attempts a minute per email and IP. Everyone may log in whatever their status. Middleware `EnsurePasswordIsChanged` (on every web request) sends anyone with `must_change_password` set, such as the seeded admin, to `/account/password`; only that page, Livewire requests and logout stay reachable. `/account` (edit profile) is allowed by `UserPolicy::updateProfile`, so rejected and blocked people get a 403 there but can still change their password.

### Approving and rejecting

`ApproveMember` and `RejectMember` (`app/Actions`) take the acting person and the applicant, reload both inside a database transaction (so a stale page cannot approve twice or act with revoked rights), authorize through `UserPolicy`, then change the status. Approval queues one `MembershipApproved` email after the transaction commits. Rejection records the permanent ban (`BannedEmail::ban`) and sends nothing. The `/manage/approvals` page (guarded by `auth` and the `access-manage` gate) lists people from the `User::awaitingReview()` scope: pending with a confirmed email. Emails use a Markdown theme in the design language (`resources/views/vendor/mail/html/themes/default.css`).

### Changing roles

`ChangeMemberRole` reloads actor and member inside a transaction before authorizing `UserPolicy::changeRole`. SQLite is configured with `transaction_mode = IMMEDIATE`, `journal_mode = WAL` and a 5 s `busy_timeout`, so read-decide-write rules run one at a time on fresh data: a just-demoted admin's stale copy cannot act, so the group can never be left without an admin. The admin-only `/manage/members` page (gate `edit-group`) uses it.

Components are class-based Livewire ([ADR 0014](adr/0014-own-registration-page-and-class-based-livewire.md)). Registration is our own page; Fortify provides email verification (now), and login, logout and password reset (next).

## 4. Roles and membership

Two independent fields on a user.

**Role:** `member`, `organizer`, `admin`.

**Status:** `pending`, `approved`, `rejected`, `blocked`, `deleted`.

```mermaid
stateDiagram-v2
    [*] --> pending: registers
    pending --> approved: organizer or admin approves
    pending --> rejected: organizer or admin rejects
    approved --> blocked: organizer or admin blocks (phase 3)
    approved --> deleted: deletion approved by admin (phase 4)
    blocked --> deleted: deletion approved by admin (phase 4)
    rejected --> deleted: deletion approved by admin (phase 4)
    rejected --> [*]: email is permanently banned
```

| Capability | Stranger | Pending / rejected / blocked | Approved member | Organizer | Admin |
|---|---|---|---|---|---|
| See group name, description | yes | yes | yes | yes | yes |
| See admins and organizers (names + photos) | yes | yes | yes | yes | yes |
| See hikes (future and past) with attendee **count** | yes | yes | yes | yes | yes |
| See member list and attendee names | no | no | yes | yes | yes |
| Sign up for a hike | no | no | yes | yes | yes |
| Approve or reject registrations | no | no | no | yes | yes |
| Post and manage hikes | no | no | no | yes | yes |
| Promote or demote roles | no | no | no | no | yes |
| Set the group name and default timezone | no | no | no | no | yes |

Pending, rejected and blocked people see the public view plus a status banner.

These rules are code in `app/Policies/UserPolicy.php` (`viewAny`, `approve`, `reject`, `changeRole`, `viewPhoto`, `updateProfile`) and two gates in `AppServiceProvider`: `access-manage` (approved organizers and admins) and `edit-group` (approved admins). Rights always need both the role and the `approved` status. Photos: owners always see their own; blocked and deleted photos are hidden from everyone else; admin and organizer photos are public; approved members see the photos of approved members; the photos of pending and rejected people are seen only by staff. Rules beyond the table: nobody changes their own role or approves themselves, only `approved` members can be promoted, and only `pending` members with a confirmed email can be approved or rejected.

## 5. Data model (phase 1)

```mermaid
erDiagram
    users {
        int id PK
        string first_name
        string last_name
        int age
        string email UK
        datetime email_verified_at "null until confirmed"
        string password
        boolean must_change_password
        string photo_path
        string role "member | organizer | admin"
        string status "pending | approved | rejected | blocked | deleted"
        datetime created_at
    }
    group_settings {
        int id PK "single row"
        string name
        text description
        string default_timezone
    }
    banned_emails {
        int id PK
        string email_hash UK "HMAC of the lowercased email, keyed with APP_KEY"
        string reason
        datetime banned_at
    }
```

Later phases add `hikes`, `hike_organizers`, `hike_attendees` (with start and end check-in times), `hike_photos` and `deletion_requests`.

Banned emails are stored as a **keyed hash** (HMAC-SHA256 with `APP_KEY`), not plain text, so a ban survives deleting the person's data without keeping their address. `APP_KEY` must be backed up and never rotated ([ADR 0012](adr/0012-banned-email-hash-is-keyed-with-app-key.md)).

`GroupSetting::current()` returns the single settings row, creating it with defaults on first use. `User::displayName()` returns `Deleted User` for blocked and deleted people.

## 6. Photos and privacy

All profile photos live on the **private** disk. A single route serves them, after a policy check.

```mermaid
flowchart TD
    REQ["Request for a profile photo"] --> OWN{"Is the photo's owner<br/>an admin or organizer<br/>and not deleted or blocked?"}
    OWN -- yes --> SERVE["Serve the photo"]
    OWN -- no --> VIEW{"Is the viewer<br/>an approved member?"}
    VIEW -- yes --> OWN2{"Is the owner blocked<br/>or deleted?"}
    OWN2 -- no --> SERVE
    OWN2 -- yes --> PLACE["Serve the placeholder avatar"]
    VIEW -- no --> PLACE
```

The route is `GET /photos/{user}` (`ProfilePhotoController`). Every refusal, including an unknown user, a missing file and a non-numeric id, returns the **same placeholder with the same status and headers** (`Cache-Control: private, no-store`), so nothing reveals whether a person exists. Uploads pass through `StoreProfilePhoto`: longest side at most 800 px, re-encoded as JPEG (dropping metadata), stored under `profile-photos/` on the private `local` disk ([ADR 0013](adr/0013-intervention-image-with-gd.md)).

Role changes need no file moves: promoting someone makes their photo public, demoting them makes it private again. Hike pictures (phase 2) live on the **public** disk because hikes are visible to everyone.

## 7. Presentation

- **Tokens** (colour, type, spacing) are defined once in `resources/css/app.css` and described in [`docs/design/`](design/README.md).
- **Components** are anonymous Blade components in `resources/views/components` (button, input, avatar, badge, card, tabs, modal, toast, status banner, photo upload, map). Pages use them as `<x-button>`, `<x-tabs>` and so on.
- **Alpine.js** handles purely client-side behaviour such as opening a menu. Anything that needs the server is a Livewire action.
- **Fonts** are bundled locally. No third-party requests at runtime.

### Pages and routes (phase 1)

| Route | Page | Who |
|---|---|---|
| `/` , `/my-hikes`, `/about` | Upcoming hikes, My hikes, About | everyone (empty states until phase 2) |
| `/register`, `/login`, `/forgot-password`, `/reset-password/{token}` | Account entry | guests |
| `/email/verify` | Confirm your email | signed in |
| `/account`, `/account/password` | Edit profile; change password | signed in (profile: pending or approved only) |
| `/photos/{user}` | Private photo route | everyone, policy-checked |
| `/manage/approvals` | Approve or reject registrations | approved organizers and admins |
| `/manage/members` | Promote and demote | approved admins |
| `/manage/group` | Group name, description, default timezone | approved admins |
| `/design` | Component gallery | local environment only |

Every page is wrapped in `x-layouts.app`, whose header shows the group name, a status banner for pending, rejected, blocked or unconfirmed people, the three tabs and the account menu. The About page shows admins and organizers to everyone and the member list (blocked and deleted people as "Deleted User") only to approved members. The Manage layout warns admins while the mailer is `log` or `array`.

## 8. Background work

| Job | Schedule | What it does |
|---|---|---|
| Wipe deleted data (phase 4) | Daily | Hard-deletes data for deletion requests approved more than six months ago |

SQLite also holds the queue, sessions and cache.

## 9. Deployment

```mermaid
flowchart LR
    USER["Browser"] --> PROXY["Reverse proxy (HTTPS)"] --> WEB
    subgraph CONTAINER["Docker container"]
        SUP["supervisord"] --> WEB["FrankenPHP :8080"]
        SUP --> WORKER["queue:work"]
        SUP --> SCHED["schedule:work"]
    end
    subgraph VOLUME["Mounted data folder → /data"]
        DBF[("database.sqlite")]
        PHOTOS["storage/ (photos, logs)"]
        KEY["app_key"]
    end
    WEB --> DBF
    WEB --> PHOTOS
    WORKER --> DBF
    SCHED --> DBF
```

One multi-stage image ([ADR 0009](adr/0009-single-container-deployment.md), [ADR 0015](adr/0015-frankenphp-and-supervisor-in-one-container.md)): Node builds the assets, Composer installs production libraries, and FrankenPHP serves the app with `supervisord` keeping the web server, queue worker and scheduler running. All state is in `/data` (`DB_DATABASE`, `LARAVEL_STORAGE_PATH`). On every start the entrypoint creates the folders, generates `APP_KEY` into `/data/app_key` if none was supplied, runs `migrate`, seeds the first admin if none exists, and caches configuration. Health check: `GET /up`. When `APP_URL` is `https://`, generated links are forced to https, and the app trusts the proxy's `X-Forwarded-*` headers (`TRUSTED_PROXIES`, default all) so it sees the original scheme and host: both are needed for signed email links to validate behind a TLS proxy. PHP upload limits are raised to carry the 5 MB photo limit. CI builds and smoke-tests the image on every pull request. A backup is a copy of the data folder, taken while the app is stopped (the database uses WAL mode); the folder includes the key that protects the ban list.

## 10. Testing and quality

- **Pest** for feature and unit tests. Policies and actions get the most coverage.
- **Pint** enforces code style.
- **Laravel Boost** gives coding agents the official Laravel skills, guidelines and a documentation search tool.
- Every pull request updates this file, the relevant decision records and the learn-to-code docs.

## 11. Planned, not yet designed in detail

Hikes and attendance (phases 2 and 3), the data-deletion flow (phase 4), the engagement dashboard (later), and a JSON API for mobile.
