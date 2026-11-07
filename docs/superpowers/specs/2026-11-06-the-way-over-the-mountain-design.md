# The Way Over The Mountain: design

**Date:** 2026-11-06 · **Status:** draft for approval · **Scope:** the whole product at a high level, phase 1 in detail

## 1. Intent

A one-stop, self-hosted web app that lets an independent hiking group organize and enjoy hikes together. A group installs it, names itself, and has a working site. It is free and open source (Apache 2.0 or similar; private repository for now) and not a business.

There is a second purpose that is equally important: the maintainer is learning PHP, Laravel, Livewire and SQLite from zero in order to become a stronger solo software engineer. The project is a vehicle for that. Code quality is paramount, and everything built must be teachable.

## 2. Goals, non-goals, anti-goals

**Goals**
- A group can install the app and be running with its own name in minutes.
- A small, calm, beautiful interface that follows [the design language](../../design/README.md).
- A clear permission model: admins, organizers, approved members, and everyone else.
- Strong respect for member privacy, including deletion on request.
- Every change teachable: living docs, decision records, and small reviewable pull requests.

**Non-goals (for now)**
- Multiple groups or multi-tenant hosting.
- Filters, search, payments, chat, social feeds.
- A mobile app (the architecture keeps the door open; see section 8).
- The engagement dashboard (check-in data is captured now and used later).

**Anti-goals** (failures even if it technically works)
- Code the maintainer cannot read and explain.
- A tangle of rules spread across pages and components.
- Any paid dependency or third-party service required to run the app.
- A glossy, generic interface that ignores the design language.
- Strangers seeing personal information about regular members.

## 3. How it gets made (decided with the maintainer)

| Area | Decision |
|---|---|
| Stack | Laravel 13, Livewire 4, Tailwind CSS 4, Alpine.js, SQLite |
| UI | Hand-built Blade components, no UI library ([ADR 0004](../../adr/0004-hand-built-ui-components.md)) |
| Auth | Fortify behind our own screens; email + password for everyone ([ADR 0007](../../adr/0007-email-login-with-fortify.md)) |
| Process | Spec, then plan, then implement; no code before approval |
| Delivery | Stacked pull requests, small and reviewed line by line; docs ship in the same PR as code (see section 13) |
| Docs | Learn-to-code course (`docs/learn/`), living architecture doc, decision records, design language |
| Teaching style | Teach the stack on its own terms from the ground up; no comparisons with other stacks |

## 4. What visitors see

One site, one group. Home is **Upcoming hikes**, with three tabs: **Upcoming hikes**, **My hikes** (working name), **About**. Log in and Register sit at the top right.

- **Upcoming hikes** and past hikes are visible to everyone. Each hike shows its details and the **count** of attendees. Attendee names are visible to approved members only.
- **About** shows the group name and description, then the admins and organizers (names and photos, public to everyone). The member list is visible to approved members only.
- **My hikes** shows the hikes the signed-in person has signed up for. For a stranger it prompts them to log in. (My guess on wording; to confirm in the plan.)
- Pending, rejected and blocked people see the same public view plus a banner at the top stating their status.

## 5. People, roles and membership

**Roles:** member, organizer, admin. **Status:** pending, approved, rejected, blocked, deleted. Full table and state diagram are in [`architecture.md`](../../architecture.md).

- **Admin** is seeded on first run with a default email and password. Admins set the group name (and description and default timezone), promote and demote members to organizer or admin, and can do everything organizers can.
- **Organizer** can approve or reject registrations, post hikes, manage attendees, and add or remove other organizers on any hike. A hike posted by one organizer can be managed by another.
- **Registration** collects a photo, first name, last name, age, email and password. Registration (minimum age 22) creates a **pending** member and sends a confirmation email.
- **Approval:** once the email is confirmed, the person appears in the approval queue. An organizer or admin approves or rejects. Until approved, the person sees the public view with a "pending approval" banner. Approval sends an email saying the membership is approved.
- **Rejection:** the person is told they were not accepted, can never reapply, and their email goes on a permanent ban list, stored hashed ([ADR 0008](../../adr/0008-banned-emails-stored-hashed.md)). They may still ask for their data to be deleted; the ban stays.
- **Blocked and deleted** people are shown as **Deleted User** in every list. Counts never change.

## 6. Hikes (phase 2)

A hike has: title; date, time and timezone (default from the admin's app setting); a map pin (latitude and longitude, set by dragging a marker or searching an address) and the full meetup address; up to five pictures; and a maximum number of attendees. Organizers can also be members. Organizers and admins can add admins, organizers and members to a hike directly. Maps use OpenStreetMap with Leaflet, which are free and need no key.

## 7. Attendance and moderation (phases 3 and 4)

- **Check-in:** organizers check attendees in at the start of the hike. An end-of-hike check-in is optional. The data feeds a future engagement dashboard.
- **Blocking** a member shows them the same banner as a pending or rejected person, hides them as **Deleted User**, and offers them a "delete my data" button.
- **Deletion:** the person requests it; an admin approves; data is hidden immediately and kept six months; a scheduled job then wipes it permanently. The email stays banned.
- **Privacy of photos:** all profile photos are private and served through a policy; admin and organizer photos are public ([ADR 0006](../../adr/0006-private-profile-photos.md)).

## 8. Phases

| Phase | Contents |
|---|---|
| **1. Foundation and membership** | The project, tooling and docs; design system and base components; seeded admin and group settings; registration with photo, name, age; approval and rejection; banned emails; roles with promote and demote; public, member and status-banner views |
| 2. Hikes | Create and edit hikes, co-organizers, map, pictures, attendee cap, member sign-up |
| 3. Attendance and moderation | Adding attendees, check-in, blocking, "Deleted User" behaviour |
| 4. Data deletion | Request flow, six-month retention, the wipe job |
| Later | Engagement dashboard; a JSON API for a mobile app |

Phase 1 builds the **states** of membership (pending, approved, rejected) fully; blocking and deletion are actions that arrive in phases 3 and 4.

## 9. Constraints

- Runs as a single Docker container with one data folder ([ADR 0009](../../adr/0009-single-container-deployment.md)).
- No paid or third-party service is required to run. The only outside piece is an SMTP mail server the installer supplies ([ADR 0011](../../adr/0011-email-for-verification-and-approval.md)).
- Fonts bundled locally; no third-party requests at runtime.
- Business rules live only in action classes and policies ([ADR 0005](../../adr/0005-business-rules-in-actions-and-policies.md)).
- Text meets WCAG AA contrast, and colour never carries meaning alone.

## 10. Left to the builder

Folder and naming conventions within Laravel's norms; exact component APIs; test structure beyond "policies and actions are tested first"; the Docker process supervisor; image resizing library; the order of pull requests inside a phase (the plan will propose it).

## 11. Calls made without the maintainer (to check)

- The "My hikes" tab name and its stranger behaviour.
- Destructive buttons use ghost style with crimson text and a confirm modal.
- The darker text-safe variants of olive and water.
- Plain Laravel plus Fortify, rather than a starter kit.
- Photos on local disk, resized on upload.
- A pending member cannot sign up for hikes, only browse.
- A rejected person cannot reapply; no appeal path in phase 1.

## 12. Phase 1 details (settled after a fresh-eyes review; all my calls unless marked)

**Page inventory.** The navigation shell with all three tabs ships in phase 1. Upcoming hikes and My hikes show friendly empty states until phase 2. About shows the group name and description, admins and organizers, and (to approved members) the member list. A **Manage** area, visible to organizers and admins, holds the approval queue (approve or reject) and, for admins only, the members list with promote and demote. Account screens: log in, register, log out, forgot and reset password, and change password.

**Seeded admin.** On first run the seeder creates one admin from environment variables (`ADMIN_EMAIL`, `ADMIN_PASSWORD`), falling back to a documented default. The admin is forced to change the password on first login. Required profile fields are filled with placeholders ("Admin" as the name, an age the admin can edit); the admin edits their profile after signing in.

**Docker packaging** is the last pull request of phase 1, so the "install in minutes" goal is met before phase 2. Until then the app runs under `php artisan serve`.

**Registration rules.** Photo is required (JPEG, PNG or WebP, up to 5 MB, resized on upload). Age is a whole number. A banned or already-registered email gets a generic error that does not reveal the ban. A rejected person learns of the decision through the banner after logging in.

**Role guardrails.** Only approved members can be promoted. The last admin cannot be demoted, and nobody changes their own role. Organizers approve and reject pending registrations only; they cannot change roles.

**Pending, rejected and blocked accounts.** They can log in, log out, change their password and see the banner. Pending members can edit their own profile; rejected members cannot. Everyone always sees their own photo. The "delete my data" path arrives in phase 4, and the rejected banner says so in plain words for now.

**Delivery.** The repository goes on GitHub (private for now). A GitHub Actions workflow running Pest and Pint is added in the first pull request after the project scaffold. Each pull request ships the learn-to-code chapters for the concepts it introduces. Phase 1 covers setup and the request cycle, Blade, Livewire, migrations and Eloquent, authentication with Fortify, policies and actions, and testing with Pest.

## 13. How changes are delivered: stacked pull requests

Every phase is delivered as one **stack** of small pull requests, each building on the one below it, so the maintainer can review every line. The tool is GitHub's `gh stack` extension (installed on the maintainer's laptop). The aim is excellent review, so logical grouping is done wherever it is cheap to do.

Rules:
- **One idea per pull request.** Group by feature or by layer (for example: schema and models, then actions and policies, then Livewire pages, then components), whichever keeps a pull request easiest to understand. Never mix unrelated work.
- **Readable in one sitting.** A pull request is small enough to read carefully in one go. When one grows past that, split it.
- **Ordered for learning.** Each pull request depends only on those below it, and the stack reads top to bottom as the story of how the feature is built.
- **Complete.** Each pull request includes its tests and the docs it affects: the learn-to-code chapters, `architecture.md`, and any decision records.
- **Describes itself.** The description explains what changed, why, the new concepts introduced (with links to the learn-to-code chapter), and what to look at first.
- **Nothing merges unreviewed.** The maintainer reads and approves each pull request. The stack merges from the bottom.
- **Branch naming.** The stack's branches follow `phase-N/NN-short-name`. This foundation branch (`plumbing/project-foundation`) holds the docs set-up and becomes the base of phase 1 or its first pull request.

The implementation plan lists each phase's stack explicitly, as an ordered set of pull requests with a one-line purpose for each, before any code is written.

## 14. Decisions from the maintainer, after the review

1. **The app sends email.** It requests **email confirmation at registration** and sends an **"your membership is approved"** email. Nothing else is emailed for now (no rejection notice; password reset is still available because it needs mail). See [ADR 0011](../../adr/0011-email-for-verification-and-approval.md).
2. **Minimum age is 22.** Registration rejects anyone younger.

My calls on the back of these (to check):
- A person must confirm their email before they appear in the organizers' approval queue. Until then they see a "check your email" banner.
- Mail goes through SMTP settings in the environment. The installer supplies them. The admin sees a warning in Manage while no mail server is configured, because registration cannot complete without one.
- The seeded admin is marked as verified and is not sent a confirmation email.
- Rejection is still told through the banner only.
