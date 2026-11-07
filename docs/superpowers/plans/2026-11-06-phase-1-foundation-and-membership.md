# Phase 1: Foundation and Membership Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship a working, installable app where a group is named, people register with a photo, organizers approve them, admins manage roles, and every visitor sees the right view.

**Architecture:** Laravel 13 with Livewire 4 pages over SQLite. Business rules live only in action classes and policies. Hand-built Blade components follow the field survey design language. Delivered as stacked pull requests, each with tests and docs.

**Tech Stack:** PHP 8.4, Laravel 13, Livewire 4, Tailwind CSS 4, Alpine.js, SQLite, Fortify, Pest, Pint, Laravel Boost, Docker.

**Spec:** `docs/superpowers/specs/2026-11-06-the-way-over-the-mountain-design.md` (also read `docs/architecture.md`, `docs/design/README.md` and `docs/adr/`).

## Global Constraints

- PHP 8.4, Laravel 13, Livewire 4, Tailwind CSS 4, Alpine.js, SQLite for data, queue, sessions and cache.
- No third-party UI component library. All components are anonymous Blade components in `resources/views/components`.
- Fonts (Archivo width axis, EB Garamond, Barlow Condensed) are bundled locally; no runtime requests to third parties.
- Design tokens exactly as in `docs/design/README.md` section 10. Square corners (no radius), hard offset shadows only on buttons and modals, crimson `trail` is the only action colour. Text meets WCAG AA; colour never carries meaning alone. Use `olive-text` and `water-text` for text.
- Business rules live only in action classes (`app/Actions`) and policies (`app/Policies`). Livewire components, routes and views contain none. Each action authorizes its actor through the policy itself.
- Roles: `member`, `organizer`, `admin`. Statuses: `pending`, `approved`, `rejected`, `blocked`, `deleted`.
- Login is email + password for everyone. Minimum registration age is **22**. Photo is required: JPEG, PNG or WebP, up to 5 MB, resized on upload. A person must confirm their email before appearing in the approval queue. Approval sends one email; rejection sends none.
- Banned and already-registered emails give the **same generic error**. Blocked and deleted people display as **Deleted User**.
- Profile photos are on the private disk and served only through the policy-checked route. Admin and organizer photos are public.
- Every pull request ships its tests and the docs it affects (learn chapters, `architecture.md`, decision records). `architecture.md` shows only the current state.
- Stacked pull requests via `gh stack`; one idea per PR, readable in one sitting; branches named `phase-1/NN-short-name`.
- TDD with Pest: failing test first, then the minimum code. Pint passes on every commit.

## Review Focus

Inputs the spec implies but a happy-path test would miss, most likely first. Each has a pinning test in the task named.

1. **Banned-email variants.** `Foo@Example.com `, `foo@example.COM` and the original all count as banned, and the error is identical to the "already registered" error. (PR 06, PR 10)
2. **Hostile uploads.** A text file renamed `.jpg`, a 5 MB + 1 byte image and a GIF are all rejected; a valid PNG is accepted and stored resized on the private disk. (PR 10)
3. **Photo leakage.** A stranger requesting a regular member's photo, a blocked member's photo, or a non-existent user's photo gets the identical placeholder response; nothing reveals whether the user exists. (PR 09)
4. **Role lockout.** A stale in-memory admin who was just demoted cannot demote others, so two admins demoting each other cannot leave zero admins; nobody changes their own role; pending people cannot be promoted. (PR 13)
5. **Direct URL access.** A member, a pending person and an unverified person requesting `/manage/*` by URL get 403, and a user who must change their password is redirected away from every page but the change-password page and logout. (PR 11, PR 12, PR 14)

## Stack mechanics

- **PR 00 (existing).** Open `plumbing/project-foundation` as a pull request into `main` (docs only). The maintainer reviews and merges it. All stacks start from `main` after that.
- **Three stacks, not one.** The spec says one stack per phase; fifteen PRs is too tall to review comfortably, so phase 1 is three stacks: **A: Foundation** (PRs 01-05), **B: Membership** (PRs 06-13), **C: Site and packaging** (PRs 14-15). Each stack is created with `gh stack init`, extended with `gh stack add phase-1/NN-name` and submitted with `gh stack submit`. The maintainer merges a stack from the bottom before the next stack begins.
- **Docs in every PR.** Learn chapters live in `docs/learn/NN-title.md`, each with diagrams (Mermaid) and teach the concept on its own terms from zero. Chapter numbers below are reserved; update `docs/README.md` index as chapters land.

## File Structure (end of phase 1)

```
app/Actions/            StoreProfilePhoto, RegisterMember, ApproveMember, RejectMember, ChangeMemberRole
app/Enums/              Role, MemberStatus
app/Http/Controllers/   ProfilePhotoController
app/Http/Middleware/    EnsurePasswordIsChanged
app/Livewire/ (or Livewire 4 single-file pages, follow `make:livewire` defaults)
                        pages for: upcoming hikes, my hikes, about, register, login, forgot/reset password,
                        verify email, account, change password, manage approvals, manage members, manage group
app/Mail/               MembershipApproved
app/Models/             User, GroupSetting, BannedEmail
app/Notifications/      QueuedVerifyEmail
app/Policies/           UserPolicy (+ gates in AppServiceProvider)
resources/views/components/   button badge card legend stones avatar input file-input banner tabs modal toast
resources/views/layouts/      app.blade.php
database/seeders/       AdminSeeder
config/hiking.php       admin seed values
docker/, Dockerfile, compose.yaml, README.md
```

---

## Stack A: Foundation

### PR 01: `phase-1/01-scaffold`: Laravel project, Livewire, Boost

**Files:**
- Create: the whole Laravel skeleton at the repo root (`composer.json`, `artisan`, `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `package.json`, `vite.config.js`, `.env.example`)
- Modify: `.gitignore` (merge Laravel's entries with the existing `.superpowers/` and `.DS_Store`), `docs/architecture.md` (confirm exact versions)
- Create: `CLAUDE.md`, `.ai/guidelines/project.md` (Boost output plus project rules), `docs/learn/00-setup.md`, `docs/learn/01-php-essentials.md`, `docs/learn/02-the-request-cycle.md`

**Interfaces:** Produces a runnable app (`php artisan serve`), `php artisan test` and `vendor/bin/pint --test` as the two quality commands every later PR runs.

- [ ] **Step 1:** In the scratchpad directory (not the repo) run `laravel new hiking-scratch`, choosing: no starter kit, Pest, SQLite; decline running npm. Copy the generated files into the repo root, merging `.gitignore`. Do not copy the scratch `.git`.
- [ ] **Step 2:** In `.env.example` set `DB_CONNECTION=sqlite`, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `APP_NAME="The Way Over The Mountain"`.
- [ ] **Step 3:** `composer require livewire/livewire`, then `composer require laravel/boost --dev` and `php artisan boost:install` (select Claude Code, guidelines and skills). Gitignore `.mcp.json`; commit `CLAUDE.md` and `.ai/`.
- [ ] **Step 4:** Create `.ai/guidelines/project.md` stating the Global Constraints that agents must follow (rules in actions/policies only, read `docs/design/`, docs and ADRs in every PR, no comparisons with other stacks in learn docs). Re-run `php artisan boost:update`.
- [ ] **Step 5:** Write the smoke test `tests/Feature/ExampleTest.php`: `it('serves the home page')` asserts `get('/')->assertOk()`. Run `php artisan test` → PASS. Run `vendor/bin/pint --test` → PASS. Run `npm install && npm run build` → success.
- [ ] **Step 6:** Write learn chapters 00 (installing PHP, Composer, Node; running the app; folder tour with a tree diagram), 01 (PHP from zero: variables, types, arrays, functions, classes, namespaces, enums, `declare(strict_types=1)`), 02 (routes, controllers, middleware, how a request travels, with the sequence diagram from `architecture.md`).
- [ ] **Step 7:** Commit: `feat: scaffold Laravel 13 with Livewire and Boost`.

### PR 02: `phase-1/02-ci`: GitHub Actions

**Files:** Create `.github/workflows/ci.yml`.

- [ ] **Step 1:** Workflow on `pull_request` and `push` to `main`: set up PHP 8.4 and Node, `composer install`, `npm ci && npm run build`, `vendor/bin/pint --test`, `php artisan test`.
- [ ] **Step 2:** Submit the stack; run `gh run watch` on the PR's run. Expected: green.
- [ ] **Step 3:** Add `docs/learn/03-testing-with-pest.md` (what a test is, Pest syntax, `it()`/`expect()`, running a single test, why TDD) and a "Quality checks" section in `docs/README.md`.
- [ ] **Step 4:** Commit: `ci: run Pint and Pest on every pull request`.

### PR 03: `phase-1/03-design-tokens`: fonts, Tailwind tokens, base layout

**Files:**
- Modify: `resources/css/app.css`, `package.json`
- Create: `resources/views/components/layouts/app.blade.php`, `tests/Unit/DesignTokensTest.php`, `tests/Feature/LayoutTest.php`, `docs/learn/04-blade-templates-and-components.md`, `docs/learn/05-tailwind-and-design-tokens.md`

**Interfaces:** Produces `<x-layouts.app title="...">{{ $slot }}</x-layouts.app>`: `<html lang="en">`, `<title>` = `"{title} · {config('app.name')}"`, Vite assets, `bg-paper text-ink font-reading` body. Produces every colour, font and shadow token as Tailwind utilities (`bg-paper`, `text-ink`, `font-data`, `shadow-stamp`, ...).

- [ ] **Step 1: failing tests.** `DesignTokensTest`: `it('defines every design token from the design doc')` reads `resources/css/app.css` and asserts it contains each of `--color-paper`, `--color-vellum`, `--color-paper-deep`, `--color-ink`, `--color-ink-soft`, `--color-contour`, `--color-trail`, `--color-water`, `--color-water-text`, `--color-olive`, `--color-olive-text`, `--color-moss`, `--color-woodland`, `--color-sand`, `--color-mist`, `--font-display`, `--font-reading`, `--font-data`, `--shadow-stamp`. `LayoutTest`: `it('renders the title with the app name')` via `$this->blade('<x-layouts.app title="About">x</x-layouts.app>')` `->assertSee('About · The Way Over The Mountain', false)`.
- [ ] **Step 2:** Run both → FAIL.
- [ ] **Step 3:** `npm i @fontsource-variable/archivo @fontsource/eb-garamond @fontsource/barlow-condensed`. In `app.css` import the Archivo width-axis variable file and the needed weights of the other two; add the `@theme` block exactly as `docs/design/README.md` §10, including `--radius-*: initial`. Create the layout component.
- [ ] **Step 4:** Run tests → PASS; `npm run build` → success; confirm built CSS and font files are in `public/build` and no request leaves the origin (check the built CSS for `fonts.googleapis`: expect none).
- [ ] **Step 5:** Write chapters 04 (Blade syntax, layouts, anonymous components, slots, props) and 05 (Tailwind utilities, `@theme` tokens, how our design tokens become classes).
- [ ] **Step 6:** Commit: `feat: add design tokens, local fonts and base layout`.

### PR 04: `phase-1/04-ui-primitives`: button, badge, card, legend, stones, avatar, `/design` gallery

**Files:** Create `resources/views/components/{button,badge,card,legend,stones,avatar}.blade.php`, `tests/Feature/Components/PrimitivesTest.php`, `tests/Feature/DesignGalleryTest.php`; modify `routes/web.php`; docs: update `docs/design/README.md` (component props), `docs/learn/06-building-ui-components.md`.

**Interfaces (Blade props, all following `docs/design/README.md` §7):**
- `<x-button variant="primary|ghost|destructive" href="">`: renders `<a>` if `href` is set, else `<button type="button">`.
- `<x-badge tone="sand|woodland">`.
- `<x-card>` with named slots `eyebrow`, `title`, `subtitle`, `legend`; default slot is the body.
- `<x-legend heading="">`.
- `<x-stones :taken="int" :total="int" />` renders `total` stone elements, the first `taken` in ink, the rest in moss, with `aria-label="{taken} of {total} taken"`.
- `<x-avatar :src="?string" :name="string" size="sm|md|lg" />`: circular, `mist` fallback when `src` is null; `alt` = `name`.
- Route `GET /design` exists **only when `app()->environment('local')`**.

- [ ] **Step 1: failing tests (`PrimitivesTest`).** `it('renders a link when href is given')` (`<a href="/x">`); `it('renders ghost, primary and destructive variants with distinct classes')`; `it('renders stones with an accessible label')` asserts `aria-label="5 of 8 taken"` and exactly 8 stone elements; `it('avatar uses the fallback when src is null')`. `DesignGalleryTest`: `it('shows the gallery locally')` → 200; `it('hides the gallery in production')` sets env production → 404.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement components and the gallery page (a plain Blade view listing every component in every state, the visual review surface). **Step 4:** Run → PASS; open `/design` locally and compare against the approved board in `.superpowers` / `docs/design`.
- [ ] **Step 5:** Chapter 06 (props, slots, `@class`, merging attributes, accessibility basics). **Step 6:** Commit: `feat: add UI primitives and a local design gallery`.

### PR 05: `phase-1/05-ui-forms-and-feedback`: input, file-input, banner, tabs, modal, toast

**Files:** Create `resources/views/components/{input,file-input,banner,tabs,modal,toast}.blade.php` (plus `tabs/item` if needed), `tests/Feature/Components/FormsAndFeedbackTest.php`; modify the `/design` gallery view; docs: `docs/learn/07-alpine-js-essentials.md`, update `docs/design/README.md`.

**Interfaces:**
- `<x-input name label type="text" hint="" />`: label `for` matches the input `id`; shows `$errors->first(name)` in `trail` text and sets `aria-describedby` and `aria-invalid="true"` when there is an error. `wire:model` attributes pass through.
- `<x-file-input name label accept />`: same label and error behaviour.
- `<x-banner tone="unverified|pending|rejected|blocked">{{ $slot }}</x-banner>`: `role="status"`; pending/unverified use `sand`, rejected/blocked use `paper-deep` with a `trail` border; always includes visible words.
- `<x-tabs>` with `<x-tabs.item href active>`: the active item has `aria-current="page"` and the dashed `trail` underline.
- `<x-modal name title>`: Alpine, `role="dialog"` `aria-modal="true"`, focus trapped, Escape closes, opened with `$dispatch('open-modal', 'name')`.
- `<x-toast />`: listens for a `toast` browser event with `{ message, tone }`; `role="status"`.

- [ ] **Step 1: failing tests.** `it('links the label to the input')`, `it('marks an invalid input for assistive tech')` (render with an error bag, assert `aria-invalid="true"` and the message), `it('banner announces itself as a status')`, `it('marks the active tab with aria-current')`, `it('modal declares itself a dialog')`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement; add each state to the gallery. **Step 4:** Run → PASS. Manually in `/design`: keyboard-tab through every component, open and close the modal with Escape, confirm the focus ring (3 px `water`, offset 2 px) is visible.
- [ ] **Step 5:** Chapter 07. **Step 6:** Commit: `feat: add form, banner, tabs, modal and toast components`.

---

## Stack B: Membership

### PR 06: `phase-1/06-data-model`: enums, migrations, models, factories

**Files:**
- Create: `app/Enums/Role.php`, `app/Enums/MemberStatus.php`, `app/Models/GroupSetting.php`, `app/Models/BannedEmail.php`, migrations for group_settings and banned_emails, a migration altering `users`, `database/factories/UserFactory.php` (modify), `tests/Unit/BannedEmailTest.php`, `tests/Unit/UserTest.php`, `tests/Unit/GroupSettingTest.php`, `docs/learn/08-migrations-and-eloquent.md`, `docs/learn/09-enums-casts-and-factories.md`; modify `docs/architecture.md` §5 if columns change.

**Interfaces (produced):**
- `enum Role: string { Member='member'; Organizer='organizer'; Admin='admin' }`
- `enum MemberStatus: string { Pending='pending'; Approved='approved'; Rejected='rejected'; Blocked='blocked'; Deleted='deleted' }`
- `users` columns: drop `name`; add `first_name`, `last_name`, `age` (unsigned tiny integer), `photo_path` (nullable string), `role` (default `member`), `status` (default `pending`), `must_change_password` (boolean, default false). Keep `email` unique, `email_verified_at`, `password`.
- `User`: casts `role` → `Role`, `status` → `MemberStatus`, `must_change_password` → bool, `password` hashed. Methods: `isAdmin(): bool`, `isOrganizer(): bool`, `isStaff(): bool` (admin or organizer), `isApproved(): bool`, `displayName(): string` (full name, or `"Deleted User"` when status is blocked or deleted).
- `UserFactory` states: `admin()`, `organizer()`, `approved()`, `pending()`, `rejected()`, `blocked()`, `unverified()`; default is a verified pending member.
- `GroupSetting`: columns `name` (default `"My Hiking Group"`), `description` (nullable), `default_timezone` (default `"UTC"`); `static current(): GroupSetting` returns the single row, creating it if missing.
- `BannedEmail`: columns `email_hash` (unique), `reason`, `banned_at`; `static hash(string $email): string` = `hash_hmac('sha256', strtolower(trim($email)), config('app.key'))`; `static isBanned(string $email): bool`; `static ban(string $email, string $reason): BannedEmail` (idempotent).

- [ ] **Step 1: failing tests.** `BannedEmailTest`: `it('treats case and whitespace variants as the same email')` bans `foo@example.com` then asserts `isBanned('Foo@Example.COM ')` is true; `it('stores no plain email')` asserts the row's columns contain no `@`; `it('banning twice keeps one row')`. `UserTest`: `it('shows Deleted User for blocked and deleted members')` (dataset of statuses), `it('isStaff is true for admins and organizers only')`. `GroupSettingTest`: `it('current() creates one row and then reuses it')`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Write migrations (SQLite), enums, models, factory states. **Step 4:** `php artisan migrate:fresh` succeeds; run tests → PASS.
- [ ] **Step 5:** ADR (next number) amending ADR 0008: the hash is keyed with `APP_KEY`, so **`APP_KEY` must be backed up and never rotated** without re-hashing. Chapters 08 and 09. **Step 6:** Commit: `feat: add membership data model`.

### PR 07: `phase-1/07-admin-seed`: seeded admin

**Files:** Create `config/hiking.php`, `database/seeders/AdminSeeder.php`, `tests/Feature/AdminSeederTest.php`; modify `database/seeders/DatabaseSeeder.php`, `.env.example`; docs: `docs/learn/10-seeders-and-configuration.md`.

**Interfaces:** `config('hiking.admin.email')` (env `ADMIN_EMAIL`, default `admin@example.com`) and `config('hiking.admin.password')` (env `ADMIN_PASSWORD`, default `change-me-now`). `AdminSeeder` creates an admin only if no admin exists: first and last name `Admin`, age 22, role admin, status approved, email verified, `must_change_password = true`. `DatabaseSeeder` runs `AdminSeeder` and `GroupSetting::current()`.

- [ ] **Step 1: failing tests.** `it('creates one approved, verified admin who must change the password')`; `it('is idempotent')` (run twice, one admin); `it('reads email and password from config')`; `it('does not create a second admin when one exists')`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS; `php artisan migrate:fresh --seed` succeeds. **Step 5:** Chapter 10. **Step 6:** Commit: `feat: seed the first admin from environment settings`.

### PR 08: `phase-1/08-policies`: authorization rules

**Files:** Create `app/Policies/UserPolicy.php`, `tests/Feature/Policies/UserPolicyTest.php`; modify `app/Providers/AppServiceProvider.php` (gates); docs: `docs/learn/11-authorization-with-policies.md`, `docs/architecture.md` §4.

**Interfaces (produced):**
- `UserPolicy::viewAny(User $viewer): bool`: approved members only (the member list).
- `UserPolicy::approve(User $actor, User $member): bool` and `reject(...)`: actor is approved staff, member is `pending` with a verified email, actor is not the member.
- `UserPolicy::changeRole(User $actor, User $member, Role $role): bool`: actor is an approved admin, member is `approved`, actor is not the member.
- `UserPolicy::viewPhoto(?User $viewer, User $owner): bool`: true if viewer is the owner; else false if the owner is blocked or deleted; else true if the owner is an approved admin or organizer; else true if the viewer is an approved member.
- `UserPolicy::updateProfile(User $actor, User $target): bool`: self only, status pending or approved.
- Gates `access-manage` (approved staff) and `edit-group` (approved admin).

- [ ] **Step 1: failing tests** using Pest datasets over actor kind × target kind: strangers/members/pending/unverified/organizers/admins. Name them for the rule, e.g. `it('lets organizers approve verified pending members only')`, `it('stops organizers changing roles')`, `it('keeps regular member photos from strangers')`, `it('shows organizer photos to strangers')`, `it('always lets people see their own photo')`, `it('hides blocked and deleted photos from everyone but the owner')`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS. **Step 5:** Chapter 11. **Step 6:** Commit: `feat: add membership policies and gates`.

### PR 09: `phase-1/09-profile-photos`: storage, resizing, serving

**Files:** Create `app/Actions/StoreProfilePhoto.php`, `app/Http/Controllers/ProfilePhotoController.php`, `public/images/placeholder-avatar.svg`, `tests/Feature/ProfilePhotoTest.php`, `tests/Unit/StoreProfilePhotoTest.php`; modify `routes/web.php`, `resources/views/components/avatar.blade.php` (accept `:user`), `composer.json`; docs: `docs/learn/12-file-storage.md`, an ADR for the image library, `docs/architecture.md` §6.

**Interfaces:**
- `StoreProfilePhoto::handle(UploadedFile $file): string`: resizes so the longest side is at most 800 px, re-encodes as JPEG, stores on the private `local` disk under `profile-photos/`, returns the path. Image library: the builder's choice (Intervention Image 3 with GD is the expected one); record it in an ADR.
- Route `GET /photos/{user}` named `profile-photos.show` → `ProfilePhotoController` (invokable). Allowed per `viewPhoto` → the file via `Storage::disk('local')->response($path)`; otherwise, and when the user or file does not exist, the placeholder SVG with the **same status and headers** (`Cache-Control: private, no-store`).
- `<x-avatar :user="$user" />`: `src` is the photo route; for blocked or deleted users it uses the placeholder directly and `alt="Deleted User"`.

- [ ] **Step 1: failing tests.** `StoreProfilePhotoTest`: `it('shrinks a large image to 800px')`, `it('stores on the private disk, not public')`. `ProfilePhotoTest`: `it('gives strangers a placeholder for regular members')`, `it('gives strangers the real photo for organizers and admins')`, `it('gives approved members the real photo of members')`, `it('serves the identical placeholder for blocked, deleted and unknown users')` (compare status and `content-type`/body hash across the three; **Review Focus 3**), `it('shows pending people their own photo')`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS. **Step 5:** Chapter 12; ADR for the library. **Step 6:** Commit: `feat: add private profile photos with a policy-checked route`.

### PR 10: `phase-1/10-registration`: sign up with confirmation email

**Files:** `composer require laravel/fortify`. Create `app/Actions/RegisterMember.php`, `app/Notifications/QueuedVerifyEmail.php`, a registration Livewire page and its form object, `tests/Feature/RegistrationTest.php`; modify `app/Models/User.php` (implement `MustVerifyEmail`, override `sendEmailVerificationNotification`), `config/fortify.php`, `routes/web.php`; docs: `docs/learn/13-forms-and-validation.md`, `docs/learn/14-mail-and-queues.md`, ADR (registration is our own page; Fortify handles login, logout, reset and verification), `docs/architecture.md`.

**Interfaces:**
- `RegisterMember::handle(array $data, UploadedFile $photo): User`: creates a `pending` `member` with the hashed password and the stored photo path (via `StoreProfilePhoto`), then fires `Registered` so the confirmation email is queued. `$data` keys: `first_name`, `last_name`, `age`, `email`, `password`.
- Validation (in the Livewire form object): `first_name`/`last_name` required, max 60; `age` integer, min 22, max 120; `email` valid, normalised lowercase and trimmed, and a custom rule that fails with the single message **"This email can't be used to register."** when it is banned **or** already registered; `password` minimum 10 characters, confirmed; `photo` required, `image`, mimes `jpg,jpeg,png,webp`, max 5120 KB.
- `QueuedVerifyEmail` extends Laravel's `VerifyEmail` and implements `ShouldQueue`.
- After registering the person is logged in and sent to `/` where the status banner says to check their email.

- [ ] **Step 1: failing tests.** `it('registers a pending member with a private photo')`; `it('rejects age 21 and accepts age 22')` (boundary); `it('queues the confirmation email')` (`Notification::fake()`, assert `QueuedVerifyEmail` sent to the user); `it('gives the same error for banned and already-registered emails')` (compare messages) and `it('catches banned-email variants')` (**Review Focus 1**); `it('rejects hostile uploads')` datasets: text file named `x.jpg`, GIF, 5121 KB image (**Review Focus 2**); `it('succeeds when the mail transport is down')` (queue the notification and make the mailer throw: the registration row exists).
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement the action, notification, form object and page in the design language, using the components from stack A. **Step 4:** Run → PASS; register by hand in the browser; open the logged mail (`MAIL_MAILER=log`). **Step 5:** Chapters 13 and 14; ADR; update architecture doc. **Step 6:** Commit: `feat: add member registration with email confirmation`.

### PR 11: `phase-1/11-login-and-account`: login, reset, account, forced password change

**Files:** Create Livewire pages (login, forgot password, reset password, verify-email notice with resend, account profile, change password), `app/Http/Middleware/EnsurePasswordIsChanged.php`, `tests/Feature/AuthTest.php`, `tests/Feature/AccountTest.php`; modify `app/Providers/FortifyServiceProvider.php`, `bootstrap/app.php` (middleware alias and web group), `routes/web.php`; docs: `docs/learn/15-authentication-with-fortify.md`, `docs/architecture.md`.

**Interfaces:**
- Fortify views point to our pages; login rate limit 5 per minute per email and IP.
- `EnsurePasswordIsChanged`: when `must_change_password` is true, redirects every request except the change-password route and logout to route `account.password`. Changing the password sets the flag to false.
- Account page edits first name, last name, age (still min 22) and photo for those `UserPolicy::updateProfile` allows (pending or approved, self only).

- [ ] **Step 1: failing tests.** `it('logs in with email and password')`, `it('rejects a wrong password')`, `it('throttles after five bad attempts')`, `it('sends password reset links')`, `it('forces the seeded admin to change the password first')` (visits `/`, `/about` and `/manage/approvals`, all redirect; **Review Focus 5**), `it('clears the flag after a change')`, `it('lets pending people edit their profile and stops rejected people')` (403).
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS; sign in as the seeded admin by hand and change the password. **Step 5:** Chapter 15. **Step 6:** Commit: `feat: add login, password reset, account and forced password change`.

### PR 12: `phase-1/12-approval`: approve and reject registrations

**Files:** Create `app/Actions/ApproveMember.php`, `app/Actions/RejectMember.php`, `app/Mail/MembershipApproved.php`, `resources/views/mail/membership-approved.blade.php` (plus mail theme CSS in the design language), the Manage approvals Livewire page and a Manage layout with nav, `tests/Feature/ApprovalTest.php`; modify `routes/web.php`; docs: `docs/learn/16-actions-and-the-service-layer.md`, `docs/architecture.md`.

**Interfaces:**
- `ApproveMember::handle(User $actor, User $member): void`: authorizes `approve` through the policy (throws `AuthorizationException`), sets status `approved`, queues `MembershipApproved` to the member.
- `RejectMember::handle(User $actor, User $member): void`: authorizes `reject`, sets status `rejected`, calls `BannedEmail::ban($member->email, 'rejected')`; sends no email.
- `MembershipApproved` implements `ShouldQueue`; subject "You're in: welcome to {group name}".
- Route `GET /manage/approvals` guarded by gate `access-manage`; lists pending **and verified** members with photo, name, age and Approve and Reject buttons; Reject opens a confirmation `x-modal`.

- [ ] **Step 1: failing tests.** `it('approves and queues exactly one email')`; `it('rejects and bans the email, sending nothing')`; `it('hides unverified people from the queue')`; `it('refuses unauthorized actors')` for member, pending and organizer-on-self; `it('refuses to approve someone who is not pending')`; `it('returns 403 on /manage/approvals for members, pending and unverified people')` (**Review Focus 5**); `it('lets a rejected email never register again')` (end to end with the registration page).
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS; walk through register → approve in the browser. **Step 5:** Chapter 16. **Step 6:** Commit: `feat: add approval queue with approve and reject actions`.

### PR 13: `phase-1/13-roles`: promote and demote

**Files:** Create `app/Actions/ChangeMemberRole.php`, the Manage members Livewire page, `tests/Feature/RoleChangeTest.php`; modify `config/database.php` (SQLite `transaction_mode` => `immediate` if supported by the installed Laravel version), `routes/web.php`; docs: update `docs/learn/16-...`, `docs/architecture.md`.

**Interfaces:**
- `ChangeMemberRole::handle(User $actor, User $member, Role $role): void`: inside a database transaction it reloads `$actor` and `$member` from the database, then authorizes `changeRole` and applies the role. Reloading is what makes a stale in-memory admin fail.
- Route `GET /manage/members`, gate `edit-group` (admins only): approved members with a role selector.

- [ ] **Step 1: failing tests.** `it('promotes and demotes between member, organizer and admin')`; `it('refuses changing your own role')`; `it('refuses promoting pending or rejected people')`; `it('stops a stale admin who was just demoted')` (admins A and B: A demotes B, then B's old instance tries to demote A → `AuthorizationException`; at least one admin remains; **Review Focus 4**); `it('stops organizers using the members page')` (403).
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS. **Step 5:** Chapter updates. **Step 6:** Commit: `feat: let admins promote and demote members`.

---

## Stack C: Site and packaging

### PR 14: `phase-1/14-public-site`: shell, tabs, About, banners, group settings

**Files:** Create Livewire pages for Upcoming hikes, My hikes, About and Manage group; `resources/views/components/site-header.blade.php`; modify `resources/views/components/layouts/app.blade.php`, `routes/web.php`; tests `tests/Feature/PublicSiteTest.php`, `tests/Feature/GroupSettingsPageTest.php`; docs: `docs/learn/17-livewire-pages-and-state.md`, `docs/architecture.md`.

**Interfaces:**
- Routes: `/` (Upcoming hikes), `/my-hikes`, `/about`, `/manage/group`.
- Layout header: the group name in the display font, `x-tabs` with Upcoming hikes, My hikes, About; Log in and Register for guests; an account menu and a Manage link (for staff) for signed-in people. A status `x-banner` appears above the tabs by status: unverified ("Check your email to confirm your address"), pending ("Your membership is pending approval"), rejected ("Your registration wasn't accepted"), blocked.
- Upcoming hikes and My hikes show friendly empty states with a contour decoration; My hikes asks guests to log in.
- About: group name and description; admins and organizers (names and avatars) visible to everyone; the member list rendered only when `Gate::allows('viewAny', User::class)`, each entry showing `displayName()` and `<x-avatar :user>`.
- Manage group: edit name (required, max 80), description, default timezone (must be in `timezone_identifiers_list()`), `edit-group` gate only. Manage layout shows a warning while `config('mail.default')` is `log` or `array`.

- [ ] **Step 1: failing tests.** `it('shows strangers the group, admins and organizers but no regular member')` (`assertSee` admin and organizer names; `assertDontSee` a member's name and their photo URL; **Review Focus 5 adjacent**); `it('shows approved members the member list')`; `it('shows blocked members as Deleted User and never their real name')`; `it('shows the right banner for each status')` dataset; `it('shows empty states for hikes')`; `it('lets only admins edit the group')` (403 for organizers); `it('rejects an unknown timezone')`; `it('warns admins when mail is not configured')`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS; compare each screen with the approved board and the design doc in the browser, keyboard-only pass, and a narrow-width (phone) pass. **Step 5:** Chapter 17. **Step 6:** Commit: `feat: add the public site shell, About page and group settings`.

### PR 15: `phase-1/15-docker`: packaging

**Files:** Create `Dockerfile`, `compose.yaml`, `docker/entrypoint.sh`, `docker/supervisord.conf` (and web server config), `README.md` (install in minutes), `docs/deploy/README.md`, `docs/learn/18-deployment-with-docker.md`, an ADR for the chosen web server; modify `.github/workflows/ci.yml` (add an image build job), `docs/architecture.md` §9.

**Interfaces:**
- One image: web server and PHP, `queue:work` and `schedule:work`, all under a process supervisor. Multi-stage build compiles assets.
- State in one mounted folder `/data`: `DB_DATABASE=/data/database.sqlite`, `LARAVEL_STORAGE_PATH=/data/storage`.
- Entrypoint on start: create the `/data` structure, `php artisan migrate --force`, `php artisan db:seed --class=DatabaseSeeder --force`, then start the supervisor.
- Environment documented: `APP_KEY` (**back up; losing it breaks the email ban list**), `APP_URL`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, SMTP `MAIL_*`.
- Health check: `GET /up` returns 200.

- [ ] **Step 1:** Write the Dockerfile, entrypoint, supervisor config and `compose.yaml`. **Step 2:** `docker compose build` → success; `docker compose up -d`; `curl -f http://localhost:8080/up` → 200; log in as the seeded admin and confirm the forced password change. If Docker is unavailable on the laptop, rely on the CI image-build job and say so in the PR.
- [ ] **Step 3:** Write the README (install in five steps, backup = copy the folder and keep the `APP_KEY`), the deploy doc and chapter 18. **Step 4:** Commit: `feat: package the app as a single Docker image`.

---

## Self-review

- **Spec coverage:** Seeded admin (07, 11 forced change), group name/description/timezone (14), registration with photo, name, age ≥ 22 and confirmation email (10), approval email and approval/reject with ban (12), hashed bans (06), roles and guardrails (08, 13), public/member/status views and Deleted User display (09, 14), mail warning (14), CI (02), Docker (15), design system and tokens (03-05), docs in each PR (all), stacked delivery (Stack mechanics). Blocking and deletion actions are deliberately out (phases 3 and 4); their *display* rules are covered (06, 09, 14).
- **Type consistency:** `Role`, `MemberStatus`, `User::displayName()`, `User::isStaff()`, `BannedEmail::{hash,isBanned,ban}`, `GroupSetting::current()`, `StoreProfilePhoto::handle`, `RegisterMember::handle`, `ApproveMember::handle`, `RejectMember::handle`, `ChangeMemberRole::handle`, policy method names and gate names are used identically across PRs.
- **Open items for the maintainer:** (1) three stacks instead of one; (2) the licence file (Apache 2.0 or similar) is not yet added; confirm before the repo goes public; (3) the keyed hash for banned emails (extra ADR) means `APP_KEY` must be preserved.
