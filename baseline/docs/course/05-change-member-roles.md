# Change member roles
covers: promoting or demoting approved members safely under concurrent SQLite writes

This chapter traces [the role change flow](../architecture/README.md#role-change) across `Manage\Members`, `ChangeMemberRole`, `UserPolicy::changeRole`, and SQLite's transaction configuration.

## The flow

```mermaid
flowchart LR
    Route["GET /manage/members (auth + can:edit-group)"] --> Page["Manage\\Members"]
    Page -->|"wire:change='changeRole(id, value)'"| ValidateEnum["Role::tryFrom(role) or abort 422"]
    ValidateEnum --> Action["ChangeMemberRole::handle"]
    Action -->|"DB::transaction (IMMEDIATE)"| Refresh["$actor->refresh() + $member->refresh()"]
    Refresh --> Policy["Gate::authorize('changeRole', [member, newRole])"]
    Policy -->|"actor is approved admin & target approved & not self"| Save["$member->forceFill(['role' => $role])->save()"]
    Save --> Toast["Toast: Role updated"]
```

Notice the two-admin concurrency hazard: if two admins load `/manage/members` and demote each other at the same moment, SQLite `IMMEDIATE` transactions and `$actor->refresh()` ensure the second request sees its own demotion and fails authorization instead of leaving zero admins.

## Walkthrough

### 1. Restricting the screen to approved admins

`app/Providers/AppServiceProvider.php` defines the `edit-group` gate, and `routes/web.php` applies it to `/manage/members`:

```php
// app/Providers/AppServiceProvider.php
Gate::define('edit-group', fn (User $user) => $user->isAdmin() && $user->isApproved());
```

`resources/views/components/layouts/manage.blade.php` also hides the `Members` and `Group` tabs behind `@can('edit-group')`, while keeping `Approvals` visible to organizers and admins under `can:access-manage`.

### 2. Rendering the member list and handling `wire:change`

`app/Livewire/Manage/Members.php` loads all approved users alphabetically and passes `Role::cases()` to `resources/views/livewire/manage/members.blade.php`:

```blade
{{-- resources/views/livewire/manage/members.blade.php --}}
<select
    id="role-{{ $member->id }}"
    wire:change="changeRole({{ $member->id }}, $event.target.value)"
    @disabled($member->is(auth()->user()))
    class="border-[1.5px] border-ink bg-vellum px-3 py-2 font-data text-[15px] font-semibold uppercase tracking-[0.12em] disabled:opacity-60"
>
    @foreach ($roles as $role)
        <option value="{{ $role->value }}" @selected($member->role === $role)>{{ $role->value }}</option>
    @endforeach
</select>
```

`@disabled($member->is(auth()->user()))` disables the admin's own dropdown in HTML as a UI affordance, while `UserPolicy::changeRole()` enforces the rule on the server. When a dropdown changes, Livewire calls `Members::changeRole()`:

```php
// app/Livewire/Manage/Members.php
public function changeRole(int $id, string $role, ChangeMemberRole $changeMemberRole): void
{
    $newRole = Role::tryFrom($role);

    abort_if($newRole === null, 422);

    $changeMemberRole->handle(Auth::user(), User::findOrFail($id), $newRole);

    $this->dispatch('toast', message: 'Role updated', tone: 'success');
}
```

PHP 8.1 backed enums provide `Role::tryFrom($string)`, returning `null` instead of throwing a `ValueError` if an untrusted client submits an unknown role string; `abort_if($newRole === null, 422)` rejects malformed input before touching the action.

### 3. Serializing read-decide-write inside SQLite

`config/database.php` configures the `sqlite` connection with four concurrency settings:

```php
// config/database.php
'sqlite' => [
    'driver' => 'sqlite',
    'url' => env('DB_URL'),
    'database' => env('DB_DATABASE', database_path('database.sqlite')),
    'prefix' => '',
    'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
    'busy_timeout' => 5000,
    'journal_mode' => 'WAL',
    'synchronous' => 'NORMAL',
    'transaction_mode' => 'IMMEDIATE',
],
```

`WAL` (Write-Ahead Logging) allows concurrent readers alongside one writer, `busy_timeout = 5000` makes a second writer wait up to 5 seconds instead of failing immediately with `database is locked`, and `transaction_mode = 'IMMEDIATE'` acquires SQLite's write lock when `DB::transaction()` starts rather than upgrading later at `UPDATE`.

Inside `app/Actions/ChangeMemberRole.php`, reloading `$actor` and `$member` *after* acquiring the `IMMEDIATE` lock guarantees the policy evaluates committed state:

```php
// app/Actions/ChangeMemberRole.php
DB::transaction(function () use ($actor, $member, $role) {
    $actor->refresh();
    $member->refresh();

    Gate::forUser($actor)->authorize('changeRole', [$member, $role]);

    $member->forceFill(['role' => $role])->save();
});
```

And `app/Policies/UserPolicy.php` defines the four conditions in `changeRole()`:

```php
// app/Policies/UserPolicy.php
public function changeRole(User $actor, User $member, Role $role): bool
{
    return $actor->isAdmin()
        && $actor->isApproved()
        && $member->isApproved()
        && ! $actor->is($member);
}
```

Notice the array argument syntax `Gate::forUser($actor)->authorize('changeRole', [$member, $role])`: Laravel treats the first element as the policy target (`$member`) and unpacks remaining items as extra arguments (`$role`).

## Alternatives and why this one

- **SQLite `IMMEDIATE` transactions plus `refresh()` instead of optimistic version columns or external locks:** Chosen so read-decide-write actions serialize cleanly within one SQLite file ([ADR 0003](../../adr/0003-sqlite-as-the-database.md), comments in `config/database.php` and `app/Actions/ChangeMemberRole.php`).
- **Excluding `role` from `User` `#[Fillable]` and setting it only via `forceFill()`:** Chosen so no form or future endpoint can mass-assign privileges ([actions-and-policies standard](../../standards/actions-and-policies.md), comment in `database/seeders/AdminSeeder.php`).
- **Auto-saving via `wire:change` rather than a separate Save button per row:** Chosen in `resources/views/livewire/manage/members.blade.php` (`inferred`: keeps single-field role promotion immediate for small groups).

## Pitfalls and failure modes

- **Two admins demoting each other concurrently:** Without `IMMEDIATE` transactions and `$actor->refresh()`, both reads would see `Role::Admin` and both commits could leave the site with zero admins. With `IMMEDIATE`, the second writer blocks until the first commits, then `$actor->refresh()` loads `Role::Member` and `Gate::authorize` throws `AuthorizationException`.
- **Demoting a non-approved user:** If someone manually passes the ID of a `Pending` or `Rejected` user to `changeRole()`, `UserPolicy::changeRole()` rejects it via `$member->isApproved()`.
- **Passing an invalid role string:** A tampered Livewire request sending `'superadmin'` fails `Role::tryFrom()` and returns HTTP 422 before calling `ChangeMemberRole`.

## Practice

1. Trace what happens if Admin A and Admin B click each other's dropdowns to set `member` at the exact same instant.
   Expected answer: The first `DB::transaction` acquires SQLite's `IMMEDIATE` write lock and demotes Admin B; when the second transaction begins, `$actor->refresh()` loads `Role::Member` for Admin B and `UserPolicy::changeRole()` rejects the demotion of Admin A.
2. Check which gate protects `/manage/members` vs `/manage/approvals`.
   Expected answer: `/manage/members` requires `can:edit-group` (approved admins only), whereas `/manage/approvals` requires `can:access-manage` (approved organizers and admins).
3. Trace what happens if `Members::changeRole()` is invoked for `$id = auth()->id()`.
   Expected answer: Even if HTML `disabled` is removed, `UserPolicy::changeRole()` returns `false` on `! $actor->is($member)` and throws `AuthorizationException`.
