# Collection

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Schema\Collection</span>
  <span class="doc-kind-pill">Schema DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="collections.md">Collections</a> guide.</p>
</div>

Models a Typesense collection schema (`name`, `fields`, `default_sorting_field`, `enable_nested_fields`). Renders itself directly to the create-collection API payload via `toArray()`.

## `__construct`

Creates and validates the collection schema. Delegates field list and default sorting field checks to `TypesenseSchemaValidator` (throws `\InvalidArgumentException` on invalid fields or an invalid default sorting field).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$name` | `string` | *required* | Collection name (trimmed) |
| `$fields` | `array<Field>` | `[]` | Declared `Field` objects |
| `$default_sorting_field` | `?string` | `null` | Numeric, non-optional, indexed field for default order |
| `$enable_nested_fields` | `?bool` | `null` | Enable indexing of `object` / `object[]` fields |

## `getName` & `setName`

Gets or sets the collection name (`setName` trims whitespace and returns `$this`).

## `getFields` & `setFields`

Gets the normalized `list<Field>`, or replaces it after running `TypesenseSchemaValidator::validateFields()`. If `default_sorting_field` is already set, it is **re-validated** against the new field list so it cannot point at a removed field.

## `getDefaultSortingField` & `setDefaultSortingField`

Gets or sets the `default_sorting_field`. Empty/whitespace-only strings are normalized to `null` (omitting the key). Non-empty values are validated via `TypesenseSchemaValidator::validateDefaultSortingField()` (must exist, be `int32`/`int64`/`float`, non-optional, and indexed).

## `getEnableNestedFields` & `setEnableNestedFields`

Gets or sets `?bool` controlling whether `object` and `object[]` fields are indexed. Passing `null` omits the flag from `toArray()`.

## `toArray`

Renders the create-collection payload, calling `Field::toArray()` on each field. Omits `default_sorting_field` and `enable_nested_fields` when `null`.

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$name`, `array<Field>` `$fields = []`, `?string` `$default_sorting_field = null`, `?bool` `$enable_nested_fields = null` | `void` |
| `getName` | — | `string` |
| `setName` | `string` `$name` | `self` |
| `getFields` | — | `list<Field>` |
| `setFields` | `array<Field>` `$fields` | `self` |
| `getDefaultSortingField` | — | `?string` |
| `setDefaultSortingField` | `?string` `$default_sorting_field` | `self` |
| `getEnableNestedFields` | — | `?bool` |
| `setEnableNestedFields` | `?bool` `$enable_nested_fields` | `self` |
| `toArray` | — | `array<string, mixed>` |
