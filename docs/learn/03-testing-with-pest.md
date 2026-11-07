# 03. Testing with Pest

A test is a small program that checks another program does what you said it would. This project writes the test **first**.

## The cycle (TDD)

```mermaid
flowchart LR
    R["RED<br/>write a test that fails"] --> G["GREEN<br/>write the least code that passes"] --> F["REFACTOR<br/>tidy, tests stay green"] --> R
```

Why first? A test you never saw fail might not be testing anything. Watching it fail for the right reason proves it can catch the bug.

## Pest syntax

Tests live in `tests/`. A feature test describes behaviour in plain words:

```php
<?php

it('serves the home page', function () {
    $this->get('/')->assertOk();
});
```

- `it('...')` names the behaviour; read it as "it serves the home page".
- `$this->get('/')` pretends to be a browser visiting `/`. No real server is needed.
- `->assertOk()` checks the response was HTTP 200.

Checking plain values uses `expect()`:

```php
expect(2 + 2)->toBe(4);
expect($user->displayName())->toBe('Deleted User');
expect($list)->toHaveCount(3);
```

## Datasets: one test, many inputs

```php
it('rejects ages under 22', function (int $age) {
    expect($age < 22)->toBeTrue();
})->with([18, 21]);
```

Each value runs as its own test, which makes boundary checks (21 fails, 22 passes) cheap.

## Running tests

```bash
php artisan test                         # everything
php artisan test --filter="home page"    # tests whose name matches
php artisan test tests/Feature/ExampleTest.php
```

## Feature or unit?

| | Feature test | Unit test |
|---|---|---|
| Lives in | `tests/Feature` | `tests/Unit` |
| Checks | a whole behaviour through the app (a page, an action) | one small class or function |
| Database | usually yes | usually no |

## Style check: Pint

`vendor/bin/pint` rewrites code to the project style; `--test` only reports. It runs next to the tests.

## Continuous integration

`.github/workflows/ci.yml` runs Pint and Pest on every pull request. A red check means do not merge.

```mermaid
flowchart LR
    PUSH[git push] --> GH[GitHub Actions] --> I[install] --> B[build front end] --> P[Pint] --> T[Pest] --> OK{green?}
```
