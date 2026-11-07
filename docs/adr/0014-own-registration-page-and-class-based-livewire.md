# 0014. Our own registration page, and class-based Livewire components

- **Status:** Accepted
- **Date:** 2026-11-07

## Context
[ADR 0007](0007-email-login-with-fortify.md) chose Fortify for login, logout, password reset and email verification. Registration here is unusual: it needs a photo upload, an age rule, a ban-list check that must not reveal the ban, and it creates a *pending* member rather than a usable account. Livewire 4 also offers several component formats (single-file, multi-file, class-based).

## Decision
1. **Registration is our own Livewire page** calling `RegisterMember`. Fortify's registration feature stays off; Fortify keeps login, logout, reset and verification.
2. **Livewire components are class-based**: a PHP class in `app/Livewire/` and a Blade view in `resources/views/livewire/`. Form state and validation live in `Livewire\Form` objects in `app/Livewire/Forms/`.

## Consequences
- The registration rules sit in one action and one validation rule (`EmailCanRegister`) that any future caller, such as a mobile API, can reuse.
- PHP stays in `app/` and templates in `resources/`, which is the clearest split for someone learning the stack, and plain classes are easy to test.
- Livewire's single-file format would put PHP and Blade together; we accept slightly more files in exchange for that separation.
- Fortify's other features still work unchanged.
