# 01. PHP essentials

Just enough PHP to read every file in this project. Every example runs: save it as `try.php` and run `php try.php`.

## A file

```php
<?php

declare(strict_types=1);

echo "Hello, mountain\n";
```

- Files start with `<?php`.
- `declare(strict_types=1);` makes PHP refuse to quietly convert types (passing `"5"` where a number is required is an error). Our code uses it so mistakes show up early.
- Statements end with `;`.

## Variables and types

Variables start with `$`.

```php
$name = 'Maya';       // string
$age = 31;            // int
$distance = 12.5;     // float
$isMember = true;     // bool
$nothing = null;      // null: "no value"
```

Join strings with `.` or put variables inside double quotes:

```php
echo 'Hi ' . $name;
echo "Hi {$name}, you are {$age}";
```

## Arrays

One structure serves as both a list and a dictionary.

```php
$trails = ['Ridge', 'Falls', 'Cairn'];       // list
echo $trails[0];                              // Ridge

$member = ['first_name' => 'Maya', 'age' => 31];   // key => value
echo $member['first_name'];

foreach ($trails as $trail) {
    echo $trail;
}
```

## Functions

Say what goes in and what comes out.

```php
function greet(string $name, int $age = 22): string
{
    return "{$name} is {$age}";
}

echo greet('Maya');
```

`: string` after the parentheses is the **return type**. `?string` means "a string or null". `void` means "returns nothing".

## Classes and objects

A class bundles data with the functions that work on it.

```php
class Hike
{
    public function __construct(
        public string $title,
        private int $spots,
    ) {}

    public function hasSpace(): bool
    {
        return $this->spots > 0;
    }
}

$hike = new Hike('Falls loop', 8);
echo $hike->title;
var_dump($hike->hasSpace());
```

```mermaid
classDiagram
    class Hike {
        +string title
        -int spots
        +hasSpace() bool
    }
```

- `public` can be used from anywhere, `private` only inside the class.
- `$this` is "the object I am".
- `->` reaches into an object. `::` reaches a `static` member of a class (`GroupSetting::current()`).

## Namespaces and `use`

Namespaces are folders for class names, so two classes can share a name.

```php
<?php

namespace App\Models;

use App\Enums\Role;

class User { /* ... */ }
```

`App\Models\User` lives in `app/Models/User.php`. Laravel finds classes from their namespace.

## Enums

A fixed list of allowed values. We use them for roles and statuses so a typo cannot slip in.

```php
enum Role: string
{
    case Member = 'member';
    case Organizer = 'organizer';
    case Admin = 'admin';
}

$role = Role::from('admin');     // Role::Admin
echo $role->value;               // admin
```

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> approved
    pending --> rejected
```

## Closures

A function with no name that you can hand around:

```php
$double = fn (int $n): int => $n * 2;
echo $double(4);
```

Laravel uses closures everywhere, for example `Route::get('/', fn () => view('home'));`.

## Exceptions

When something is wrong, code `throw`s. Callers can `catch`.

```php
try {
    throw new InvalidArgumentException('Too young');
} catch (InvalidArgumentException $e) {
    echo $e->getMessage();
}
```

Laravel turns an uncaught `AuthorizationException` into a 403 page. Our rules lean on that.

## Next

[02. The request cycle](02-the-request-cycle.md)
