# Write explicit PHP types, braces, constructor promotion, and TitleCase enums

## End result
All PHP methods declare explicit parameter types and return types, control structures always use curly braces even for single-line bodies, dependencies are injected via PHP 8 constructor property promotion (with no empty zero-parameter `__construct()` unless private), backed enums use TitleCase case names (`Role::Member`, `MemberStatus::Approved`), and PHPDoc blocks are preferred over inline comments (using inline comments only for non-obvious invariants). Code passes `vendor/bin/pint --test`.

## Snippets
```php
// app/Enums/Role.php
enum Role: string
{
    case Member = 'member';
    case Organizer = 'organizer';
    case Admin = 'admin';
}
```

## Exceptions
None.
