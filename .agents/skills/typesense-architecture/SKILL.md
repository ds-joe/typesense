---
name: typesense-architecture
description: Load when adding, modifying or refactoring PHP code under src/ (Data, Repositories, Transformers, Validators, Enums, Exceptions). Defines layer boundaries, the master/sub-object pattern, and the validator and exception contracts.
---

# Typesense architecture

## Layer boundaries

Keep each class in its layer; never move a responsibility across them.

- `src/Data/` (`Query/`, `Schema/`, `Connection/`) - value objects and DTOs only. They store state and may render themselves (`toArray()`); they never validate. Validation happens in `src/Validators/` when the object is consumed.
- `src/Repositories/` - the only layer allowed to call Typesense endpoints. Never put validation logic here; delegate to validators and let domain exceptions bubble.
- `src/Transformers/` - renders typed objects into Typesense parameter arrays (for example `TypesenseQueryTransformer::toSearchParams()`).
- `src/Validators/` - assertion-only validators. The master is `TypesenseValidator`; it composes `TypesenseQueryValidator` and `TypesenseSchemaValidator`.
- `src/Enums/` - domain-mirrored enums (`Query/`, `Schema/`, `Document/`).
- `src/Exceptions/<Domain>/` - domain exceptions. Current domains: `Query/`, `Schema/`, `Document/`.

## Master/sub-object pattern

Master classes hold optional sub-objects and expose them lazily:

- `TypesenseRepository::collection()` / `document()`
- `TypesenseTransformer::query()`
- `TypesenseValidator::query()` / `schema()`
- `Typesense::validator()` / `transformer()` / `repository()`

Each is `private ?SubObject $x = null;` plus `setX(SubObject $x): self` and `x(): SubObject { return $this->x ??= new SubObject(...); }`. Pass the shared dependency (usually `Connection`) into the lazy constructor.

## Validator contract

- Assert only: return `void`, throw the domain exception on invalid input.
- Prefer `public static` methods for reusable assertions (see `TypesenseQueryValidator`).
- Never return the validated value; callers read it themselves after validation.

## Exception contract

- Throw the domain exception for the area: `Yb\Typesense\Exceptions\Query\QueryProcessingException`, `...\Schema\TypesenseCollectionNotFoundException`, `...\Schema\TypesenseCollectionAlreadyExistsException`, `...\Document\TypesenseDocumentNotFoundException`.
- When a matching `typesense-php` exception exists, extend it (`ObjectNotFound`, `ObjectAlreadyExists`).
- Extend `InvalidArgumentException` when the error is invalid input and no vendor exception fits.

## PHP 8.4 conventions

- Keep `declare(strict_types=1);` where the file already has it.
- Keep strict parameter/return types and explicit visibility modifiers.
- Use `#` for inline comments inside methods - never `//`.

## Scope discipline

- Keep methods focused on one job.
- Do not rename, reformat or "clean up" unrelated code in the same change.
