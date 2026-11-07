# 09. Enums, casts and factories

## Enums for roles and statuses

A database column holds plain text, but code should not pass loose strings around where a typo (`'aproved'`) would hide. An **enum** lists the legal values:

```php
enum MemberStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Blocked = 'blocked';
    case Deleted = 'deleted';
}
```

```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Approved
    Pending --> Rejected
    Approved --> Blocked
    Approved --> Deleted
```

`MemberStatus::Approved->value` is `'approved'`; `MemberStatus::from('approved')` goes back. `Role` works the same with `Member`, `Organizer`, `Admin`.

## Casts: turning columns into useful values

A model's `casts()` method tells Eloquent how to convert a column when reading and writing:

```php
protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',   // string ⇄ Carbon date object
        'password' => 'hashed',              // hashed automatically when assigned
        'role' => Role::class,               // 'admin' ⇄ Role::Admin
        'status' => MemberStatus::class,
        'must_change_password' => 'boolean',
    ];
}
```

So `$user->status === MemberStatus::Approved` just works, and you can never accidentally store a plain-text password.

`match` picks a result by value:

```php
public function displayName(): string
{
    return match ($this->status) {
        MemberStatus::Blocked, MemberStatus::Deleted => 'Deleted User',
        default => "{$this->first_name} {$this->last_name}",
    };
}
```

## Factories: fake data for tests

A **factory** builds model instances with believable random data:

```php
User::factory()->create();               // saved to the database
User::factory()->make();                 // built in memory only
User::factory()->count(3)->create();
User::factory()->admin()->approved()->create(['first_name' => 'Ada']);
```

States are named tweaks. Ours: `admin()`, `organizer()`, `approved()`, `pending()`, `rejected()`, `blocked()`, `unverified()`. The default is a **verified, pending member**.

```php
public function approved(): static
{
    return $this->state(['status' => MemberStatus::Approved]);
}
```

Because states chain, tests read like the situation they describe: `User::factory()->organizer()->approved()->create()`.

## Tests in `tests/Unit` that use the database

`tests/Pest.php` gives every test the Laravel app and `RefreshDatabase`, which wraps each test so it starts with an empty in-memory database. Nothing leaks between tests.

## Next

Chapter 10 seeds the first admin.
