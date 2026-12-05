# 0011. Email for verification and approval notices

## Decision
Send queued transactional emails via Laravel Mail (SMTP configured via environment variables) for registration email verification, password reset, and membership approval, requiring email verification before pending members enter the approval queue (with the seeded admin pre-verified).

## Why
Confirming addresses keeps fake or mistyped registrations out of the organizers' approval queue while offloading SMTP work to the queue keeps page responses fast.
