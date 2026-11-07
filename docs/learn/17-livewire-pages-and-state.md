# 17. Livewire pages and state

Chapter 13 introduced Livewire for forms. Here we use it to build whole screens: the site shell, the About page and the group settings.

## Pages are routed components

```php
Route::livewire('/', UpcomingHikes::class)->name('home');
Route::livewire('/my-hikes', MyHikes::class)->name('my-hikes');
Route::livewire('/about', About::class)->name('about');
```

A route **name** (`->name('about')`) lets code build the URL with `route('about')`, so links keep working if a path ever changes.

```mermaid
flowchart TD
    REQ["GET /about"] --> ROUTE["Route::livewire → About"]
    ROUTE --> RENDER["About::render() gathers data"]
    RENDER --> VIEW["livewire/pages/about.blade.php"]
    VIEW --> LAYOUT["components/layouts/app.blade.php"]
    LAYOUT --> HEADER["x-site-header: group name, banner, tabs, account menu"]
```

## Data comes from `render()`

```php
public function render(): View
{
    return view('livewire.pages.about', [
        'group' => GroupSetting::current(),
        'staff' => User::query()->publicStaff()->get(),
        'members' => Gate::allows('viewAny', User::class) ? User::query()->memberList()->get() : null,
    ]);
}
```

`render()` runs on first load and after every interaction, so the page always reflects the database. Notice the member list is only queried when the **policy** allows it: strangers never fetch it, so there is nothing to leak.

### Query scopes: named, reusable queries

```php
#[Scope]
protected function publicStaff(Builder $query): void
{
    $query->where('status', MemberStatus::Approved)
          ->whereIn('role', [Role::Admin, Role::Organizer]);
}
```

`User::query()->publicStaff()->get()` reads like the sentence it means. Our three scopes are `awaitingReview` (the approval queue), `publicStaff` (the About page) and `memberList` (approved members plus blocked and deleted people, who appear only as **Deleted User** and are sorted last, so a blocked member's name cannot be guessed from their position).

## Who sees what on About

| Viewer | Group and description | Admins and organizers | Member list |
|---|---|---|---|
| Stranger, pending, rejected, blocked | yes | yes (names and photos) | no |
| Approved member, organizer, admin | yes | yes | yes |

Photos need no extra check in the page (pending and rejected people's photos are visible only to staff, never to ordinary members): `<x-avatar :user>` points at `/photos/{id}`, and that route applies `UserPolicy::viewPhoto` (chapter 12).

## The shell: one layout, one header

`<x-layouts.app>` includes `<x-site-header />` on every page, which shows:

- the **status banner** (`$user->bannerTone()` returns `unverified`, `pending`, `rejected`, `blocked` or `null`; blocked and deleted both show the blocked notice). The banner always carries words, never colour alone;
- the group name from `GroupSetting::current()`;
- the **tabs**, with the current one marked by `request()->routeIs('about')`;
- for guests, Log in and Register; for signed-in people, a **Manage** link (only if `@can('access-manage')`) and an account menu opened with Alpine.

```blade
@can('access-manage')
    <a href="{{ route('manage.approvals') }}">Manage</a>
@endcan
```

`@can` asks the same gates and policies as the rest of the app, so the menu can never offer something the server would refuse. The server remains the authority: hiding a link is a courtesy, not security.

## Empty states

Upcoming hikes and My hikes have no data yet (hikes arrive in phase 2), so each shows a friendly card with contour lines (`<x-contours />`, decoration only, hidden from screen readers with `aria-hidden`). A stranger on My hikes is invited to log in.

## Group settings

`/manage/group` (admins only) edits the group name, description and default timezone through `UpdateGroupSettings`, which authorizes the `edit-group` gate itself:

```php
public function handle(User $actor, array $data): GroupSetting
{
    $actor->refresh();
    Gate::forUser($actor)->authorize('edit-group');
    ...
}
```

The form validates with `'default_timezone' => ['required', 'timezone:all']`, which accepts only real timezone names such as `Europe/Lisbon`.

The Manage layout shows a warning while `config('mail.default')` is `log` or `array`: with no real mail server, confirmation and approval emails go nowhere, and registration cannot complete.

## Testing pages

Tests assert what each viewer sees *and does not see*:

```php
$this->get('/about')
    ->assertSee('Ada Admin')
    ->assertDontSee('Mia Member')
    ->assertDontSee(route('profile-photos.show', $member), false);
```

`assertDontSee(..., false)` with the photo URL proves a regular member's photo is not even linked for a stranger. Data-driven tests check the banner for every status and that blocked and deleted people appear as Deleted User but still count.

## Next

Chapter 18: packaging the app in Docker.
