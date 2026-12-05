# 0002. Laravel with Livewire for the interface

## Decision
Use Laravel 13 with Livewire 4 so screens are Livewire components (a PHP class plus a Blade view), using Alpine.js for small client-only interactions.

## Why
The maintainer is a solo developer new to PHP and Laravel, and the interface is mostly forms, lists, cards, and approval buttons, so staying in one server language without a JavaScript framework keeps the surface area small.
