# TypesenseSchemaValidator

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Validators\TypesenseSchemaValidator</span>
  <span class="doc-kind-pill">Static Validator</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="validation-and-transformation.md">Validation & Transformation</a> guide.</p>
</div>

Static assertion-only validator for collection schema values. Every method returns `void` on valid input and throws `\InvalidArgumentException` on failure.

## `validateFields`

Ensures every item in `$fields` is a `Field` instance.

## `validateListPagination`

Ensures `$offset >= 0` and `$limit` is `null` or `>= 0` (used by `TypesenseCollectionRepository::list()`).

## `validateDefaultSortingField`

Ensures the named field is declared in `$fields`, is numeric (`INT32`, `INT64`, or `FLOAT`), is **not** optional, and is indexed.

## Method Reference

| Method *(all static)* | Parameters | Return Type |
|---|---|---|
| `validateFields` | `array<array-key, mixed>` `$fields` | `void` |
| `validateListPagination` | `int` `$offset`, `?int` `$limit` | `void` |
| `validateDefaultSortingField` | `array<array-key, Field>` `$fields`, `string` `$name` | `void` |
