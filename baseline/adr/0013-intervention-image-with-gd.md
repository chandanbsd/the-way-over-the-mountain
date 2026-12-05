# 0013. Intervention Image with the GD driver for photo resizing

## Decision
Use `intervention/image` (v4) with the PHP `gd` driver inside `App\Actions\StoreProfilePhoto` to orient, resize (longest side 800 px), re-encode as JPEG (stripping EXIF/GPS metadata), and store uploaded profile photos.

## Why
GD is bundled with PHP inside the single container, handles JPEG/PNG/WebP with no extra system binaries like ImageMagick, and isolating the library behind one action class makes replacement trivial.
