# 07. Alpine.js essentials

**Alpine.js** adds small bits of behaviour to HTML with attributes: open a menu, show a modal, hide a toast. It runs in the browser, so use it only for things that need **no server**. Anything that must read or change data is a Livewire action (chapter 17).

Livewire ships with Alpine and loads it for us through `@livewireScripts` in our layout, so there is nothing to install.

```mermaid
flowchart LR
    CLICK["user clicks"] --> ALPINE["Alpine changes a value in the browser"] --> DOM["page updates instantly"]
    CLICK2["user submits a form"] --> LW["Livewire sends a request to the server"] --> RULE["action + policy decide"] --> DOM2["page updates"]
```

## State: `x-data`

```html
<div x-data="{ open: false }">
    <button x-on:click="open = ! open">Menu</button>
    <ul x-show="open">...</ul>
</div>
```

- `x-data` creates a small piece of state for this element and everything inside it.
- `x-on:click` (or `@click`) runs code on an event.
- `x-show` shows or hides an element depending on a value.
- `x-text` fills an element's text; `:class` binds classes to a value.

## Flash of hidden content: `x-cloak`

Before Alpine starts, `x-show="open"` content would flash. `x-cloak` plus one CSS rule (in our `app.css`) hides it until Alpine is ready:

```css
[x-cloak] { display: none !important; }
```

## Listening for events from anywhere

Components talk to each other with browser events:

```html
<button x-on:click="$dispatch('open-modal', 'reject')">Reject</button>

<div x-data="{ open: false }" x-on:open-modal.window="if ($event.detail === 'reject') open = true">
```

- `$dispatch(name, detail)` sends a custom event.
- `.window` listens on the whole page, so the sender and receiver can be far apart.
- `$event.detail` is the data sent.

## Our modal

`<x-modal name="reject" title="...">` listens for `open-modal` with its own name:

1. **Opens** when the event's detail equals its `name`.
2. **Closes** on Escape (`x-on:keydown.escape.window`), on a click on the dimmed backdrop, or on Cancel.
3. **Traps focus** with `x-trap.noscroll="open"` so Tab stays inside the dialog and the page behind does not scroll. Alpine's focus plugin ships with Livewire.
4. Declares `role="dialog"` and `aria-modal="true"`, and labels itself from its title with `aria-labelledby`.

## Our toast

`<x-toast />` is in the layout. Anything can show a message:

```html
<button x-on:click="$dispatch('toast', { message: 'Saved', tone: 'success' })">Save</button>
```

From a Livewire component (PHP) the same thing is `$this->dispatch('toast', message: 'Saved', tone: 'success');`. The toast hides itself after four seconds and has `role="status"` so screen readers announce it politely.

## Forms and errors

`<x-input>` and `<x-file-input>` wire up accessibility for you:

| Situation | What the component adds |
|---|---|
| Always | `<label for>` matching the field's `id` |
| A hint is given | a paragraph linked with `aria-describedby` |
| Validation failed | `aria-invalid="true"`, a `trail` border, the message linked with `aria-describedby` |

`wire:model="form.email"` and any other attribute pass straight through to the `<input>`, because the component merges `$attributes`.

## Banner and tabs

- `<x-banner tone="pending">` has `role="status"`, always holds visible words, and uses fill plus border (never colour alone).
- `<x-tabs>` with `<x-tabs.item href="..." :active="true">` marks the current page with `aria-current="page"` and the dashed crimson underline.

## Try it

Run `php artisan serve`, open `/design`, then use only the keyboard: Tab through everything, open the modal, press Escape.

## Next

Stack B (chapter 08) starts on the database.
