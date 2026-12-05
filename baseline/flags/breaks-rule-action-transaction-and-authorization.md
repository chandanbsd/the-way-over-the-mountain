# Some action classes omit DB::transaction, refresh(), or Gate::forUser
kind: breaks-rule
about: baseline/standards/actions-and-policies.md

`baseline/standards/actions-and-policies.md` states that each action reloads mutable models inside `DB::transaction` and authorizes its actor via `Gate::forUser($actor)->authorize(...)`, whereas `app/Actions/UpdateProfile.php` authorizes without `DB::transaction` or `refresh()`, `app/Actions/UpdateGroupSettings.php` calls `refresh()` and `Gate::forUser` without `DB::transaction`, and `app/Actions/ChangePassword.php` does not call `Gate::forUser` or `DB::transaction`.
Wrap `UpdateProfile` and `UpdateGroupSettings` in `DB::transaction` with `refresh()`, or document explicit exceptions in `baseline/standards/actions-and-policies.md`.
