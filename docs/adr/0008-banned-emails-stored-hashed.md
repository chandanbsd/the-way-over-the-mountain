# 0008. Banned emails are stored hashed

- **Status:** Accepted (amended by [0012](0012-banned-email-hash-is-keyed-with-app-key.md): the hash is keyed)
- **Date:** 2026-11-06

## Context
When an organizer rejects a registration, that email must be permanently refused. People may also ask for their data to be deleted, and then nothing identifying them should remain, except that the ban must still work.

## Decision
Keep a `banned_emails` table that stores a hash of the lowercased, trimmed email, with a reason and timestamp. Registration hashes the incoming email and rejects it on a match.

## Consequences
- A ban survives deletion of the person's data without keeping their address.
- We cannot list who is banned by address, only by hash and date.
- Small variations of an email (such as plus-addressing) are not caught; tightening that is a later decision.
