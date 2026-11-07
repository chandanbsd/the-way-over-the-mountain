# 12. File storage and serving files

## Where uploaded files live

Laravel's **Storage** gives one API over *disks*. Ours:

| Disk | Folder | Reachable by URL? | We store |
|---|---|---|---|
| `local` | `storage/app/private` | **No**, never directly | profile photos |
| `public` | `storage/app/public` (linked to `public/storage`) | Yes, by anyone | hike pictures (phase 2) |

```mermaid
flowchart TD
    UP["Upload"] --> ACT["StoreProfilePhoto"] --> DISK[("local disk<br/>storage/app/private/profile-photos/uuid.jpg")]
    BROWSER["Browser asks for /photos/7"] --> CTRL["ProfilePhotoController"] --> POL{"UserPolicy::viewPhoto?"}
    POL -- yes --> DISK --> BROWSER
    POL -- no --> PH["placeholder avatar"] --> BROWSER
```

Because the private disk has no public URL, the **only** way to a photo is our route, and the route asks the policy every time ([ADR 0006](../adr/0006-private-profile-photos.md)).

```php
Storage::disk('local')->put('profile-photos/a.jpg', $bytes);
Storage::disk('local')->exists('profile-photos/a.jpg');
Storage::disk('local')->response('profile-photos/a.jpg');   // an HTTP response that streams the file
```

## Resizing on upload

`StoreProfilePhoto` is an **action**: one class, one job, one `handle()` method.

```php
ImageManager::usingDriver(Driver::class)   // Intervention Image with GD
    ->decodePath($file->getRealPath())
    ->orient()                              // honour the camera's rotation
    ->scaleDown(800, 800)                   // longest side ≤ 800, never enlarges
    ->encodeUsingFormat(Format::JPEG, quality: 85)
    ->toString();
```

Re-encoding as JPEG also removes embedded metadata (such as GPS location) from the original. The name on disk is a random UUID, never the uploaded filename. See [ADR 0013](../adr/0013-intervention-image-with-gd.md).

## Serving without leaking

A route that answers differently for "exists but forbidden" and "does not exist" tells strangers who is a member. Ours answers **identically** for everything that is not allowed:

```php
if (! $visible) {
    return $this->placeholder();   // same file, same status, same headers
}
```

That covers: unknown id, a non-numeric id, a user without a photo, a missing file, a blocked or deleted person, and a viewer who may not see it. Note the route takes the raw id (`string $user`) instead of letting Laravel bind a `User` model, because model binding would answer an unknown id with a different 404.

Photos are sent with `Cache-Control: private, no-store` so shared caches never keep one.

## The avatar component

`<x-avatar :user="$user" />` decides what to show:

| Person | Shows |
|---|---|
| Has a photo | `<img>` pointing at `/photos/{id}` (the route decides what comes back) |
| No photo | initials on `mist` |
| Blocked or deleted | the placeholder, with `alt="Deleted User"` |

## Testing storage

```php
Storage::fake('local');                     // an empty throwaway disk
Storage::disk('local')->assertExists($path);
$this->get(route('profile-photos.show', $user))->assertOk();
```

`UploadedFile::fake()->image('big.png', 2000, 1000)` makes a real image of that size for upload tests.

## Next

Chapter 13: forms and validation, where the upload begins.
