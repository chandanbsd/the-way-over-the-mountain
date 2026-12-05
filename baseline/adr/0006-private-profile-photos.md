# 0006. Private profile photos served through a policy

## Decision
Store uploaded profile photos on the `local` (private) disk and serve them only through a single route (`profile-photos.show`) guarded by `UserPolicy::viewPhoto`, returning a placeholder when unauthorized or hidden.

## Why
Membership statuses and roles change dynamically, and blocked, deleted, or unapproved people's photos must become inaccessible immediately without moving files on disk.
