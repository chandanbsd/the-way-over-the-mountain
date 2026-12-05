# 0009. One container and one data folder

## Decision
Ship one Docker image running the web server, queue worker, and scheduler, with all persistent state (SQLite database, uploaded photos, logs, and generated app key) stored in a single mounted `/data` folder and automatic startup migrations and admin seeding.

## Why
Small hiking groups and non-engineer operators need single-step installation, upgrades, and backups without operating separate infrastructure services.
