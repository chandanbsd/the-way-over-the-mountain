# 0008. Banned emails are stored hashed

## Decision
Store rejected or banned email addresses only as hashes in `banned_emails` (alongside a reason and timestamp) and refuse matching registrations without keeping the plaintext address. Amended by [0012](0012-banned-email-hash-is-keyed-with-app-key.md) to key the hash with `APP_KEY`.

## Why
A ban must persist even after a person's account data is deleted, without retaining personally identifying email addresses in the ban table.
