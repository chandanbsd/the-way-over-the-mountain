# Serve private profile photos
covers: checking UserPolicy::viewPhoto on every photo request and returning a uniform placeholder when hidden or missing

This chapter traces [the private profile photo delivery flow](../architecture/README.md#private-profile-photo-delivery) across `<x-avatar>`, `ProfilePhotoController`, `UserPolicy::viewPhoto`, and the `local` filesystem disk.

## The flow

```mermaid
flowchart LR
    View["Blade view: <x-avatar :user='$person' />"] -->|"photo_path != null & not hidden"| Route["GET /photos/{user} (profile-photos.show)"]
    View -->|"isHidden()"| StaticPlaceholder["asset('images/placeholder-avatar.svg')"]
    Route --> Ctrl["ProfilePhotoController::__invoke"]
    Ctrl -->|"ctype_digit & User::find"| Policy["UserPolicy::viewPhoto($viewer, $owner)"]
    Policy -->|"allowed & Storage::disk('local')->exists"| File["200 JPEG (private, no-store)"]
    Policy -->|"missing, denied, hidden, or no file"| Placeholder["200 placeholder-avatar.svg (private, no-store)"]
```

Notice that `ProfilePhotoController` treats missing users, missing files, hidden statuses, and unauthorized viewers identically, returning the same SVG placeholder with HTTP 200 and `Cache-Control: private, no-store`.

## Walkthrough

### 1. Choosing the avatar source in an anonymous Blade component

`resources/views/components/avatar.blade.php` is an anonymous Blade component (a template file without a backing PHP class). Its `@props` directive declares default attributes, and `$attributes->merge()` combines caller-provided CSS classes:

```blade
{{-- resources/views/components/avatar.blade.php --}}
@props(['src' => null, 'name' => null, 'user' => null, 'size' => 'md'])

@php
    if ($user) {
        $name = $user->displayName();
        $src = match (true) {
            $user->isHidden() => asset('images/placeholder-avatar.svg'),
            $user->photo_path !== null => route('profile-photos.show', $user),
            default => null,
        };
    }
```

When `$user` has status `Blocked` or `Deleted`, `$user->isHidden()` returns `true` and `$user->displayName()` returns `'Deleted User'`, so the HTML does not even call `profile-photos.show`. When `$user` has no `photo_path` (such as the seeded admin), the component renders an initials badge on `bg-mist`. Otherwise it links to `route('profile-photos.show', $user)`.

### 2. Defining the single photo route and invokable controller

`routes/web.php` registers an invokable controller route with no `auth` middleware because approved staff photos are visible to guests:

```php
// routes/web.php
Route::get('/photos/{user}', ProfilePhotoController::class)->name('profile-photos.show');
```

In `app/Http/Controllers/ProfilePhotoController.php`, `__invoke()` handles every request:

```php
// app/Http/Controllers/ProfilePhotoController.php
private const HEADERS = ['Cache-Control' => 'private, no-store'];

public function __invoke(Request $request, string $user): Response
{
    $owner = ctype_digit($user) ? User::query()->find($user) : null;

    $visible = $owner !== null
        && $owner->photo_path !== null
        && Gate::forUser($request->user())->allows('viewPhoto', $owner)
        && Storage::disk('local')->exists($owner->photo_path);

    if (! $visible) {
        return $this->placeholder();
    }

    return Storage::disk('local')->response($owner->photo_path, null, self::HEADERS);
}
```

Passing raw string `$user` instead of route-model binding (`User $user`) avoids Laravel's automatic 404 response when an ID does not exist; `ctype_digit($user)` guarantees only numeric IDs hit `User::query()->find()`. `Gate::forUser($request->user())` passes `null` when the visitor is a guest.

### 3. Enforcing visibility tiers in `UserPolicy::viewPhoto`

`app/Policies/UserPolicy.php` accepts a nullable `?User $viewer` so Laravel's Gate evaluates guests instead of denying them automatically:

```php
// app/Policies/UserPolicy.php
public function viewPhoto(?User $viewer, User $owner): bool
{
    if ($viewer?->is($owner)) {
        return true;
    }

    if ($owner->isHidden()) {
        return false;
    }

    if ($owner->isStaff() && $owner->isApproved()) {
        return true;
    }

    if (! $viewer?->isApproved()) {
        return false;
    }

    return $owner->isApproved() || $viewer->isStaff();
}
```

The decision table resolves top to bottom:
- **Owner (`$viewer?->is($owner)`):** always allowed, including pending or blocked users viewing their own avatar.
- **Hidden owner (`Blocked` or `Deleted`):** denied to everyone else.
- **Approved staff (`Admin` or `Organizer`):** visible to any viewer, including guests on the About page.
- **Unapproved viewer (guest, `Pending`, or `Rejected`):** denied for non-staff photos.
- **Approved viewer:** sees approved members' photos; only approved staff also see pending and rejected applicants' photos.

### 4. Streaming from the private disk vs. returning the placeholder

In `config/filesystems.php`, the `local` disk points to `storage_path('app/private')` (`'serve' => true`, though photos are served exclusively through `ProfilePhotoController` and not linked via `public/storage`). When `$visible` is false, `placeholder()` serves `public/images/placeholder-avatar.svg` with `Content-Type: image/svg+xml` and `Cache-Control: private, no-store`.

## Alternatives and why this one

- **Private `local` disk behind `ProfilePhotoController` instead of `public/storage` symlinks:** Chosen because membership statuses and roles change dynamically, and blocked, deleted, or unapproved photos must become inaccessible immediately without moving files on disk ([ADR 0006](../../adr/0006-private-profile-photos.md)).
- **Returning HTTP 200 placeholder SVG instead of HTTP 403/404:** Chosen so responses reveal neither whether a numeric user ID exists nor whether that user uploaded a photo (docblock in `app/Http/Controllers/ProfilePhotoController.php`).
- **`Cache-Control: private, no-store` header on both real photos and placeholders:** Chosen so shared browsers and proxies do not retain cached photos after a member is blocked, deleted, or logs out (`inferred` from the dynamic revocation requirement in [ADR 0006](../../adr/0006-private-profile-photos.md)).

## Pitfalls and failure modes

- **Caching photos in browsers or reverse proxies:** Serving private photos without `private, no-store` would allow a previously authorized browser or proxy cache to show a blocked member's photo after revocation.
- **Route-model binding instead of manual lookup:** Using `User $user` in `ProfilePhotoController::__invoke` would return HTTP 404 for unknown IDs while returning HTTP 200/403 for existing users, leaking user existence.
- **Adding `auth` middleware to `profile-photos.show`:** Doing so would break approved admin and organizer avatars on the public `/about` page for logged-out visitors.
- **Storing photos on the `public` disk:** Any file written to `storage/app/public` bypasses `UserPolicy` once `storage:link` exposes `/storage/*`.

## Practice

1. Trace what `GET /photos/999` returns when user `999` does not exist.
   Expected answer: `ProfilePhotoController::__invoke` gets `$owner = null`, sets `$visible = false`, and returns `public/images/placeholder-avatar.svg` with HTTP 200 and `Cache-Control: private, no-store`.
2. Trace whether an approved regular `Member` can view the photo of a `Pending` applicant by visiting `/photos/{pendingId}`.
   Expected answer: No; in `UserPolicy::viewPhoto()`, `$owner->isApproved()` is false and `$viewer->isStaff()` is false, so `viewPhoto()` returns `false` and the controller returns the placeholder SVG.
3. Locate where `User::isHidden()` is checked outside `UserPolicy::viewPhoto()`.
   Expected answer: `User::displayName()`, `User::bannerTone()`, and `resources/views/components/avatar.blade.php` all check `$user->isHidden()`.
