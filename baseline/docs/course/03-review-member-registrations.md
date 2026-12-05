# Review member registrations
covers: approving verified pending applicants with welcome mail or rejecting them with a permanent keyed email ban

This chapter traces [the approval and rejection flow](../architecture/README.md#approval-and-rejection) across `Manage\Approvals`, `ApproveMember`, `RejectMember`, `UserPolicy`, `BannedEmail`, and `MembershipApproved`.

## The flow

```mermaid
flowchart LR
    Route["GET /manage/approvals (auth + can:access-manage)"] --> Page["Manage\\Approvals"]
    Page -->|"User::awaitingReview()"| List["Verified pending applicants"]
    List -->|Approve| Approve["ApproveMember::handle"]
    Approve -->|"DB::transaction + refresh + UserPolicy::approve"| Approved["status = approved"]
    Approved --> Mail["MembershipApproved -> jobs table"]
    List -->|"Open <x-modal> -> Reject"| Reject["RejectMember::handle"]
    Reject -->|"DB::transaction + refresh + UserPolicy::reject"| Rejected["status = rejected + BannedEmail::ban"]
```

Notice that unverified applicants (`email_verified_at === null`) never appear in `awaitingReview()`, and both actions re-check authorization on freshly reloaded models inside an `IMMEDIATE` SQLite transaction.

## Walkthrough

### 1. Guarding the Manage area with Gates

`app/Providers/AppServiceProvider.php` defines a route-level gate for staff:

```php
// app/Providers/AppServiceProvider.php
Gate::define('access-manage', fn (User $user) => $user->isStaff() && $user->isApproved());
```

`routes/web.php` attaches `'can:access-manage'` to the `manage` route group. Only approved organizers and approved admins can open `/manage/approvals`. In `resources/views/components/layouts/manage.blade.php`, if `config('mail.default')` is `'log'` or `'array'`, a warning banner alerts staff that confirmation and approval emails are not being delivered.

### 2. Querying the queue with an Eloquent scope

`app/Models/User.php` defines the `awaitingReview` query scope with Laravel's `#[Scope]` attribute:

```php
// app/Models/User.php
#[Scope]
protected function awaitingReview(Builder $query): void
{
    $query->where('status', MemberStatus::Pending)->whereNotNull('email_verified_at');
}
```

`app/Livewire/Manage/Approvals.php` queries `User::query()->awaitingReview()->oldest()->get()` in `render()` so each Livewire action re-renders the remaining queue automatically.

### 3. Modal confirmation with Alpine.js and Livewire events

`resources/views/livewire/manage/approvals.blade.php` renders each applicant inside `<x-card wire:key="applicant-{{ $applicant->id }}">`. `wire:key` tells Livewire how to track list items as rows leave the queue.

Approve calls `wire:click="approve({{ $applicant->id }})"`, while Reject opens an `<x-modal>` via an Alpine browser event:

```blade
{{-- resources/views/livewire/manage/approvals.blade.php --}}
<x-button wire:click="approve({{ $applicant->id }})">Approve</x-button>
<x-button variant="destructive" x-data x-on:click="$dispatch('open-modal', 'reject-{{ $applicant->id }}')">Reject</x-button>
```

Inside `resources/views/components/modal.blade.php`, Alpine listens globally with `x-on:open-modal.window`, traps keyboard focus with `x-trap.noscroll="open"`, and closes on `Escape` or backdrop click. Confirming inside the modal fires `wire:click="reject({{ $applicant->id }})"`. Afterward, `Approvals` emits `$this->dispatch('toast', message: ..., tone: ...)`, which `resources/views/components/toast.blade.php` displays for 4 seconds.

### 4. Transactional authorization and approval mail

Both `ApproveMember` and `RejectMember` wrap model refresh, policy authorization, and persistence inside `DB::transaction(...)`:

```php
// app/Actions/ApproveMember.php
DB::transaction(function () use ($actor, $member) {
    $actor->refresh();
    $member->refresh();

    Gate::forUser($actor)->authorize('approve', $member);

    $member->forceFill(['status' => MemberStatus::Approved])->save();
});

Mail::to($member)->queue(new MembershipApproved($member));
```

In `app/Policies/UserPolicy.php`, `canReviewRegistration()` requires all five conditions:
1. `$actor->isStaff()` (admin or organizer)
2. `$actor->isApproved()`
3. `! $actor->is($member)` (cannot review oneself)
4. `$member->status === MemberStatus::Pending`
5. `$member->hasVerifiedEmail()`

Because `Mail::to($member)->queue(...)` runs *after* `DB::transaction(...)` commits, a failed authorization or rolled-back transaction never sends an approval email, and a second concurrent organizer's `refresh()` sees `status === Approved`, causing `UserPolicy::approve` to throw `AuthorizationException`.

`app/Mail/MembershipApproved.php` implements `ShouldQueue`, reads `GroupSetting::current()->name` for the subject and template (`resources/views/mail/membership-approved.blade.php`), and styles the email using `resources/views/vendor/mail/html/themes/default.css` (Field Survey palette, square corners, crimson button, Georgia serif fallback).

### 5. Rejecting and writing the keyed email ban

`app/Actions/RejectMember.php` updates `status` to `MemberStatus::Rejected` and calls `BannedEmail::ban($member->email, 'rejected')` inside the same transaction:

```php
// app/Models/BannedEmail.php
public static function hash(string $email): string
{
    return hash_hmac('sha256', strtolower(trim($email)), config('app.key'));
}

public static function ban(string $email, string $reason): self
{
    return static::query()->firstOrCreate(
        ['email_hash' => static::hash($email)],
        ['reason' => $reason, 'banned_at' => now()],
    );
}
```

No rejection email is sent; when the rejected user next logs in, `User::bannerTone()` returns `'rejected'` and `site-header.blade.php` displays `"Your registration wasn't accepted"`.

## Alternatives and why this one

- **Reloading models inside `DB::transaction` instead of trusting component state:** Chosen so concurrent organizers cannot approve the same applicant twice (sending two welcome emails) and a newly demoted staff member cannot still act ([ADR 0005](../../adr/0005-business-rules-in-actions-and-policies.md), docblock in `app/Actions/ApproveMember.php`, [actions-and-policies standard](../../standards/actions-and-policies.md)).
- **Keyed HMAC-SHA256 in `banned_emails` instead of storing rejected emails only on `users`:** Chosen so bans persist even if account data is deleted while blocking offline guessing from a leaked SQLite file ([ADR 0008](../../adr/0008-banned-emails-stored-hashed.md), [ADR 0012](../../adr/0012-banned-email-hash-is-keyed-with-app-key.md)).
- **No email sent on rejection (`RejectMember`):** Chosen deliberately so rejection is surfaced only inside the app banner on login (docblock in `app/Actions/RejectMember.php`; rationale beyond that behavior is `inferred` as avoiding hostile outbound notifications).

## Pitfalls and failure modes

- **Concurrent review race:** Without `IMMEDIATE` transactions and `$member->refresh()`, two organizers clicking Approve simultaneously would both read `Pending` and queue two `MembershipApproved` emails.
- **Demoted staff acting from a stale tab:** Refreshing `$actor` inside `DB::transaction` catches an organizer who was demoted to `Member` after loading `/manage/approvals`.
- **Forgot `wire:key` in a Livewire loop:** Removing `wire:key="applicant-{{ $applicant->id }}"` can cause Livewire DOM diffing to mismatch Alpine modal state (`reject-{id}`) after an earlier applicant is removed.
- **Unconfigured SMTP in `Manage`:** When `MAIL_MAILER` remains `log`, `MembershipApproved` writes rendered email content to the log rather than delivering to the member's inbox.

## Practice

1. Trace what happens if a pending user registers without clicking their email verification link and an organizer opens `/manage/approvals`.
   Expected answer: `User::awaitingReview()` filters out `whereNull('email_verified_at')`, so the applicant does not appear; even a direct action call would fail `UserPolicy::approve` on `$member->hasVerifiedEmail()`.
2. Check which component renders the mail warning banner on `/manage/approvals` and under what `MAIL_MAILER` values.
   Expected answer: `resources/views/components/layouts/manage.blade.php` renders `<x-banner tone="pending">` when `config('mail.default')` is `'log'` or `'array'`.
3. Trace what `Approvals::approve()` does if another organizer rejected that applicant one second earlier.
   Expected answer: `$member->refresh()` loads `MemberStatus::Rejected`, `UserPolicy::approve()` returns `false`, `Gate::authorize()` throws `AuthorizationException`, and no `MembershipApproved` mail is queued.
