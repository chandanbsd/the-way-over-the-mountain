# 16. Actions: where the rules live

Pages are for showing things and passing clicks along. **Actions** are for *doing* things. An action is a small class with one public method, `handle()`, that carries out one business operation and checks it is allowed. This is [ADR 0005](../adr/0005-business-rules-in-actions-and-policies.md).

```mermaid
flowchart LR
    PAGE["Livewire page<br/>(a click)"] --> ACT["Action::handle(actor, member)"]
    API["future: JSON API"] --> ACT
    CMD["future: artisan command"] --> ACT
    ACT --> POL["Policy: allowed?"]
    ACT --> DB[("database")]
    ACT --> MAIL["queue an email"]
```

Anything can call an action and get identical behaviour, because the rules are in the action and the policy, not in a page.

## Anatomy: `ApproveMember`

```php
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

1. **It receives who is acting** (`$actor`) explicitly, instead of reaching for the logged-in user. That makes it testable and reusable.
2. **It reloads both people** (`refresh()`). A page may hold an old copy: two organizers can look at the same queue, and the second one clicks after the first has already approved. Reloading means the policy judges the truth, so the second attempt is refused and only **one** email is queued. The same trick stops a just-demoted organizer from acting on stale rights.
3. **It authorizes through the policy** (`Gate::forUser($actor)->authorize(...)`). A "no" throws `AuthorizationException`, which Laravel shows as a 403.
4. **It changes the data inside a database transaction**, so either everything happens or nothing does.
5. **It sends the email after the transaction**, and only queues it. Nothing is mailed if the approval was refused.

`RejectMember` is the same shape. Inside its transaction it also records the permanent ban: `BannedEmail::ban($member->email, 'rejected')`. It sends nothing.

## Transactions

```php
DB::transaction(function () {
    // all of this commits together, or is undone if anything throws
});
```

## Mailables

A **mailable** is a class describing one email:

```php
class MembershipApproved extends Mailable implements ShouldQueue
{
    public function envelope(): Envelope   // subject, from, to ...
    public function content(): Content     // which view, which data
}
```

The body is a Markdown view (`resources/views/mail/membership-approved.blade.php`) using `<x-mail::message>` and `<x-mail::button>`. Laravel turns it into HTML using the theme in `resources/views/vendor/mail/html/themes/default.css`, which we restyled in the design language (paper, ink, one crimson button, square corners). Email clients cannot load our bundled fonts, so Georgia stands in for the reading font.

`Mail::to($member)->queue(...)` puts it on the queue (chapter 14). Tests use `Mail::fake()` and `Mail::assertQueued(...)`.

## The page stays thin

```php
public function approve(int $id, ApproveMember $approveMember): void
{
    $approveMember->handle(Auth::user(), User::findOrFail($id));

    $this->dispatch('toast', message: 'Member approved', tone: 'success');
}
```

Every public method on a Livewire component can be called by anyone who can reach the page, so it re-authorizes through the action. The `/manage/approvals` route is also guarded:

```php
Route::middleware(['auth', 'can:access-manage'])->prefix('manage')->name('manage.')->group(...);
```

`auth` sends guests to log in; `can:access-manage` returns 403 to everyone who is not approved staff, including a plain member, a pending person and an unconfirmed one.

## The approval queue

```php
User::query()->awaitingReview()->oldest()->get();
```

`awaitingReview` is a **query scope** on `User`: pending people with a confirmed email, so an unconfirmed address never reaches an organizer. The Reject button opens a confirmation modal that explains the consequences (a permanent ban, no email) before anything happens.

## Testing actions

The tests call the action directly and prove each rule: approval queues exactly one mail; rejection bans variants of the email and sends nothing; a plain member, a pending person, a blocked organizer and self-approval are refused; an unconfirmed or already-decided person cannot be approved; a stale second approval sends no second email. One end-to-end test rejects someone and then watches the registration page refuse them with the same generic message.

## Roles: `ChangeMemberRole`

```php
DB::transaction(function () use ($actor, $member, $role) {
    $actor->refresh();
    $member->refresh();

    Gate::forUser($actor)->authorize('changeRole', [$member, $role]);

    $member->forceFill(['role' => $role])->save();
});
```

The rules (in `UserPolicy::changeRole`): only an approved admin acts, only on an approved member, never on themselves. Pending, rejected and blocked people cannot be promoted, and organizers cannot change roles at all.

### Why two admins cannot lock everyone out

Imagine admins A and B both open the members page and each demotes the other at the same moment. If each judged by the copy it loaded earlier, both demotions would succeed and nobody would be admin.

```mermaid
sequenceDiagram
    participant A as Admin A
    participant DB as Database
    participant B as Admin B
    A->>DB: BEGIN IMMEDIATE (takes the write lock)
    B->>DB: BEGIN IMMEDIATE (waits)
    A->>DB: reload A and B: both admins, allowed
    A->>DB: B becomes member, COMMIT
    DB-->>B: lock released
    B->>DB: reload B: now a member
    B-->>B: policy says no: AuthorizationException
```

Two things make this safe:

1. **`refresh()` inside the transaction**: the policy judges current data, so B, now a member, is refused.
2. **`'transaction_mode' => 'IMMEDIATE'`** in `config/database.php`: SQLite takes the write lock when the transaction *begins*, so two read-decide-write transactions cannot interleave. (`busy_timeout` makes the second wait up to 5 seconds instead of failing; `journal_mode` WAL lets readers carry on meanwhile.)

Because the actor must be an admin and cannot be the member, the person who demotes an admin is always another admin, so at least one always remains.

The members page (`/manage/members`, `edit-group` gate) lists approved members with a role selector. A select for your own row is disabled for clarity, but the action refuses it regardless.

## Next

The section below on roles continues this chapter; chapter 17 then covers Livewire pages and state.
