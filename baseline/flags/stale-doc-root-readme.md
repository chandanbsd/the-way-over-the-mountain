# Root README cites missing docs/superpowers/specs/ and deleted test suite
kind: stale-doc
about: README.md

`README.md` points to `docs/superpowers/specs/` (which does not exist in this repository) and instructs running `php artisan test` before every commit, which fails because the `tests/` directory is absent at this tip.
Update `README.md` to drop broken `docs/superpowers/specs/` links and align the test instructions with the current repository state.
