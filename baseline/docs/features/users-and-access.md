# Users and access
covers: user roles, membership statuses, status banners, and the permission matrix across screens and photos

## Users and access

Every person who visits the site falls into one combination of **role** (`member`, `organizer`, `admin`) and **membership status** (`pending`, `approved`, `rejected`, `blocked`, `deleted`), plus whether they have verified their email address.

### Roles and statuses

- **Guest:** Not signed in. Can view public pages (`Upcoming hikes`, `My hikes`, `About`), register, log in, and reset a password.
- **Unverified pending:** Registered and signed in, but has not clicked the email confirmation link yet. Sees the banner `"Check your email to confirm your address"` and does not appear in the staff approval queue.
- **Verified pending:** Email confirmed, waiting for an organizer or admin to approve or reject. Sees `"Your membership is pending approval"`.
- **Approved member (`member`):** Can see the full `"Members"` list on `About` and view other approved members' portraits.
- **Approved organizer (`organizer`):** Everything an approved member can do, plus access to `Manage -> Approvals` and viewing pending or rejected applicants' photos.
- **Approved admin (`admin`):** Everything an organizer can do, plus access to `Manage -> Members` (changing other approved members' roles) and `Manage -> Group` (group name, description, default timezone).
- **Rejected (`rejected`):** Sees `"Your registration wasn't accepted"`. Email hash is stored in the ban list so the same address cannot register again.
- **Blocked / Deleted (`blocked`, `deleted`):** Blocked users see `"Your account is blocked"`. Both statuses are hidden everywhere else: displayed as `"Deleted User"` in the member list with the placeholder silhouette instead of their photo.

### Who can do what

| Action or screen | Guest | Unverified / Verified Pending | Rejected | Blocked / Deleted | Approved Member | Approved Organizer | Approved Admin |
|---|---|---|---|---|---|---|---|
| View `Upcoming hikes`, `My hikes`, `About` (staff section) | Yes | Yes | Yes | Yes | Yes | Yes | Yes |
| View `About` `"Members"` list | No | No | No | No | Yes | Yes | Yes |
| Edit own profile (`/account`) | No | Yes | No | No | Yes | Yes | Yes |
| Change own password (`/account/password`) | No | Yes | Yes | Yes (Blocked) | Yes | Yes | Yes |
| View own portrait photo | No | Yes | Yes | Yes | Yes | Yes | Yes |
| View approved staff photos | Yes | Yes | Yes | Yes | Yes | Yes | Yes |
| View approved members' photos | No | No | No | No | Yes | Yes | Yes |
| View pending/rejected applicants' photos | No | No | No | No | No | Yes | Yes |
| Review registrations (`/manage/approvals`) | No | No | No | No | No | Yes | Yes |
| Change other approved members' roles (`/manage/members`) | No | No | No | No | No | No | Yes |
| Edit group settings (`/manage/group`) | No | No | No | No | No | No | Yes |

A newly seeded admin starts with `must_change_password = true` and is redirected to `/account/password` on every request (except logging out) until they choose a new password.
