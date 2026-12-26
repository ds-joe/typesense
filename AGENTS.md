# AGENTS.md

Scope: rules for anyone (human-assisted or automated) working on the `Yb\Typesense` PHP 8.4 package. Detailed guidance lives in `.agents/skills/` - read the matching skill before starting work in that area.

## Mandatory

- **Code and docs ship together.** Any public API or default-value change (class, method, enum case, exception, signature, default) must update `README.md` and the matching guide in `docs/` in the same change. Stale docs make the change incomplete.

## Project layout

- PSR-4: `Yb\Typesense\` -> `src/`; `Yb\Typesense\Tests\` -> `tests/`.
- `src/Data/` (`Query/`, `Schema/`, `Connection/`) - value objects and DTOs only.
- `src/Repositories/` - the only layer that calls Typesense endpoints.
- `src/Transformers/` - typed objects -> Typesense parameter arrays.
- `src/Validators/` - assertion-only validators.
- `src/Enums/` - domain-mirrored enums; `src/Exceptions/<Domain>/` - domain exceptions.
- `docs/` - tracked documentation; `config/` - local-only credentials, never tracked.

## Always-on guardrails

- PHP 8.4. Keep `declare(strict_types=1)` where present, strict parameter/return types and explicit visibility.
- DTOs hold state only; validation lives in validators; repositories are the only layer calling Typesense.
- Validators assert only: return `void` and throw the domain exception.
- Use `#` for inline comments inside methods - never `//`.
- Keep changes focused; do not rename or reformat unrelated code.
- Never commit secrets, `config/`, or local scratch files (`_test.php`, `.ua/`, `vendor/`, `.phpunit.cache`).
- Never rewrite Git history or force-push without an explicit request.

## Quick verification

- `php -l` on every changed PHP file.
- `composer test` (PHPUnit; the suite is currently empty) and `composer cs-fix` (PHP-CS-Fixer) - both are defined in `composer.json`.
- Docs build: `composer docs:api` regenerates the PHP reference and `composer docs:build` renders the Markdown guides to HTML under `build/docs`. `docs/` and `README.md` remain the editable source.

## Skills

Read the matching skill file before starting work in that area.

| Skill | Load when... |
|---|---|
| [`.agents/skills/typesense-architecture/SKILL.md`](.agents/skills/typesense-architecture/SKILL.md) | Adding, modifying or refactoring PHP under `src/`. |
| [`.agents/skills/phpdoc-and-docs-sync/SKILL.md`](.agents/skills/phpdoc-and-docs-sync/SKILL.md) | Changing a public class/method/enum/exception/default, or editing PHPDoc, `README.md` or `docs/`. |
| [`.agents/skills/verification-and-testing/SKILL.md`](.agents/skills/verification-and-testing/SKILL.md) | Finishing code changes, adding tests, or testing Typesense-dependent behavior. |
| [`.agents/skills/git-and-secrets-hygiene/SKILL.md`](.agents/skills/git-and-secrets-hygiene/SKILL.md) | Staging/committing, handling `config/` or env values, editing `.gitignore`, or working near scratch files. |
