# Registration and email verification
covers: applying to join the group with a portrait photo and verifying the email address

## What it is and why

New hikers apply for membership by submitting their name, age, email address, password, and a portrait photo. Confirming the email address keeps mistyped or fake sign-ups out of the organizers' approval queue while ensuring applicants can receive membership notices.

## Who can use it

Any signed-out visitor (guest) who is at least 22 years old and uses an email address that is neither already registered nor banned.

## What a person can do

```mermaid
flowchart TD
    Open["Open /register"] --> Fill["Fill name, age >= 22, email, password (10+ chars), photo (<= 5 MB)"]
    Fill --> Submit["Click Register"]
    Submit -->|"Valid & not banned"| Home["Signed in on / with 'Check your email' banner"]
    Home --> Inbox["Open verification link in email"]
    Inbox --> Confirmed["Email confirmed; banner changes to 'Your membership is pending approval'"]
    Home -->|"Need a new link"| VerifyPage["Visit /email/verify -> click 'Send the link again'"]
```

1. **Registration form (`/register`):** Enter first name, last name, age (hint: `"You must be at least 22."`), email, password and confirmation (hint: `"At least 10 characters."`), and choose a portrait photo (`JPEG, PNG or WebP, up to 5 MB`).
2. **After submitting:** You are signed in immediately and redirected to `/`. Because your email is unconfirmed, the top of every page shows `"Check your email to confirm your address"`.
3. **Confirming the email:** Clicking the verification link sent by email confirms your address and redirects home. The top banner updates to `"Your membership is pending approval"`, and you now appear in the staff approval queue.
4. **Resending the link (`/email/verify`):** Signed-in unverified users can click `"Send the link again"` to queue another verification email (`"A new link is on its way."`) or click `"Log out"`.

## When things go wrong

- **Already registered or banned email:** The email field shows `"This email can't be used to register."` without revealing whether the address belongs to an existing account or a rejected applicant.
- **Underage, invalid fields, or mismatched password:** Inline errors highlight the failing field with a crimson border and message (for example, age under `22` or password under `10` characters).
- **Oversized, corrupt, or non-image photo:** Files larger than 5 MB fail validation; images exceeding 8,000 px on a side or 25 million pixels show `"That image is too large. Choose a smaller photo."`; unreadable image files show `"That file is not a valid image."`.
- **Too many attempts:** More than 5 registrations from the same IP address within an hour show `"Too many registrations from your address. Please try again later."`.
- **Mail server not configured:** Registration still completes, but no email reaches the inbox until `MAIL_MAILER=smtp` and mail settings are configured.

## Limits today

- Applicants must upload a photo during registration; registering without a portrait is not supported.
- Changing an unverified email address after submitting registration is not supported in the UI.
