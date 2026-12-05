# 0007. Email login with Fortify, no starter kit

## Decision
Start from a plain Laravel install without a starter kit, use Laravel Fortify for email-and-password authentication, password resets, and email verification, and build custom screens matching the design language.

## Why
Starter kits bundle their own frontend libraries and UI components and omit custom registration requirements, while self-hosted groups should not depend on external OAuth providers.
