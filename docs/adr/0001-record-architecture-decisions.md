# 0001. Record architecture decisions

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
The project is built by one person who is learning the stack while building it, with coding agents helping. Reasons for choices are easily lost, and a future contributor (or agent) cannot ask what we were thinking.

## Decision
Keep a short, numbered decision record in `docs/adr/` for every architecture decision, using the template in the folder's README. Records are append-only.

## Consequences
- Future changes can be judged against the reasons behind earlier choices.
- Each pull request that makes an architecture decision includes its record.
- A small writing cost on every significant decision.
