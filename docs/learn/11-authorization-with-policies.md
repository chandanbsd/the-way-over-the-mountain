# 11. Authorization with policies

**Authentication** asks "who are you?". **Authorization** asks "may you do this?". Laravel answers the second with **policies** and **gates**. All our membership rules live in them ([ADR 0005](../adr/0005-business-rules-in-actions-and-policies.md)), never in pages or templates.

```mermaid
flowchart LR
    PAGE["Page or action"] -->|"may Ada approve Ben?"| GATE["Gate"] --> POLICY["UserPolicy::approve(Ada, Ben)"] -->|true / false| PAGE
    PAGE -->|false| DENY["403 Forbidden"]
```

## A policy

A policy is a class with one method per question. Each receives the acting person first, then whatever the question is about, and returns `true` or `false`:

```php
public function changeRole(User $actor, User $member, Role $role): bool
{
    return $actor->isAdmin()
        && $actor->isApproved()
        && $member->isApproved()
        && ! $actor->is($member);
}
```

Laravel finds `App\Policies\UserPolicy` for the `User` model automatically.

## Asking

```php
Gate::allows('approve', $member);        // for the logged-in person
$user->can('approve', $member);          // for a specific person
Gate::authorize('approve', $member);     // throws AuthorizationException → 403
@can('viewAny', App\Models\User::class)  {{-- in Blade --}}
```

`Gate::authorize` is what our action classes call (chapter 16): if the answer is no, an `AuthorizationException` is thrown and Laravel turns it into a 403 page.

## Our rules

| Ability | Allowed when |
|---|---|
| `viewAny` | the viewer is an approved member (the member list) |
| `approve` / `reject` | the actor is approved staff, the member is `pending` with a confirmed email, and the actor is not that member |
| `changeRole` | the actor is an approved admin, the member is approved, and it is not the actor |
| `viewPhoto` | see below |
| `updateProfile` | the person is editing themself, while pending or approved |

### Photos

```mermaid
flowchart TD
    A["viewPhoto(viewer, owner)"] --> B{"viewer is the owner?"}
    B -- yes --> YES1[allowed]
    B -- no --> C{"owner blocked or deleted?"}
    C -- yes --> NO1[denied]
    C -- no --> D{"owner is approved admin or organizer?"}
    D -- yes --> YES2[allowed]
    D -- no --> E{"viewer is an approved member?"}
    E -- yes --> YES3[allowed]
    E -- no --> NO2[denied]
```

The viewer can be a **guest** (`?User`, no one logged in). A policy method is only called for guests when its first parameter is nullable, which is why `viewPhoto` alone is declared `?User $viewer`. The others deny guests automatically.

## Gates for whole areas

Some questions are not about a particular person, so they are plain **gates**, defined in `AppServiceProvider::boot()`:

```php
Gate::define('access-manage', fn (User $user) => $user->isStaff() && $user->isApproved());
Gate::define('edit-group', fn (User $user) => $user->isAdmin() && $user->isApproved());
```

Routes use them as middleware: `->middleware('can:access-manage')`. A guest or a plain member requesting `/manage/approvals` then gets 403.

## Why "approved" appears everywhere

A person can hold the role of organizer yet be pending or blocked. Rights come from role **and** status together, so every policy checks both.

## Testing policies

The most valuable tests in the project. Pest **datasets** run one test over many people:

```php
it('guards the manage area for approved staff only', function (string $kind, bool $allowed) {
    expect(Gate::forUser(person($kind))->allows('access-manage'))->toBe($allowed);
})->with([
    ['stranger', false], ['member', false], ['pending', false], ['organizer', true], ['admin', true],
]);
```

`Gate::forUser($user)` asks on behalf of someone else, and `null` stands for a guest. Each row is a sentence of the permission table in [`architecture.md`](../architecture.md).

## Next

Chapter 12: storing and serving files.
