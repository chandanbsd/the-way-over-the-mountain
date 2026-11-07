# 0013. Intervention Image with the GD driver for photo resizing

- **Status:** Accepted
- **Date:** 2026-11-07

## Context
Profile photos are resized on upload (longest side 800 px) and re-encoded as JPEG, which also drops embedded metadata such as GPS location. We need an image library that is free, widely used with Laravel, and runs inside the single Docker container with no extra service.

## Decision
Use `intervention/image` (version 4) with its **GD** driver. GD is a PHP extension bundled with the official PHP images, so no system library such as ImageMagick is needed. The wrapper is one class, `App\Actions\StoreProfilePhoto`.

## Consequences
- Resizing and metadata stripping need no external service or system package beyond the PHP `gd` extension (the Dockerfile and CI enable it).
- Only `StoreProfilePhoto` touches the library, so swapping it later changes one file.
- GD handles JPEG, PNG and WebP, the three formats registration accepts.
- Very large images use memory proportional to their pixel count; the 5 MB upload limit keeps that bounded.
