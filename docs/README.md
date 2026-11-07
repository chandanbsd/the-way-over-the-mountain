# Documentation

| Folder | What it is |
|---|---|
| [`architecture.md`](architecture.md) | The living architecture: how the system is built right now, with diagrams |
| [`adr/`](adr/README.md) | Architecture decision records: why each decision was made |
| [`design/`](design/README.md) | The design language every screen follows |
| [`learn/`](learn/) | The zero-to-hero course on PHP, Laravel, Livewire, SQLite and Tailwind. Chapters arrive with the code they teach. |
| [`superpowers/specs/`](superpowers/specs/) | Written designs for the project and its features |

## Rules

- Every pull request that changes code updates the docs it affects in the same pull request.
- `architecture.md` always shows the current state, never a change history.
- Decision records are append-only. Supersede, don't rewrite.
- Overlap between the learn-to-code docs, the architecture doc and the records is fine.

## Quality checks

Every pull request must pass, locally and in CI (`.github/workflows/ci.yml`):

- `vendor/bin/pint --test` for code style
- `php artisan test` for Pest tests

## Learn chapters

| # | Chapter |
|---|---|
| 00 | [Setup: running the app and finding your way around](learn/00-setup.md) |
| 01 | [PHP essentials](learn/01-php-essentials.md) |
| 02 | [The request cycle](learn/02-the-request-cycle.md) |
| 03 | [Testing with Pest](learn/03-testing-with-pest.md) |
| 04 | [Blade templates and components](learn/04-blade-templates-and-components.md) |
| 05 | [Tailwind and design tokens](learn/05-tailwind-and-design-tokens.md) |
| 06 | [Building UI components](learn/06-building-ui-components.md) |
| 07 | [Alpine.js essentials](learn/07-alpine-js-essentials.md) |
| 08 | [Migrations and Eloquent](learn/08-migrations-and-eloquent.md) |
| 09 | [Enums, casts and factories](learn/09-enums-casts-and-factories.md) |
| 10 | [Seeders and configuration](learn/10-seeders-and-configuration.md) |
| 11 | [Authorization with policies](learn/11-authorization-with-policies.md) |
| 12 | [File storage and serving files](learn/12-file-storage.md) |
| 13 | [Forms and validation with Livewire](learn/13-forms-and-validation.md) |
| 14 | [Mail and queues](learn/14-mail-and-queues.md) |
| 15 | [Authentication with Fortify](learn/15-authentication-with-fortify.md) |
| 16 | [Actions: where the rules live](learn/16-actions-and-the-service-layer.md) |
| 17 | [Livewire pages and state](learn/17-livewire-pages-and-state.md) |
| 18 | [Deployment with Docker](learn/18-deployment-with-docker.md) |
