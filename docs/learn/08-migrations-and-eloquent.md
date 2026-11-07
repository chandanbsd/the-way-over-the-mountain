# 08. Migrations and Eloquent

## The database

We use **SQLite**: the whole database is one file, `database/database.sqlite`. Data lives in **tables** (like spreadsheets): each **row** is one record, each **column** one field.

```mermaid
erDiagram
    users {
        int id PK
        string first_name
        string last_name
        int age
        string email UK
        string role
        string status
    }
    group_settings {
        int id PK
        string name
        string default_timezone
    }
    banned_emails {
        int id PK
        string email_hash UK
    }
```

## Migrations: version control for the database shape

A **migration** is a PHP file describing a change to the schema. They run in filename order, and Laravel remembers which have run.

```php
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('My Hiking Group');
            $table->text('description')->nullable();
            $table->string('default_timezone')->default('UTC');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_settings');
    }
};
```

| Piece | Means |
|---|---|
| `$table->id()` | auto-numbered primary key |
| `->string('name')` | short text (`text` for long) |
| `->unsignedTinyInteger('age')` | small whole number, never negative |
| `->nullable()` | the column may be empty (`NULL`) |
| `->default(...)` | value used when none is given |
| `->unique()` | no two rows may share this value |
| `->timestamps()` | `created_at` and `updated_at`, kept up to date for you |

```bash
php artisan migrate          # run new migrations
php artisan migrate:fresh    # drop everything and start again (development only!)
php artisan make:migration create_banned_emails_table
```

**A migration that has been shared is never edited.** Add a new migration to change things. (While this project had no installs, `users` was edited in place for a cleaner history.)

## Eloquent models

A **model** is a PHP class standing for one table. `App\Models\User` ↔ `users`; Laravel guesses the table name from the class name.

```php
$user = User::find(1);                            // by id
$admins = User::where('role', 'admin')->get();    // many
$user = User::create(['first_name' => 'Maya', ...]);
$user->age = 31;
$user->save();
```

```mermaid
flowchart LR
    CODE["User::where('status', 'pending')->get()"] --> ELO[Eloquent] --> SQL["SELECT * FROM users WHERE status = 'pending'"] --> DB[(SQLite)]
    DB --> ROWS --> MODELS["User objects"]
```

### Mass assignment

`User::create([...])` would let a request set *any* column, including `role`. So each model lists what is allowed with the `#[Fillable([...])]` attribute. `role` and `status` are **not** fillable on `User`: only our action classes set them, deliberately, one property at a time.

### Our models

| Model | Table | What it does |
|---|---|---|
| `User` | `users` | people; helpers `isAdmin()`, `isOrganizer()`, `isStaff()`, `isApproved()`, `displayName()` |
| `GroupSetting` | `group_settings` | one row: group name, description, default timezone. `GroupSetting::current()` returns it, creating it on first use |
| `BannedEmail` | `banned_emails` | permanently refused emails, stored as a keyed hash |

### `firstOrCreate`

`BannedEmail::ban()` uses `firstOrCreate($lookup, $extra)`: find a row matching `$lookup`, otherwise create it with both arrays. Calling it twice therefore keeps one row.

## Hashing the banned emails

We never store the address, only `hash_hmac('sha256', strtolower(trim($email)), config('app.key'))`. Lowercasing and trimming make `Foo@Example.com ` and `foo@example.com` the same ban. The key makes the hashes useless to anyone with only a copy of the database. See [ADR 0012](../adr/0012-banned-email-hash-is-keyed-with-app-key.md): **back up `APP_KEY` and never change it.**

## Next

[09. Enums, casts and factories](09-enums-casts-and-factories.md)
