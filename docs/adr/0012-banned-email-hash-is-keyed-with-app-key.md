# 0012. The banned-email hash is keyed with `APP_KEY`

- **Status:** Accepted (amends [0008](0008-banned-emails-stored-hashed.md))
- **Date:** 2026-11-07

## Context
[0008](0008-banned-emails-stored-hashed.md) stores banned emails as a hash so a ban survives deleting a person's data without keeping their address. A plain hash of an email is guessable: anyone holding a leaked database could hash a list of candidate addresses and see which are banned.

## Decision
The hash is an HMAC-SHA256 of the lowercased, trimmed email, keyed with `APP_KEY`: `hash_hmac('sha256', strtolower(trim($email)), config('app.key'))`.

## Consequences
- A leaked `banned_emails` table alone cannot be reversed or tested against guesses.
- Case and surrounding whitespace never get around a ban.
- **`APP_KEY` must be backed up and never rotated.** Changing it silently un-bans everyone, because old hashes no longer match. Rotation would need a re-hash step, which needs the original emails and is therefore impossible by design.
- The same `APP_KEY` also protects sessions and encrypted values, so it is already something an installer must keep safe.
