# Legacy docs contradict the current tip
kind: stale-doc
about: docs/architecture.md

`docs/architecture.md` states that Fortify login, logout, and password reset come `"next"`, lists a `"map"` Blade component absent from `resources/views/components/`, and describes `GET /` as querying upcoming hikes; `docs/README.md`, `docs/design/README.md`, and `docs/learn/03-testing-with-pest.md` also state that `tests/` exists and `.github/workflows/ci.yml` runs Pest, which the tip contradicts.
Either delete these superseded files during `overlap` review or update them to match the tip.
