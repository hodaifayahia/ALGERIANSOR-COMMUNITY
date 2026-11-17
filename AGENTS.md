# Agent instructions

All agent instructions for this repository live in [CLAUDE.md](CLAUDE.md) (Laravel Boost guidelines + ASR project rules).
Read it first, then the phase contract in `docs/architecture/` for the phase you are working on.

- Development guide (commands, conventions, tests, translation workflow, module checklist): [docs/development.md](docs/development.md)
- Decisions and deviations: [docs/decisions.md](docs/decisions.md) · package compatibility: [docs/stack-compatibility.md](docs/stack-compatibility.md)

Toolchain note: PHP, Composer and Node are already installed in user space (`~/.local/share/asr-toolchain`). Do not run the
php.new installer and do not modify shell startup files; use `bash scripts/run <command>` or `source scripts/toolchain-env.sh`.
Never run `scripts/setup-wsl.sh` yourself: it needs sudo and is meant for the user.

Institutions (since Phase 2, ADR-041): data is isolated per institution by a global scope. Before touching a model,
query, validation rule, bulk action, job or public route, follow the institution checklist in
[docs/development.md](docs/development.md) §7 (item 9) and keep `tests/Feature/Admin/Isolation` and
`tests/Feature/Isolation` green. Changes are logged in [CHANGELOG.md](CHANGELOG.md) at each phase gate.

Public site (since Phase 3, ADR-048 to ADR-065): never type a company or university fact (use the company profile
settings and the primary institution; placeholders are `[TO FILL: …]`); demo content comes only from
`database/data/showcase` behind `PublicSiteMode::showcaseEnabled()`; every cached or public computation runs inside
`CurrentInstitution::runUnrestricted()` (rule R1, `tests/Feature/Integration/PublicSite/IsolationTest.php`); admin URLs go
through `SafeUrl` and Markdown through `SafeMarkdown`; no third-party request before a click. A new section type is a
presenter, a section form and a Vue component found by name (ADR-049).

Quality gates: `tests/Feature/I18n` checks translation parity (ar/fr/en), Arabic script coverage and physical-direction
Tailwind classes (RTL-first). Run `bash scripts/run php artisan test --compact tests/Feature/I18n tests/Unit/I18n` after
touching translations or templates. Format PHP with `vendor/bin/pint --format agent <your paths>` (not `--dirty` while other
agents' changes are uncommitted).
