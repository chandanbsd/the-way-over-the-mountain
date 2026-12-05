# Sign in and password management
covers: signing in, logging out, resetting forgotten passwords, changing passwords, and the seeded admin password gate

## What it is and why

Members, applicants, and staff sign in with their email address and password to access their account, see their status, or manage the group. On a fresh installation, the seeded administrator must replace the default startup password before visiting any other page.

## Who can use it

- **Log in & Forgot password:** Any visitor (guest).
- **Change password & Log out:** Any signed-in user regardless of membership status (`pending`, `approved`, `rejected`, or `blocked`).

## What a person can do

```mermaid
flowchart TD
    Login["Open /login -> enter email & password"] --> CheckFirst{"First sign-in as seeded admin?"}
    CheckFirst -->|yes| ForcePage["Redirected to /account/password with notice"]
    ForcePage --> Change["Enter current + new password (10+ chars) -> redirect /"]
    CheckFirst -->|no| Home["Signed in on / with account menu in header"]
    Login -->|"Forgot password?"| Forgot["/forgot-password -> email reset link -> /reset-password"]
```

1. **Log in (`/login`):** Enter email and password and click `"Log in"`. When signed in, the top-right header displays your avatar and name dropdown (`Your profile`, `Change password`, `Log out`).
2. **Initial admin password change (`/account/password`):** On first sign-in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`, any page visit redirects to `/account/password` showing `"Choose a new password before you continue"`. Only changing the password or clicking `"Log out"` is permitted.
3. **Voluntary password change (`/account/password`):** Open `Change password` from the header account menu or `/account`, enter your current password and a different 10+ character password twice, and submit.
4. **Forgot / reset password (`/forgot-password`, `/reset-password/{token}`):** Request an email link (`"Email me a link"`), then choose a new 10+ character password. Completing a reset also clears the mandatory password-change flag.

## When things go wrong

- **Wrong current password:** The `Current password` field shows `"That is not your current password."`.
- **Reusing the current password:** The `New password` field shows `"Choose a password different from your current one."`.
- **Too many login attempts:** Five failed logins within a minute for the same email and IP address are throttled.
- **Forgot password with unconfigured mail:** If `MAIL_MAILER` is `log`, the reset link is written to the application log instead of being sent by email.
