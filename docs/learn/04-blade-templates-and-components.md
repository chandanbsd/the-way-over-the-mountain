# 04. Blade templates and components

**Blade** is Laravel's template language: HTML with a few extras. Files end in `.blade.php` and live in `resources/views/`.

```mermaid
flowchart LR
    DATA["data from PHP"] --> BLADE["Blade template"] --> HTML["plain HTML sent to the browser"]
```

## Output

```blade
<h1>{{ $title }}</h1>        {{-- escaped: safe against injected HTML --}}
{!! $trustedHtml !!}          {{-- raw: only for HTML you made yourself --}}
{{-- a Blade comment, never sent to the browser --}}
```

`{{ }}` escapes anything dangerous, so a member who names themselves `<script>` just sees text. Use `{!! !!}` almost never.

## Directives

Lines beginning with `@` are Blade directives:

```blade
@if ($hikes->isEmpty())
    <p>No hikes yet.</p>
@else
    @foreach ($hikes as $hike)
        <p>{{ $hike->title }}</p>
    @endforeach
@endif

@auth Signed in @endauth
@guest Please log in @endguest
```

## Components

A component is a reusable piece of template. An **anonymous component** is just a file under `resources/views/components/`:

```
resources/views/components/button.blade.php   →   <x-button>
resources/views/components/layouts/app.blade.php   →   <x-layouts.app>
```

The name comes from the path: `x-` plus the folder and file names joined with dots.

### Props and slots

```blade
{{-- resources/views/components/greeting.blade.php --}}
@props(['name', 'tone' => 'warm'])

<p class="greeting-{{ $tone }}">Hello, {{ $name }}.</p>
```

```blade
<x-greeting name="Maya" />
<x-greeting name="Maya" tone="calm" />
```

`@props` declares the inputs and their defaults. Anything inside the tags goes to `{{ $slot }}`:

```blade
<x-card>This text becomes $slot.</x-card>
```

```mermaid
flowchart TD
    PAGE["page: &lt;x-layouts.app title='About'&gt; ... &lt;/x-layouts.app&gt;"] --> LAYOUT["layouts/app.blade.php"]
    LAYOUT --> HEAD["&lt;head&gt; with the title and Vite assets"]
    LAYOUT --> BODY["&lt;body&gt; with {{ $slot }} = the page content"]
```

## Our layout

`resources/views/components/layouts/app.blade.php` wraps every page. It sets the language, the title (`About · The Way Over The Mountain`), loads the compiled CSS and JS with `@vite`, and gives the body the paper colour and reading font.

`@vite([...])` writes the right `<link>` and `<script>` tags for the files `npm run build` produced.

## Testing a template

```php
it('renders the title with the app name', function () {
    $this->blade('<x-layouts.app title="About">x</x-layouts.app>')
        ->assertSee('About · The Way Over The Mountain', false);
});
```

`$this->blade()` renders a snippet of Blade in a test. The `false` tells `assertSee` not to escape what it looks for.

## Next

[05. Tailwind and design tokens](05-tailwind-and-design-tokens.md)
