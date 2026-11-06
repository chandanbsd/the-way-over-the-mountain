# 0010. The "field survey" design language

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
The maintainer supplied three references: a cairn illustration, a field-guide plate and a topographic quadrangle map. The app needs a minimal but distinctive interface that agents can follow consistently.

## Decision
Adopt the "field survey" language documented in [`docs/design/README.md`](../design/README.md): warm paper, ink linework, one crimson action colour, three type families with fixed jobs, flat angular motifs, square corners and hard offset shadows. That document is the single source of truth for UI.

## Consequences
- Screens look cohesive, and agents have concrete tokens and component specs.
- New colours, fonts or component styles require updating the design document and adding a record.
- Fonts are bundled locally, which adds a small amount of asset weight.
