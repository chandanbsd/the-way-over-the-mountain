# 0003. SQLite as the only database

## Decision
Use SQLite for application data as well as Laravel's queue, session, and cache database drivers.

## Why
The app is self-hosted by small groups with modest traffic, so keeping all data in one mounted file avoids installing, configuring, or backing up a separate database server.
