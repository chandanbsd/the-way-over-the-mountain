# Configure group settings and render public pages
covers: managing group identity in GroupSetting and rendering the public Field Survey layout, About page, and placeholder screens

This chapter traces group configuration and public page rendering across `Manage\Group`, `UpdateGroupSettings`, `GroupSetting`, `Pages\About`, `Pages\UpcomingHikes`, `Pages\MyHikes`, `site-header.blade.php`, and the Field Survey UI components (see [Components](../architecture/README.md#components) and [Data](../architecture/README.md#data)).

## The flow

```mermaid
flowchart LR
    Admin["Approved Admin -> /manage/group"] --> GroupPage["Manage\\Group + GroupForm"]
    GroupPage --> UpdateAction["UpdateGroupSettings::handle"]
    UpdateAction -->|"Gate::authorize('edit-group')"| Row[("SQLite group_settings (row 1)")]
    Row -->|"GroupSetting::current()"| Header["<x-site-header /> + layouts.app"]
    Header --> Upcoming["/ -> Pages\\UpcomingHikes"]
    Header --> MyHikes["/my-hikes -> Pages\\MyHikes"]
    Header --> About["/about -> Pages\\About"]
    About -->|"User::publicStaff()"| Staff["Approved Admins & Organizers"]
    About -->|"Gate::allows('viewAny') -> User::memberList()"| Members["Approved Members + Deleted User rows"]
```

Notice that `GroupSetting::current()` lazily creates row 1 with database defaults if `group_settings` is empty, and `Pages\About` gates the member query itself so unapproved visitors never execute `User::memberList()`.

## Walkthrough

### 1. Singleton settings row with `GroupSetting::current()`

`database/migrations/2026_11_07_025305_create_group_settings_table.php` creates `group_settings` with SQL defaults (`name = 'My Hiking Group'`, `default_timezone = 'UTC'`). `app/Models/GroupSetting.php` exposes one accessor:

```php
// app/Models/GroupSetting.php
public static function current(): self
{
    // refresh() loads the column defaults the database filled in
    return static::query()->first() ?? static::query()->create()->refresh();
}
```

When `create()` inserts an empty row, Eloquent's in-memory model does not contain SQLite's column defaults (`name`, `default_timezone`), so `->refresh()` immediately fetches them back from SQLite. `DatabaseSeeder` calls `GroupSetting::current()` on startup, and `site-header.blade.php`, `About`, `Manage\Group`, and `MembershipApproved` read it.

### 2. Updating group settings (`Manage\Group` and `UpdateGroupSettings`)

`/manage/group` sits behind `can:edit-group` (approved admins only). `app/Livewire/Forms/GroupForm.php` validates `name` (`required`, `max:80`), `description` (`nullable`, `max:2000`), and `default_timezone` (`required`, `timezone:all`). `app/Livewire/Manage/Group.php` converts empty description strings to `null` and calls `UpdateGroupSettings`:

```php
// app/Actions/UpdateGroupSettings.php
public function handle(User $actor, array $data): GroupSetting
{
    $actor->refresh();

    Gate::forUser($actor)->authorize('edit-group');

    $settings = GroupSetting::current();
    $settings->update($data);

    return $settings;
}
```

### 3. Rendering staff and members on `/about`

`app/Livewire/Pages/About.php` passes `group`, `staff`, and conditionally `members` to `resources/views/livewire/pages/about.blade.php`:

```php
// app/Livewire/Pages/About.php
return view('livewire.pages.about', [
    'group' => GroupSetting::current(),
    'staff' => User::query()->publicStaff()->get(),
    // The member list is for approved members only; strangers never even query it.
    'members' => Gate::allows('viewAny', User::class) ? User::query()->memberList()->get() : null,
]);
```

In `app/Models/User.php`:
- `publicStaff()` selects `Approved` users whose `role` is `Admin` or `Organizer`.
- `memberList()` selects `Approved` users with `role = Member`, plus `Blocked` and `Deleted` users ordered at the end (`case when status in ('blocked', 'deleted') then 1 else 0 end`). For blocked and deleted accounts, `$member->displayName()` returns `'Deleted User'` and `<x-avatar>` shows the placeholder SVG.
- `UserPolicy::viewAny(User $viewer)` requires `$viewer->isApproved()`, so guests, `Pending`, and `Rejected` users receive `$members = null` and see only the group description and staff list.

### 4. Composing the Field Survey layout and UI primitives

`resources/views/components/layouts/app.blade.php` loads Vite assets (`@vite(['resources/css/app.css', 'resources/js/app.js'])`), `@livewireStyles`, `<x-site-header />`, `$slot`, `<x-toast />`, and `@livewireScripts`.

`resources/css/app.css` imports Tailwind CSS 4 (`@import 'tailwindcss';`) and locally bundled `@fontsource` fonts (`@fontsource-variable/archivo`, `@fontsource/eb-garamond`, `@fontsource/barlow-condensed`) under `@theme`:
- Square corners everywhere via `--radius-*: initial` (avatars add `rounded-full`).
- Warm paper palette (`paper`, `vellum`, `paper-deep`, `ink`, `ink-soft`, `contour`, `trail`, `water`, `water-text`, `olive`, `olive-text`, `moss`, `woodland`, `sand`, `mist`).
- Hard offset shadow token `--shadow-stamp: 3px 3px 0 var(--color-ink)` used only on primary buttons (`<x-button>`) and modals (`<x-modal>`).

`resources/views/components/` holds all hand-built anonymous Blade primitives (`avatar`, `badge`, `banner`, `button`, `card`, `contours`, `file-input`, `input`, `legend`, `modal`, `site-header`, `stones`, `tabs`, `tabs/item`, `toast`). In local development only (`abort_unless(app()->environment('local'), 404)`), `GET /design` renders `resources/views/design.blade.php` as a visual gallery of every component state.

`Pages\UpcomingHikes` (`/`) and `Pages\MyHikes` (`/my-hikes`) currently render Field Survey `<x-card>` + `<x-contours>` placeholders (`"No hikes are planned yet."` and `"Log in to see your hikes."` / `"You haven't signed up for any hikes yet."`).

## Alternatives and why this one

- **Hand-built anonymous Blade components instead of a third-party UI kit:** Chosen so components implement the Field Survey design system with zero external CSS/JS libraries ([ADR 0004](../../adr/0004-hand-built-ui-components.md), [ADR 0010](../../adr/0010-field-survey-design-language.md)).
- **Locally bundled `@fontsource` npm packages instead of Google Fonts CDN:** Chosen so browsers make zero third-party network requests ([ADR 0010](../../adr/0010-field-survey-design-language.md), comment in `resources/css/app.css`).
- **Keeping `Blocked` and `Deleted` users in `User::memberList()` as `"Deleted User"`:** Chosen so the visible member count never silently changes when an account is hidden (docblock in `app/Models/User.php`).
- **Storing `GroupSetting` in SQLite rather than environment variables:** Chosen so admins can edit group name, description, and default timezone from `/manage/group` without restarting the container (`inferred` from `Manage\Group` and `README.md` step 5).

## Pitfalls and failure modes

- **Missing Vite build manifest (`public/build/manifest.json`):** Running `php artisan serve` without `npm run dev` or `npm run build` causes `@vite(...)` in `layouts/app.blade.php` to throw a `ViteManifestNotFoundException`.
- **Reading `/design` in production:** `routes/web.php` checks `app()->environment('local')`, returning HTTP 404 in `production` (such as inside Docker).
- **Skipping `Gate::allows('viewAny', User::class)` in `About`:** Moving the check only into Blade (`@if`) would still execute `User::memberList()` and pass member records into Livewire component data even for unapproved viewers.

## Practice

1. Find why `GroupSetting::current()` calls `->refresh()` after `->create()`.
   Expected answer: SQLite fills column defaults (`'My Hiking Group'`, `'UTC'`) during `INSERT`; `refresh()` loads those database-assigned defaults onto the returned model instance.
2. Check who sees the `"Members"` section on `/about` and how blocked users appear inside it.
   Expected answer: Only approved users (`UserPolicy::viewAny`), and blocked/deleted users appear sorted after approved members with `displayName()` returning `"Deleted User"` and the placeholder avatar.
3. Find where the status banner (`unverified`, `pending`, `rejected`, `blocked`) is chosen and rendered on every page.
   Expected answer: `User::bannerTone()` selects the tone string, and `resources/views/components/site-header.blade.php` renders `<x-banner :tone="$bannerTone">` inside `<header>`.
