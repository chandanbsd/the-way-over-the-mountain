# Inferred reason in course chapter 04 (private, no-store photo caching header)
kind: inferred-reason
about: baseline/docs/course/04-serve-private-profile-photos.md

The chapter marks one inferred reason: why `app/Http/Controllers/ProfilePhotoController.php` attaches `Cache-Control: private, no-store` to both served portraits and the placeholder SVG (inferred from the dynamic revocation requirement in `baseline/adr/0006-private-profile-photos.md`).
Confirm that rationale or add a comment beside `HEADERS` in `ProfilePhotoController`.
