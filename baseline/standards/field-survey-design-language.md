# Follow the Field Survey design language for all UI and mail

## End result
Every screen, anonymous Blade component, and email template follows the "Field Survey" palette, typography, geometry, and copy voice defined in `resources/css/app.css`: flat paper surfaces with square corners (`--radius-*: initial`, avatars are the only circles), 1.5 px `ink` frames and 1 px `contour` dividers, hard offset shadows (`3px 3px 0 var(--color-ink)`) used only on primary buttons and modals (`4px 4px 0 ink`), `trail` crimson as the single action color (never multiple competing crimson actions), contrast-safe `olive-text` (`#5f6638`) and `water-text` (`#3a6a8e`) for text, WCAG AA compliance where color never conveys meaning alone, locally bundled fonts (`Archivo Variable` at width 125 for Display, `EB Garamond` for Reading, `Barlow Condensed` for Data) with zero third-party network requests, `prefers-reduced-motion` respected, and domain vocabulary ("hike", "group", "organizer", "member", and **Deleted User** for blocked/deleted people).

## Snippets
```css
/* resources/css/app.css */
@theme {
    --color-paper: #f3eee1;
    --color-vellum: #fbf8ef;
    --color-paper-deep: #eae3d0;
    --color-ink: #3a3026;
    --color-ink-soft: #6b5e4e;
    --color-contour: #b08860;
    --color-trail: #b5294f;
    --color-water: #4a7fa6;
    --color-water-text: #3a6a8e;
    --color-olive: #7c8450;
    --color-olive-text: #5f6638;
    --color-moss: #b7c190;
    --color-woodland: #d5e3c8;
    --color-sand: #e2d5b4;
    --color-mist: #dde5e9;

    --font-display: 'Archivo Variable', sans-serif;
    --font-reading: 'EB Garamond', Georgia, serif;
    --font-data: 'Barlow Condensed', sans-serif;
    --shadow-stamp: 3px 3px 0 var(--color-ink);
    --radius-*: initial;
}
```

Component primitives in `resources/views/components/` (previewable locally at `/design`):
- `<x-button variant="primary|ghost|destructive" :href>`
- `<x-badge tone="sand|woodland">`
- `<x-card>` (`eyebrow`, `title`, `subtitle`, `legend` slots)
- `<x-legend heading="...">`
- `<x-stones :taken :total>` (filled `ink` stones vs open `moss` stones)
- `<x-avatar :src :name :user size="sm|md|lg">` (circle with `mist` fallback)
- `<x-input :name :label :type :hint>` and `<x-file-input :name :label :accept :hint>`
- `<x-banner tone="unverified|pending|rejected|blocked">`
- `<x-tabs>` / `<x-tabs.item :href :active>`
- `<x-modal :name :title>` (optional `actions` slot; `$dispatch('open-modal', 'name')`)
- `<x-contours>` (`aria-hidden` background contours)
- `<x-site-header>` and `<x-toast>` (`toast` event `{ message, tone }`)

## Exceptions
None.
