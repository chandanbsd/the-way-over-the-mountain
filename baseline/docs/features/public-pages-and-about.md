# Public pages and About
covers: public site navigation, the group About page, hike placeholder screens, and the local design gallery

## What it is and why

The main site presents three top-level tabs (`Upcoming hikes`, `My hikes`, `About`) framed by the Field Survey header and status banner. `About` introduces the group and its staff publicly while revealing the member directory only to approved members.

## Who can use it

- **Upcoming hikes (`/`), My hikes (`/my-hikes`), About (`/about` group info & staff):** Anyone, signed in or guest.
- **About `"Members"` section:** Approved users only (`member`, `organizer`, or `admin`).
- **Design gallery (`/design`):** Local development environment (`APP_ENV=local`) only.

## What a person can do

```mermaid
flowchart LR
    Header["Site header: group name + Log in / Register or account menu"] --> Tabs["Tabs: Upcoming hikes | My hikes | About"]
    Tabs --> Home["/: 'No hikes are planned yet.'"]
    Tabs --> My["/my-hikes: guest prompt or empty-state card"]
    Tabs --> About["/about: description + Admins & Organizers"]
    About -->|"Approved viewer only"| Dir["Members directory (blocked/deleted shown as 'Deleted User')"]
```

1. **Upcoming hikes (`/`):** Displays `"No hikes are planned yet."` with decorative contour art.
2. **My hikes (`/my-hikes`):** Guests see `"Log in to see your hikes."` with `"Log in"` and `"Register"` buttons; signed-in users see `"You haven't signed up for any hikes yet."`.
3. **About (`/about`):** Shows the group's name, optional description, and a grid of approved admins and organizers with their portrait and role. Approved members also see `"Members"`, listing approved regular members followed by any blocked or deleted accounts displayed only as `"Deleted User"` with a silhouette avatar.
4. **Design gallery (`/design`):** Available only when `APP_ENV=local` to inspect every Field Survey primitive (buttons, badges, stones, avatars, cards, inputs, banners, tabs, modals, and toasts).

## When things go wrong

- **Pending or rejected member checks `About`:** They see the description and staff grid, while the `"Members"` section stays hidden until approved.
- **Visiting `/design` in production:** Returns HTTP 404 Not Found.

## Limits today

- Posting, listing, and signing up for hikes are not implemented yet, so `Upcoming hikes` and `My hikes` are placeholder pages.
