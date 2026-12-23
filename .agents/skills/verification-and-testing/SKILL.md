---
name: verification-and-testing
description: Load before finishing code changes, when adding or updating tests, or when verifying behavior that depends on Typesense server semantics.
---

# Verification and testing

## Always run

1. `php -l <file>` on every changed PHP file.
2. `composer test` - defined in `composer.json` as `phpunit`. The suite is currently empty, so PHPUnit prints "No tests executed" and exits non-zero (`failOnEmptyTestSuite` is enabled); that is expected until tests are added.
3. `composer cs-fix` - defined in `composer.json` as `php-cs-fixer fix`. Run it when you want to apply formatting; its finder currently covers `src/` and `tests/`.

## Test rules (apply when a suite exists)

- Add tests for new behavior.
- Never weaken, skip, delete or invert an existing assertion just to make a suite pass.
- Keep tests in `tests/` under the `Yb\Typesense\Tests\` namespace.

## Live Typesense verification

When behavior depends on the Typesense server (schema acceptance, import actions, filter syntax, sorting):

- Use a dedicated throwaway collection name (for example `ua_check_` plus a random suffix).
- Never create, modify or delete existing collections or documents.
- Delete the throwaway collection afterwards - also when a step fails.
- A minimal schema with an indexed, numeric, non-optional `default_sorting_field` avoids unrelated schema errors.
