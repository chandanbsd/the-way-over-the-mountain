# Update your profile
covers: editing a user's own name, age, and profile photo with safe photo replacement

This chapter traces profile editing across `Pages\Account`, `ProfileForm`, `UpdateProfile`, `StoreProfilePhoto`, and `UserPolicy::updateProfile` (see [Components](../architecture/README.md#components) and [Failure model](../architecture/README.md#failure-model)).

## The flow

```mermaid
flowchart LR
    Route["GET /account (auth)"] --> Mount["Pages\\Account::mount"]
    Mount -->|"Gate::authorize('updateProfile')"| Prefill["ProfileForm::setUser"]
    Prefill --> Submit["wire:submit='save'"]
    Submit --> Validate["ProfileForm::validate (photo nullable)"]
    Validate --> Action["UpdateProfile::handle"]
    Action --> Policy["Gate::forUser($actor)->authorize('updateProfile', $target)"]
    Policy --> StoreNew{"New photo?"}
    StoreNew -->|yes| Photo["StoreProfilePhoto::handle -> write new JPEG"]
    Photo --> SaveDB["$target->forceFill(...)->save()"]
    SaveDB --> DeleteOld["Delete old photo from local disk"]
    StoreNew -->|no| SaveDBOnly["$target->forceFill(...)->save()"]
```

Notice the ordering in `UpdateProfile`: the new photo is decoded, resized, and saved to disk *before* updating SQLite, and the previous photo file is deleted *after* the database row is saved.

## Walkthrough

### 1. Authorizing on mount and delegating on save

`routes/web.php` places `/account` inside the `auth` middleware group:

```php
// routes/web.php
Route::middleware('auth')->group(function () {
    Route::livewire('/account', Account::class)->name('account');
    Route::livewire('/account/password', ChangePassword::class)->name('account.password');
});
```

`app/Livewire/Pages/Account.php` checks `UserPolicy::updateProfile` in `mount()` and delegates saving to `UpdateProfile`:

```php
// app/Livewire/Pages/Account.php
public function mount(): void
{
    $user = Auth::user();

    Gate::authorize('updateProfile', $user);

    $this->form->setUser($user);
}

public function save(UpdateProfile $updateProfile): void
{
    $user = Auth::user();
    $data = $this->form->validate();

    try {
        $updateProfile->handle($user, $user, Arr::only($data, ['first_name', 'last_name', 'age']), $this->form->photo);
    } catch (ValidationException $exception) {
        $this->rethrowForForm($exception);
    }

    $this->form->photo = null;
    $this->dispatch('toast', message: 'Profile saved', tone: 'success');
}
```

Clearing `$this->form->photo = null` removes the temporary Livewire upload state after save, while `render()` calls `Auth::user()->refresh()` so the header/card preview displays the new photo URL immediately.

### 2. Reusing validation rules with an optional photo

`app/Livewire/Forms/ProfileForm.php` mirrors `RegisterForm` for `first_name`, `last_name`, and `age` (`min: config('hiking.minimum_age')`, `max: 120`), except `photo` is `'nullable'`:

```php
// app/Livewire/Forms/ProfileForm.php
protected function rules(): array
{
    return [
        'first_name' => ['required', 'string', 'max:60'],
        'last_name' => ['required', 'string', 'max:60'],
        'age' => ['required', 'integer', 'min:'.config('hiking.minimum_age'), 'max:120'],
        'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
    ];
}
```

### 3. Status rules in `UserPolicy::updateProfile`

In `app/Policies/UserPolicy.php`, only the account owner (`$actor->is($target)`) with status `Pending` or `Approved` can edit profile fields:

```php
// app/Policies/UserPolicy.php
public function updateProfile(User $actor, User $target): bool
{
    return $actor->is($target)
        && in_array($actor->status, [MemberStatus::Pending, MemberStatus::Approved], true);
}
```

`resources/views/components/site-header.blade.php` wraps the `"Your profile"` dropdown link in `@can('updateProfile', $user)`, hiding it from `Rejected`, `Blocked`, and `Deleted` users while keeping `"Change password"` available.

### 4. Ordering photo replacement safely in `UpdateProfile`

`app/Actions/UpdateProfile.php` injects `StoreProfilePhoto` and performs storage writes around the database save:

```php
// app/Actions/UpdateProfile.php
public function handle(User $actor, User $target, array $data, ?UploadedFile $photo = null): void
{
    Gate::forUser($actor)->authorize('updateProfile', $target);

    // Store the new photo first: if it cannot be read nothing has changed yet.
    $newPath = $photo ? $this->storePhoto->handle($photo) : null;
    $oldPath = $target->photo_path;

    $target->forceFill([
        'first_name' => $data['first_name'],
        'last_name' => $data['last_name'],
        'age' => $data['age'],
        ...($newPath ? ['photo_path' => $newPath] : []),
    ])->save();

    if ($newPath && $oldPath) {
        Storage::disk('local')->delete($oldPath);
    }
}
```

Notice the PHP array spread (`...($newPath ? ['photo_path' => $newPath] : [])`): when `$photo` is `null`, `photo_path` is omitted from `forceFill()` so the existing path stays untouched.

## Alternatives and why this one

- **Saving the new photo before updating the DB and deleting the old photo afterward:** Chosen so an unreadable or oversized image fails inside `StoreProfilePhoto` without losing the user's previous photo or pointing `photo_path` to a missing file (comment in `app/Actions/UpdateProfile.php`).
- **Allowing `Pending` and `Approved` users to edit profiles while blocking `Rejected` and `Blocked` users:** Implemented in `UserPolicy::updateProfile()` (`inferred`: allows pending applicants to correct a typo or photo while under review, while preventing rejected or hidden accounts from altering profile records).
- **Separate `ProfileForm` class instead of sharing `RegisterForm`:** Kept separate in `app/Livewire/Forms/` (`inferred`: avoids conditional validation around `email`, `password`, and required vs. nullable `photo`).

## Pitfalls and failure modes

- **Visiting `/account` while `Rejected` or `Blocked`:** `Account::mount()` calls `Gate::authorize('updateProfile', $user)` and returns HTTP 403 even though `/account` only has `auth` middleware.
- **Invalid image failing inside `StoreProfilePhoto`:** A corrupt image throws `ValidationException` on `'photo'`, caught by `Account::save()` and re-keyed via `MapsActionErrors` to `'form.photo'`, leaving the old photo intact.
- **Orphaned new photo on DB write failure:** If `StoreProfilePhoto` succeeds and `$target->save()` throws an unexpected SQLite error, the old file remains safe and referenced, while the newly written UUID JPEG becomes an unreferenced file on `local` disk.

## Practice

1. Trace what happens if an approved user edits only their `first_name` and leaves the `photo` file input empty.
   Expected answer: `$this->form->photo` is `null`, `$newPath` is `null`, the spread omits `'photo_path'`, `$target->photo_path` stays unchanged, and no file is deleted from `local` disk.
2. Explain why `Account::render()` calls `Auth::user()->refresh()`.
   Expected answer: It reloads `photo_path` and updated attributes from SQLite after `UpdateProfile` saves so the displayed `<x-avatar>` and summary reflect the persisted values.
3. Find what HTTP status a `Rejected` user gets if they browse directly to `/account`.
   Expected answer: HTTP 403 Forbidden from `Gate::authorize('updateProfile', $user)` in `Account::mount()`.
