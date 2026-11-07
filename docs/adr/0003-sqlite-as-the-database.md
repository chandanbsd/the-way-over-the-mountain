# 0003. SQLite as the only database

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
The app is self-hosted by small groups and should install with almost no setup. A single group means modest data and traffic.

## Decision
Use SQLite for application data, and also for the queue, sessions and cache (Laravel's database drivers).

## Consequences
- No database server to install, configure or back up; the data is one file in a mounted folder.
- Write concurrency is limited, which is acceptable at this scale.
- Moving to a server database later is possible through Laravel's database configuration, but would be a deliberate project.
