# The Way Over The Mountain: project rules

Read these before changing anything. They come from `docs/superpowers/specs/` and `docs/adr/`.

## Architecture
- Business rules live ONLY in action classes (`app/Actions`) and policies (`app/Policies`). Livewire components, routes, controllers and Blade views contain none. Each action authorizes its actor through the policy itself.
- Roles: `member`, `organizer`, `admin`. Statuses: `pending`, `approved`, `rejected`, `blocked`, `deleted`.
- Profile photos are on the private disk and served only through the policy-checked route.
- Stack: Laravel 13, Livewire 4, Tailwind CSS 4, Alpine.js, SQLite. No third-party UI component library; every component is an anonymous Blade component in `resources/views/components`.

## Design
- Follow `docs/design/README.md` exactly: tokens, square corners, hard shadows only on buttons and modals, crimson `trail` as the only action colour, `olive-text` and `water-text` for text, WCAG AA, colour never carries meaning alone.
- Fonts are bundled locally. No runtime requests to third parties.

## Process
- Every change ships with tests (Pest, written first) and the docs it affects: `docs/learn/` chapters, `docs/architecture.md` (current state only, no history) and an ADR for any architecture decision.
- Learn chapters teach PHP, Laravel, Livewire, SQLite and Tailwind from zero, with Mermaid diagrams. Never compare with other stacks.
- Delivered as stacked pull requests (`gh stack`), one idea per PR, readable in one sitting. Branches are named `phase-N/NN-short-name`.
- Run `php artisan test` and `vendor/bin/pint --test` before every commit.
