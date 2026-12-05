# 0014. Our own registration page, and class-based Livewire components

## Decision
Disable Fortify registration and implement registration as a custom Livewire page calling `App\Actions\RegisterMember`, and write all Livewire components as class-based PHP components in `app/Livewire/` with `Livewire\Form` objects in `app/Livewire/Forms/` and Blade views in `resources/views/livewire/`.

## Why
Registration requires photo upload, age validation, and silent banned-email checks with reusable domain rules, and separating PHP classes from Blade views keeps components clear and easy to follow.
