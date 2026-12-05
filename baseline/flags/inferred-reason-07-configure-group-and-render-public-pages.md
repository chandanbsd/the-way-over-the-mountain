# Inferred reason in course chapter 07 (storing GroupSetting in SQLite)
kind: inferred-reason
about: baseline/docs/course/07-configure-group-and-render-public-pages.md

The chapter marks one inferred reason: why `GroupSetting` lives in SQLite rather than `.env` configuration (inferred from `Manage\Group` and `README.md` step 5 so admins can rename and configure the group through the web UI without restarting the container).
Confirm that rationale or capture it in an ADR if group settings expand.
