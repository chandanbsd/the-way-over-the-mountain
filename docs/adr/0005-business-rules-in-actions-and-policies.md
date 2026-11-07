# 0005. Business rules live in actions and policies

- **Status:** Accepted
- **Date:** 2026-11-06

## Context
Livewire components mix presentation and logic easily. A mobile API may follow later, and rules such as who can approve a member or block someone must behave identically everywhere.

## Decision
Rules live in two places only: **action classes** (one class per operation, for example `ApproveMember`) and **policies** (who may do what). Livewire components, controllers and views call them and contain no rules of their own.

## Consequences
- A future JSON API reuses the same actions and policies without duplicating rules.
- Rules are easy to unit test without a browser.
- A little more ceremony for simple operations.
