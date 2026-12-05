# Roles and group settings
covers: promoting or demoting approved members and configuring the group name, description, and default timezone

## What it is and why

Admins manage who has organizer or admin privileges and set the group's public name, description, and default timezone so the site reflects the local hiking club.

## Who can use it

Approved `admin` accounts only. Approved `organizer` accounts see `Manage -> Approvals`, but do not see the `Members` or `Group` tabs and receive HTTP 403 if visiting those URLs directly.

## What a person can do

```mermaid
flowchart LR
    Manage["Header 'Manage' -> admin tabs"] --> Members["/manage/members: select role (member / organizer / admin)"]
    Members --> ToastM["Saved immediately -> toast 'Role updated'"]
    Manage --> Group["/manage/group: edit name, description, default timezone"]
    Group --> SaveG["Click Save -> toast 'Group settings saved'"]
```

1. **Changing member roles (`/manage/members`):** Lists all approved users alphabetically with avatar, name, email, and a `Role` dropdown (`member`, `organizer`, `admin`). Selecting a new role saves immediately and shows `"Role updated"`. Your own dropdown is disabled (`"You cannot change your own role."`) so you cannot accidentally lock yourself out.
2. **Group settings (`/manage/group`):** Edit:
   - **Group name** (required, up to 80 characters; defaults to `"My Hiking Group"`, shown in the site header, `/about`, and welcome emails).
   - **Description** (optional, up to 2,000 characters; shown on `/about`).
   - **Default timezone** (required valid timezone identifier; defaults to `"UTC"`, annotated `"New hikes start with this timezone."`).
   Click `"Save"` to store changes and show `"Group settings saved"`.

## When things go wrong

- **Two admins demote each other at the same time:** The first save succeeds; the second admin's request reloads their updated `member` role inside the database transaction and rejects the change so the group cannot lose all admins at once.
- **Invalid group name or blank/invalid timezone:** Inline errors highlight the field on `/manage/group`.

## Limits today

- `/manage/members` only lists approved accounts; pending, rejected, blocked, and deleted accounts do not appear there, and there is no action to block or delete a member.
- `default_timezone` is saved in settings, though creating hikes is not implemented yet.
