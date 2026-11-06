# 0004. Hand-built UI components with Tailwind and Alpine

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
The app needs a small, distinctive interface (see [0010](0010-field-survey-design-language.md)). Flux UI, the official Livewire library, puts tabs, date picker, file upload and most other components behind a paid Pro licence, and a self-hosted open-source app should not require every installer to buy one. Other open-source Livewire libraries exist but would impose their own look and add a dependency to track.

## Decision
Build our own components as anonymous Blade components, using Tailwind CSS 4 and Alpine.js. No third-party UI component library.

## Consequences
- Complete control over look and behaviour; nothing to license or outgrow.
- We write and maintain every component, and must handle accessibility ourselves.
- Every component is documented in the learn-to-code docs, which supports the learning goal.
