# Use class-based Livewire components and anonymous Blade UI primitives

## End result
Interactive screens are class-based Livewire 4 components in `app/Livewire/` paired with Blade templates in `resources/views/livewire/`, extracting form state and validation rules into `Livewire\Form` classes in `app/Livewire/Forms/`. Reusable UI elements are built in-house as anonymous Blade components in `resources/views/components/` styled with Tailwind CSS 4 and Alpine.js, with no third-party UI component library.

## Snippets
```php
// app/Livewire/Pages/Register.php
#[Layout('components.layouts.app')]
#[Title('Register')]
class Register extends Component
{
    use MapsActionErrors;
    use WithFileUploads;

    public RegisterForm $form;
```

```blade
{{-- resources/views/components/button.blade.php --}}
@props(['variant' => 'primary', 'href' => null])
```

## Exceptions
- Fortify authentication views (`resources/views/auth/`) are plain Blade templates routed by Fortify rather than Livewire pages.
