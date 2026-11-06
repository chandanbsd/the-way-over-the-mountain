# Documentation

| Folder | What it is |
|---|---|
| [`architecture.md`](architecture.md) | The living architecture: how the system is built right now, with diagrams |
| [`adr/`](adr/README.md) | Architecture decision records: why each decision was made |
| [`design/`](design/README.md) | The design language every screen follows |
| `learn/` | The zero-to-hero course on PHP, Laravel, Livewire, SQLite and Tailwind. Chapters arrive with the code they teach. |
| [`superpowers/specs/`](superpowers/specs/) | Written designs for the project and its features |

## Rules

- Every pull request that changes code updates the docs it affects in the same pull request.
- `architecture.md` always shows the current state, never a change history.
- Decision records are append-only. Supersede, don't rewrite.
- Overlap between the learn-to-code docs, the architecture doc and the records is fine.
