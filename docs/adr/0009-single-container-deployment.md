# 0009. One container and one data folder

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
A group should be able to install the app and have it working with its own name. Operators are not necessarily engineers.

## Decision
Ship one Docker image that runs the web server, the queue worker and the scheduler. All state (the SQLite file and uploaded photos) lives in one mounted data folder. On first run, migrations execute and an admin is seeded.

## Consequences
- Install, upgrade and backup are each one simple step.
- Scaling out to several machines is not supported, which is acceptable for a single group.
- The image must run three processes, so it needs a small process supervisor.
