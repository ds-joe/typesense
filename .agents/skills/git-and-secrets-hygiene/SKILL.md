---
name: git-and-secrets-hygiene
description: Load when staging or committing changes, handling config/ or environment values, editing .gitignore, or working near local scratch files.
---

# Git and secrets hygiene

## Secrets

- Never commit credentials, API keys, tokens or private hosts.
- Use placeholders (`YOUR_API_KEY`, `localhost`) in examples, docs and PHPDoc.
- `config/` is local-only and must stay git-ignored (`/config/` is in `.gitignore`). Keep local files intact - untrack them, never delete them.

## Local files

Keep these untracked:

- `_test.php` - local scratch script (git-ignored)
- `.ua/` - not currently in `.gitignore`; verify with `git status` if it reappears
- `vendor/` and `.phpunit.cache` - git-ignored

## Commits

- Keep each commit focused and descriptive.
- Exclude generated, local-only and unrelated files.
- Never rewrite history or force-push without an explicit request.

## Pre-commit check

1. `git status` - only intended files are staged.
2. `git diff --staged` - review the actual diff.
3. Secrets/local-files scan - no keys, no `config/`, no scratch files.
4. Docs sync - if the public API or a default changed, `README.md`/`docs/` were updated in the same commit.
