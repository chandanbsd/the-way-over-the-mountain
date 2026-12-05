# 0005. Business rules live in actions and policies

## Decision
Keep all business rules in action classes (`app/Actions/`, one class per operation) and authorization policies (`app/Policies/`), and authorize the actor inside each action rather than placing rules in Livewire components, controllers, routes, or Blade views.

## Why
Separating domain rules from Livewire keeps authorization consistent across callers, avoids mixing logic into templates, and allows a future JSON API to reuse the same actions and policies.
