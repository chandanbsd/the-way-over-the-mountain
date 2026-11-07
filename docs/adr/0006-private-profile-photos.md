# 0006. Private profile photos served through a policy

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
Strangers must see no personal information about regular members. Admins and organizers are the exception: their names and photos are public. Roles can change at any time, and blocked or deleted people must disappear immediately.

Laravel offers a public disk (files reachable by anyone with the URL) and a private disk (files reachable only through the app).

## Decision
Store all profile photos on the **private** disk. Serve them through one route that applies a policy: allowed if the owner is currently an admin or organizer (and not blocked or deleted), or the viewer is an approved member. Otherwise serve a placeholder. Hike pictures use the **public** disk because hikes are public.

## Consequences
- Role changes, blocking and deletion take effect immediately with no files moved.
- Every photo request runs application code, which is a small performance cost acceptable at this scale.
- Photos are stored on local disk, so backups must include the storage folder.
