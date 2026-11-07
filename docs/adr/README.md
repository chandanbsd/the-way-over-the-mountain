# Architecture decision records

Each file records one architecture decision: the situation, what we chose and what follows from it. Records are numbered and never rewritten. If a decision changes, add a new record that supersedes the old one and mark the old one `Superseded by NNNN`.

For the current architecture itself, read [`../architecture.md`](../architecture.md).

## Template

```markdown
# NNNN. Title

- **Status:** Accepted | Superseded by NNNN
- **Date:** YYYY-MM-DD

## Context
What problem or choice are we facing, and what constraints matter?

## Decision
What we chose, in one or two sentences.

## Consequences
What becomes easier, what becomes harder, what we accept.
```

## Index

| # | Decision |
|---|---|
| [0001](0001-record-architecture-decisions.md) | Record architecture decisions |
| [0002](0002-laravel-with-livewire.md) | Laravel with Livewire for the interface |
| [0003](0003-sqlite-as-the-database.md) | SQLite as the only database |
| [0004](0004-hand-built-ui-components.md) | Hand-built UI components with Tailwind and Alpine |
| [0005](0005-business-rules-in-actions-and-policies.md) | Business rules live in actions and policies |
| [0006](0006-private-profile-photos.md) | Private profile photos served through a policy |
| [0007](0007-email-login-with-fortify.md) | Email login with Fortify, no starter kit |
| [0008](0008-banned-emails-stored-hashed.md) | Banned emails are stored hashed |
| [0009](0009-single-container-deployment.md) | One container and one data folder |
| [0010](0010-field-survey-design-language.md) | The "field survey" design language |
| [0011](0011-email-for-verification-and-approval.md) | Email for verification and approval notices |
| [0012](0012-banned-email-hash-is-keyed-with-app-key.md) | The banned-email hash is keyed with `APP_KEY` |
| [0013](0013-intervention-image-with-gd.md) | Intervention Image with the GD driver for photo resizing |
| [0014](0014-own-registration-page-and-class-based-livewire.md) | Our own registration page, and class-based Livewire components |
| [0015](0015-frankenphp-and-supervisor-in-one-container.md) | FrankenPHP and a process supervisor in one container |
