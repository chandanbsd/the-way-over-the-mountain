# 06. Building UI components

Chapter 04 introduced anonymous Blade components. Here we build the real set from the design language: button, badge, card, legend, stones and avatar.

## Anatomy of a component

```blade
{{-- resources/views/components/badge.blade.php --}}
@props(['tone' => 'sand'])

@php
    $tones = ['sand' => 'bg-sand', 'woodland' => 'bg-woodland'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-block border border-ink ... '.($tones[$tone] ?? $tones['sand'])]) }}>{{ $slot }}</span>
```

```mermaid
flowchart LR
    USE["&lt;x-badge tone='woodland' class='ml-2'&gt;Open&lt;/x-badge&gt;"] --> P["@props: tone"]
    USE --> A["$attributes: everything else (class='ml-2')"]
    USE --> S["$slot: Open"]
    P --> OUT["&lt;span class='... bg-woodland ml-2'&gt;Open&lt;/span&gt;"]
    A --> OUT
    S --> OUT
```

- **Props** (`@props`) are the inputs the component understands.
- **`$attributes`** holds every other attribute the caller wrote. `->merge(['class' => ...])` adds the component's own classes to the caller's, so `class="ml-2"` still works.
- **Slots**: the default `{{ $slot }}` is whatever sits between the tags. **Named slots** (`<x-slot:title>`) let a component have several holes, as the card does.
- **`@php ... @endphp`** holds small presentation decisions, such as choosing classes for a variant. It never holds business rules.

## Variants without chaos

The button picks its look from a lookup table instead of a long chain of `if`s:

```php
$variants = [
    'primary' => 'bg-trail ...',
    'ghost' => 'bg-transparent ...',
    'destructive' => 'bg-transparent text-trail',
];
$classes = $base.' '.($variants[$variant] ?? $variants['primary']);
```

`??` means "use the right side if the left is missing", so an unknown variant falls back to primary.

A button with an `href` renders as `<a>`, without one as `<button>`. Both look identical but are different elements: links go places, buttons do things.

## The components

| Component | Props | Notes |
|---|---|---|
| `<x-button>` | `variant` primary, ghost, destructive; `href` | Primary has the hard shadow and "presses in" when active |
| `<x-badge>` | `tone` sand, woodland | |
| `<x-card>` | slots `eyebrow`, `title`, `subtitle`, `legend`; default slot is the body | |
| `<x-legend>` | `heading` | The small framed facts box |
| `<x-stones>` | `taken`, `total` | Counts with shapes; has an `aria-label` for screen readers |
| `<x-avatar>` | `src`, `name`, `size` sm, md, lg | Circle with `mist` fallback showing initials |

## Accessibility basics

- **Colour never carries meaning alone.** Stones have an accessible text label (`"5 of 8 taken"`) and the decorative shapes are hidden from screen readers with `aria-hidden`.
- **Images need `alt` text.** The avatar uses the person's name.
- **A visible focus ring** (3 px `water`, offset 2 px) is set once in `app.css` for every focusable element.
- Use real `<button>` and `<a>` elements, so keyboards and screen readers work with no extra effort.

## The design gallery

`/design` lists every component in every state. It is the visual review surface: change a component, reload, compare with `docs/design/README.md`. It only exists locally:

```php
Route::get('/design', function () {
    abort_unless(app()->environment('local'), 404);

    return view('design');
});
```

`abort_unless(condition, 404)` stops the request with a "not found" page when the condition is false. In production the page simply does not exist.

## Testing components

```php
it('renders a link when href is given', function () {
    $this->blade('<x-button href="/x">Go</x-button>')
        ->assertSee('href="/x"', false)
        ->assertDontSee('<button', false);
});
```

Tests render a snippet and check the HTML. Prefer asserting on meaning (an `href`, an `aria-label`) over exact class names.

## Next

Chapter 07 adds forms, banners, tabs, modals and toasts, and brings in Alpine.js.
