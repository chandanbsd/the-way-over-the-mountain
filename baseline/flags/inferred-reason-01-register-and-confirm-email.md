# Inferred reason in course chapter 01 (register rate limit threshold)
kind: inferred-reason
about: baseline/docs/course/01-register-and-confirm-email.md

The chapter marks one inferred reason: why the registration throttle in `app/Livewire/Pages/Register.php` uses `5` attempts per `3600` seconds (small-group anti-abuse balance, beyond the comment explaining why a rate limit exists at all).
Confirm whether that specific threshold rationale matches intent, or record it in a comment/ADR if needed.
