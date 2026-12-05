# Member approvals
covers: reviewing verified pending applicants, approving them with welcome mail, or rejecting and banning them

## What it is and why

Before a newly registered hiker becomes a full member, an organizer or admin reviews their name, age, and photo in `Manage -> Approvals`. Approving welcomes them by email; rejecting turns them away silently and permanently blocks their email address from re-registering.

## Who can use it

Approved `organizer` and `admin` accounts only (accessed via the `"Manage"` link in the header).

## What a person can do

```mermaid
flowchart TD
    Open["Open Manage -> Approvals (/manage/approvals)"] --> Queue["View verified pending applicants (oldest first)"]
    Queue -->|"Click Approve"| Approve["Status becomes Approved; welcome email queued"]
    Approve --> ToastA["Card disappears; toast 'Member approved'"]
    Queue -->|"Click Reject"| Modal["Confirmation modal: 'Reject <Name>?'"]
    Modal -->|"Confirm Reject"| Reject["Status becomes Rejected; email hash added to ban list"]
    Reject --> ToastR["Card disappears; toast 'Registration rejected'"]
```

1. **Review queue (`/manage/approvals`):** Lists applicants who have confirmed their email, ordered oldest first, showing their large portrait, full name, age, and how long ago they registered. When nobody is waiting, a card displays `"Nobody is waiting. New requests appear here once the person has confirmed their email."`
2. **Approving:** Clicking `"Approve"` immediately admits the member, removes their card, shows `"Member approved"`, and queues `"You're in: welcome to <Group>"` to their inbox.
3. **Rejecting:** Clicking `"Reject"` opens a confirmation modal warning that their email address will be permanently banned and they will not be emailed. Confirming removes their card, shows `"Registration rejected"`, and stores a keyed hash of their email. The rejected user sees `"Your registration wasn't accepted"` when they next log in.

## When things go wrong

- **No mail server configured:** Every Manage screen displays a banner: `"No mail server is set up, so confirmation and approval emails are not being delivered. Set the MAIL_ values in your .env file."` Applicants will also be unable to verify their email until SMTP is set up.
- **Two organizers review the same applicant simultaneously:** The first decision succeeds; the second fails authorization cleanly without double-sending the welcome email.
- **Applicant hasn't verified email yet:** They do not appear in `/manage/approvals` until they click their verification link.

## Limits today

- There is no screen to list, review, or unban previously rejected emails.
- Blocking or deleting an already-approved member is not available in the Manage UI yet.
