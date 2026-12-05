# Profile and private photos
covers: updating personal details and photo, and viewing policy-protected member portraits

## What it is and why

Members and pending applicants can update their name, age, and portrait photo from their profile page. Profile photos are stored privately on disk and checked against viewer permissions on every request so hidden or unapproved photos are never publicly downloadable.

## Who can use it

- **Edit profile (`/account`):** Signed-in `pending` and `approved` users (editing only their own profile).
- **View photos (`/photos/{user}`):** Depends on viewer and owner status; see [Users and access](users-and-access.md).

## What a person can do

```mermaid
flowchart LR
    Menu["Header account menu -> 'Your profile'"] --> Page["/account shows current photo, email, and form"]
    Page --> Edit["Edit first name, last name, age (>= 22), optional new photo"]
    Edit --> Save["Click Save -> 'Profile saved' toast + updated avatar"]
```

1. **Editing your profile (`/account`):** View your current avatar and email address (read-only), update your first name, last name, or age (`>= 22`), optionally choose a new JPEG, PNG, or WebP photo up to 5 MB (`"Leave empty to keep your current photo."`), and click `"Save"`. A `"Profile saved"` toast confirms the update.
2. **Viewing photos across the site:**
   - Guests and everyone else see real photos for approved `admin` and `organizer` staff on `About`.
   - Approved members see photos of other approved members on `About`.
   - Staff see photos of verified pending applicants in `Manage -> Approvals`.
   - Users without a photo display an initials circle. Unauthorized viewers, missing users, and `blocked` or `deleted` accounts receive the neutral silhouette placeholder.

## When things go wrong

- **Rejected or blocked user opens `/account`:** The `"Your profile"` link is hidden from the header menu, and visiting `/account` directly returns HTTP 403 Forbidden.
- **Invalid or oversized replacement photo:** The form displays an inline error on `New photo`, keeps your previous portrait untouched, and saves nothing until valid.

## Limits today

- Users cannot change their email address or delete their own account from `/account`.
- Removing a previously uploaded photo without uploading a replacement is not available in the UI.
