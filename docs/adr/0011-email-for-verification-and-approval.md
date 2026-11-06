# 0011. Email for verification and approval notices

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
Registration needs a way to confirm that an email address belongs to the person registering, and approved members should hear that they were approved. Password reset also needs mail. Earlier we aimed for "no external services", but a self-hosted app can still talk to a mail server the installer already has.

## Decision
The app sends email through Laravel's mail system, configured with SMTP settings in the environment. It sends three kinds of mail: email confirmation at registration, password reset, and "your membership is approved". A person must confirm their email before they appear in the organizers' approval queue. The seeded admin is treated as already verified. Mail is sent through the queue so pages stay fast.

## Consequences
- Installers must provide an SMTP server; the admin sees a warning while none is configured.
- Fake or mistyped addresses never reach the approval queue.
- Mail templates must follow the design language.
- No other notifications (such as rejection) are emailed for now.
