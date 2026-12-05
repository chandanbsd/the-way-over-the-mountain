# 0012. The banned-email hash is keyed with `APP_KEY`

## Decision
Compute banned-email hashes as an HMAC-SHA256 keyed with `APP_KEY` over the lowercased, trimmed email address (amending [0008](0008-banned-emails-stored-hashed.md)).

## Why
An unkeyed hash in a leaked database can be tested against candidate email lists, whereas keying with `APP_KEY` blocks offline guessing at the cost that `APP_KEY` must never be rotated.

## Diagram or snippet
```php
hash_hmac('sha256', strtolower(trim($email)), config('app.key'));
```
