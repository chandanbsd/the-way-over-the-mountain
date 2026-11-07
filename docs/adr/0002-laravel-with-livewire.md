# 0002. Laravel with Livewire for the interface

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
The app is mostly forms, lists, cards and approval buttons. The maintainer is a solo developer new to PHP and Laravel, and wants the smallest possible surface area to learn and maintain. The earlier plan was Inertia with a JavaScript framework.

A future mobile app is possible. Neither Inertia nor Livewire serves a mobile client directly, since both return pages rather than JSON.

## Decision
Use Laravel 13 with Livewire 4. Screens are Livewire components (a PHP class plus a Blade view). Small client-only behaviour uses Alpine.js.

## Consequences
- One language on the server and templates in Blade; no JavaScript framework or TypeScript build to learn.
- A mobile app will need a separate JSON API. See [0005](0005-business-rules-in-actions-and-policies.md), which keeps rules reusable.
- Screen logic is tied to server-side components, so none of the UI is reusable by a native client.
