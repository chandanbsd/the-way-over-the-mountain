# Business rules live only in actions and policies

## End result
All domain rules live in single-purpose action classes under `app/Actions/` and authorization policies under `app/Policies/`. Livewire components, form objects, routes, controllers, and Blade views delegate to actions and contain no authorization or state-transition logic of their own; each action reloads mutable models inside `DB::transaction` and authorizes its actor via `Gate::forUser($actor)->authorize(...)`.

## Snippets
```php
// app/Actions/ApproveMember.php
public function handle(User $actor, User $member): void
{
    DB::transaction(function () use ($actor, $member) {
        $actor->refresh();
        $member->refresh();

        Gate::forUser($actor)->authorize('approve', $member);

        $member->forceFill(['status' => MemberStatus::Approved])->save();
    });

    Mail::to($member)->queue(new MembershipApproved($member));
}
```

## Exceptions
- Route-level gates (`can:access-manage`, `can:edit-group`) and controller authorization calls (`ProfilePhotoController` calling `Gate::allows('viewPhoto', ...)`) enforce view/entry access without duplicating domain mutations.
