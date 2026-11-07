# Design language: "The field survey"

This folder is the single source of truth for how The Way Over The Mountain looks and feels. Every screen, component and email must follow it. Human contributors and coding agents should read this before touching any UI.

**Status:** approved 2026-11-06. The tokens are implemented in `resources/css/app.css`; this document stays the reference, and a test fails if a token is missing there. Archivo is installed as the variable font family `Archivo Variable` (width axis set to 125 by `font-display`).

## 1. The idea

A hiker's field notebook crossed with a survey map. Warm paper, ink-brown linework, one crimson trail. It blends three references:

| Reference | What we take from it |
|---|---|
| **Cairn illustration** | Flat, angular stone shapes. Extended, heavy uppercase display type. Dot-separated uppercase labels such as `HARD · 11 MI`. |
| **Field-guide plate** | A serif for reading. Plate-style captions (`PLATE XIV`). Small caps for field notes. Italic coloured subtitles. Thin ink illustration with numbered callouts. |
| **Quadrangle map** | Warm paper. Ruled frames. Legend boxes and scale bars. Condensed, letter-spaced uppercase labels. A crimson dashed trail line. Contour lines. |

Mood: calm, handmade, trustworthy, outdoorsy. Never corporate, never glossy.

## 2. Principles

1. **Paper, not glass.** Flat surfaces, hard lines, no blur, no gradients, no soft shadows.
2. **One trail.** Crimson is the single action colour. If everything is crimson, nothing is.
3. **Ink does the structure.** Frames, rules and text are ink or contour brown, never grey.
4. **Three voices.** Display, serif and condensed each have one job (section 4). Do not mix their jobs.
5. **Small motifs, used with meaning.** Stones count things. Contours decorate backgrounds. Dashed trails mark where you are.
6. **Readable first.** Text meets WCAG AA contrast. Decoration never carries information alone.

## 3. Colour tokens

Fill and line colours:

| Token | Hex | Job |
|---|---|---|
| `paper` | `#F3EEE1` | Page background |
| `vellum` | `#FBF8EF` | Cards and raised surfaces |
| `paper-deep` | `#EAE3D0` | Subtle bands, table stripes |
| `ink` | `#3A3026` | Text, frames, shadows |
| `ink-soft` | `#6B5E4E` | Secondary text |
| `contour` | `#B08860` | Rules, borders, dividers |
| `trail` | `#B5294F` | **The action colour:** primary buttons, active tab marker, destructive text |
| `water` | `#4A7FA6` | Lines and fills tied to places or water |
| `olive` | `#7C8450` | Decorative olive fills and lines |
| `moss` | `#B7C190` | Open or free (spots, availability) |
| `woodland` | `#D5E3C8` | Success tint |
| `sand` | `#E2D5B4` | Notices, pending status |
| `mist` | `#DDE5E9` | Photo placeholders and cool tints |

Text-safe variants. The base `olive` and `water` do not reach 4.5:1 contrast on `paper` at small sizes, so **use these when the colour is used for text**:

| Token | Hex | Contrast on `paper` | Use |
|---|---|---|---|
| `olive-text` | `#5F6638` | about 5.3 : 1 | Eyebrow labels, captions |
| `water-text` | `#3A6A8E` | about 5.0 : 1 | Place names, links |

(Contrast figures are hand-calculated estimates. Re-check with a contrast tool when the tokens are implemented.)

Rules:
- Text on `paper` or `vellum` is `ink` or `ink-soft`. Text on `trail` is `#FFF8EF`.
- Never use colour alone to convey state. Pair it with a word or a shape.
- Do not introduce new colours without updating this file and adding an ADR.

## 4. Typography

Three families, all open-licence and **bundled locally** so a self-hosted install makes no third-party requests.

| Voice | Family | Used for | Style |
|---|---|---|---|
| **Display** | Archivo, width 125, weight 900 | Group name, hero moments, empty states | Uppercase, tight leading (0.95), used sparingly |
| **Reading** | EB Garamond | Hike titles, names, descriptions, all long text | Regular 400 to 600; italic in `water-text` for place names; small caps for field notes |
| **Data** | Barlow Condensed | Tabs, buttons, dates, counts, captions, form labels | Uppercase, 500 to 600, letter-spacing 0.12 to 0.16em |

Scale (starting point; tune when implemented):

| Role | Family | Size |
|---|---|---|
| Hero | Display | 44 to 56 px |
| Page title | Reading | 36 px |
| Card title | Reading | 28 to 30 px |
| Body | Reading | 17 to 19 px, line-height 1.5 |
| Label / eyebrow | Data | 13 px |
| Button / tab | Data | 15 px |

## 5. Shape, line and elevation

- **Radius:** none. Corners are square. Avatars are the only circles.
- **Borders:** 1.5 px `ink` for frames and cards; 1 px `contour` for rules and dividers.
- **Elevation:** a hard offset shadow, never a blur: `3px 3px 0 ink`. Use it only on buttons and modals.
- **Spacing:** 4 px base unit. Cards pad 18 to 20 px; sections separate by 32 to 40 px.

## 6. Signature motifs

| Motif | Meaning | Where |
|---|---|---|
| **Stones** (small flat polygons) | Counting. Filled `ink` stones are taken, `moss` stones are open. Later: a member's hike count. | Hike spots, profile |
| **Contour lines** | Atmosphere | Page backgrounds, empty states, the About header |
| **Dashed trail** (`trail`, 3 px, dashed) | "You are here" | Active tab underline, progress, dividers |
| **Legend box** | Small facts about a thing | Hike cards (spots, status) |
| **Plate caption** | Numbering | `HIKE No. 14` eyebrow above hike titles |
| **Scale bar** | Decorative detail on framed maps | The Leaflet map frame (phase 2) |

Illustrations are flat, angular and drawn with ink lines. No photos are filtered or restyled; user photos appear as they are inside an ink frame.

## 7. Components

Every component below becomes an anonymous Blade component in `resources/views/components`. Props and states are specified so they are built consistently.

| Component | Spec |
|---|---|
| **Button, primary** | `trail` fill, `#FFF8EF` text, 1.5 px `ink` border, `3px 3px 0 ink` shadow, Data font 15 px uppercase, padding 10 × 20. Pressed: shadow removed and element shifts 3 px down-right. |
| **Button, ghost** | Transparent, `ink` text, same border, no shadow. |
| **Button, destructive** | Ghost style with `trail` text. Always opens a confirmation modal first. |
| **Tabs** | Data font uppercase. Active tab is `ink` text with a 3 px dashed `trail` underline; inactive is `ink-soft`. A 1 px `contour` rule runs under the row. |
| **Card** | `vellum` fill, 1.5 px `ink` border, no radius, 18 to 20 px padding. Eyebrow, title, subtitle, body, actions, then a legend box on the right. |
| **Legend box** | 1 px `ink` border, Data font 13 px uppercase, `olive-text` heading line. |
| **Status banner** | Full-width strip above the tabs. Pending: `sand` fill with `contour` border. Rejected or blocked: `paper-deep` fill with a `trail` border. Always includes words, never colour alone. |
| **Input** | Label above in Data font. Field has `vellum` fill and a 1.5 px `ink` border. Focus: 3 px `water` outline offset 2 px. Error: `trail` border plus a message in `trail` text. |
| **Avatar** | Circle, 1.5 px `ink` border, `mist` fallback. Unauthorised viewers see the fallback, never a broken image. |
| **Badge** | Data font 12 px uppercase, `ink` border, `sand` or `woodland` fill, no radius. |
| **Modal** | `vellum` panel, 1.5 px `ink` border, `4px 4px 0 ink` shadow, dimmed `ink` backdrop at 60%. |
| **Toast** | Small framed strip at the bottom edge, `woodland` for success, `sand` for notice. |

### Implemented components and their props

Preview them all at `/design` (local only).

| Component | Props and slots |
|---|---|
| `<x-button>` | `variant` primary \| ghost \| destructive; `href` (renders a link) |
| `<x-badge>` | `tone` sand \| woodland |
| `<x-card>` | slots `eyebrow`, `title`, `subtitle`, `legend`; default slot is the body |
| `<x-legend>` | `heading` |
| `<x-stones>` | `taken`, `total`; labelled for screen readers |
| `<x-avatar>` | `src` + `name`, or `user` (photo route, `Deleted User` placeholder for blocked and deleted people); `size` sm \| md \| lg; `mist` fallback with initials |
| `<x-input>` | `name`, `label`, `type`, `hint`; errors read from the validation bag; other attributes (`wire:model`) pass through |
| `<x-file-input>` | `name`, `label`, `accept`, `hint`; same error behaviour |
| `<x-banner>` | `tone` unverified \| pending \| rejected \| blocked; `role="status"` |
| `<x-tabs>` / `<x-tabs.item>` | item props `href`, `active` (sets `aria-current="page"`) |
| `<x-modal>` | `name`, `title`; optional `actions` slot; open with `$dispatch('open-modal', 'name')` |
| `<x-contours>` | decorative contour lines; always `aria-hidden`; size and position with classes |
| `<x-site-header>` | group name, status banner, tabs, account menu; included by `<x-layouts.app>` |
| `<x-toast>` | listens for a `toast` event with `{ message, tone }`; already in the layout |

## 8. Voice and copy

- Plain, warm and brief. Speak like a trail friend, not a product.
- Sentence case for sentences; uppercase only through the Data font's styling (never type capitals by hand).
- Use "hike", "group", "organizer", "member". Avoid "event", "user", "tenant".
- Deleted or blocked people appear as **Deleted User** everywhere.

## 9. Do and don't

| Do | Don't |
|---|---|
| Square corners and hard shadows | Rounded cards, soft glows, gradients |
| One crimson action per view | Several competing crimson buttons |
| Pair colour with words | Rely on colour alone |
| Use stones to count things | Use stones as pure decoration |
| Bundle fonts locally | Load fonts from a CDN |
| Keep motion minimal and short (under 150 ms) | Parallax, bouncing, large animations |
| Respect `prefers-reduced-motion` | Ignore it |

## 10. Tailwind 4 token reference

Reference. The implemented copy is in `resources/css/app.css`.

```css
@theme {
  --color-paper: #F3EEE1;
  --color-vellum: #FBF8EF;
  --color-paper-deep: #EAE3D0;
  --color-ink: #3A3026;
  --color-ink-soft: #6B5E4E;
  --color-contour: #B08860;
  --color-trail: #B5294F;
  --color-water: #4A7FA6;
  --color-water-text: #3A6A8E;
  --color-olive: #7C8450;
  --color-olive-text: #5F6638;
  --color-moss: #B7C190;
  --color-woodland: #D5E3C8;
  --color-sand: #E2D5B4;
  --color-mist: #DDE5E9;

  --font-display: "Archivo", sans-serif;
  --font-reading: "EB Garamond", Georgia, serif;
  --font-data: "Barlow Condensed", sans-serif;

  --shadow-stamp: 3px 3px 0 var(--color-ink);
  --radius-*: initial; /* no radius tokens: corners are square */
}
```

## 11. Decisions that were my call (revisit freely)

- Destructive actions reuse `trail` as ghost-style text with a confirm modal, instead of introducing a second red.
- The cool `mist` blue from the cairn reference is only a muted tint, not a background.
- The darker `olive-text` and `water-text` variants exist for contrast, not aesthetics.
