# 0007. Email login with Fortify, no starter kit

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
Laravel's official starter kits bundle Fortify with a frontend, and the Livewire kit is built around Flux UI (see [0004](0004-hand-built-ui-components.md)). We need our own screens, a seeded admin and extra registration fields (photo, first name, last name, age). Laravel also offers hosted login providers, which a self-hosted app should not require.

## Decision
Start from a plain Laravel install with no starter kit. Add Laravel Fortify for the authentication backend and build our own login and registration screens. Everyone, including the seeded admin, signs in with an email and password.

## Consequences
- We write and understand every screen, which suits the learning goal.
- We take on work the starter kit would have done (password reset screens, rate limiting configuration).
- One login identifier keeps the form and the rules simple.
