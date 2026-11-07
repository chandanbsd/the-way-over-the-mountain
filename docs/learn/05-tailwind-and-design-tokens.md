# 05. Tailwind and design tokens

**Tailwind CSS** styles a page with small single-purpose classes written directly in the HTML.

```html
<p class="text-ink bg-paper px-6 py-4">Hello</p>
```

| Class | Means |
|---|---|
| `text-ink` | text colour `ink` |
| `bg-paper` | background colour `paper` |
| `px-6` / `py-4` | horizontal / vertical padding (6 and 4 units of 4 px) |
| `md:px-10` | `px-10` from the `md` breakpoint (768 px) upward |
| `hover:bg-sand` | `bg-sand` while hovered |

Tailwind reads your templates, finds every class you used and writes **only those** into one CSS file. Nothing unused ships.

```mermaid
flowchart LR
    T["Blade templates<br/>class names"] --> TW["Tailwind (via Vite)"]
    C["resources/css/app.css<br/>design tokens"] --> TW
    TW --> OUT["public/build/assets/app-xxxx.css"]
```

## Tokens: names for decisions

A design token is a named value, such as the exact crimson of the trail. We define each once in `resources/css/app.css`, inside `@theme`:

```css
@theme {
    --color-trail: #b5294f;
    --font-data: 'Barlow Condensed', sans-serif;
    --shadow-stamp: 3px 3px 0 var(--color-ink);
}
```

Tailwind turns every token into classes by its prefix:

| Token | Classes you get |
|---|---|
| `--color-trail` | `bg-trail`, `text-trail`, `border-trail` ... |
| `--font-data` | `font-data` |
| `--shadow-stamp` | `shadow-stamp` |

So changing a colour means changing one line, and every screen follows. The full list and what each is *for* lives in [`docs/design/README.md`](../design/README.md); a test (`tests/Unit/DesignTokensTest.php`) fails if one goes missing.

### No rounded corners

`--radius-*: initial;` removes all of Tailwind's rounding tokens, so `rounded-lg` simply does not exist here. The design is square; the avatar's circle uses `rounded-full`, which we allow explicitly later.

## Fonts

Three typefaces, installed from npm and imported at the top of `app.css`:

| Class | Font | For |
|---|---|---|
| `font-display` | Archivo, width 125 | the group name and big moments |
| `font-reading` | EB Garamond | all body text |
| `font-data` | Barlow Condensed | labels, buttons, tabs, dates |

They are bundled into `public/build`, so visitors' browsers never contact a third party.

## Respecting motion settings

`app.css` also turns animations off for people whose system asks for reduced motion (`prefers-reduced-motion`).

## Building

```bash
npm run build   # one-off build into public/build
npm run dev     # rebuilds as you edit (needs to keep running)
```

## Next

Chapter 06 builds our first components with these tokens.
