# Agent guidelines cite missing specs, old docs paths, and deleted tests
kind: stale-doc
about: AGENTS.md

`AGENTS.md` (alongside matching sections in `CLAUDE.md` and `.ai/guidelines/project.md`) instructs agents to read `docs/superpowers/specs/` and `docs/adr/`, update `docs/learn/` and `docs/architecture.md`, and run `php artisan test` before every commit, whereas `docs/superpowers/specs/` and `tests/` do not exist at this tip and ADRs/docs have moved to `baseline/`.
Update `.ai/guidelines/project.md` and regenerate `AGENTS.md` / `CLAUDE.md` (or reconcile their process rules with `baseline/`).
