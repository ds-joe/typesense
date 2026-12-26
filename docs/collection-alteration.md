# CollectionAlteration

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Schema\CollectionAlteration</span>
  <span class="doc-kind-pill">Immutable Schema Diff</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="collections.md">Collections</a> guide.</p>
</div>

Immutable schema diff between a live Typesense collection and a declared schema. Serializes into the strictly ordered `PATCH /collections/{name}` payload: `dropped` first, then `changed` (drop + re-add), then `added`. Unpatchable changes are kept in `$blocked`.

See the [PATCH ordering diagram](collections.md#altering-a-collection-patch) in the Collections guide.

## Public Readonly Properties

| Property | Type | Description |
|---|---|---|
| `$added` | `list<Field>` | New fields to add |
| `$changed` | `list<Field>` | Modified fields (dropped then re-added) |
| `$dropped` | `list<string>` | Field names to remove |
| `$blocked` | `list<string>` | Human-readable unpatchable differences |

## `__construct`

Validates and re-indexes every bucket, throwing `\InvalidArgumentException` on invalid types, blank names/reasons, duplicate field names, or a field appearing in more than one bucket.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$added` | `array<array-key, Field>` | `[]` | Fields to add |
| `$changed` | `array<array-key, Field>` | `[]` | Fields to drop and re-add |
| `$dropped` | `array<array-key, string>` | `[]` | Field names to drop |
| `$blocked` | `array<array-key, string>` | `[]` | Unpatchable differences |

## `isEmpty`

Returns `true` only when all four buckets (`added`, `changed`, `dropped`, and `blocked`) are empty.

## `hasPatchOperations`

Returns `true` when at least one field is in `added`, `changed`, or `dropped` (ignores `blocked`). Use this to decide whether to call `TypesenseCollectionRepository::update()`.

## `hasBlocked`

Returns `true` when one or more unpatchable differences exist in `$blocked`.

## `operationCount`

Counts total entries emitted into `['fields']` by `toArray()`: `count($dropped) + (count($changed) * 2) + count($added)`.

## `withOptionalAdditions`

Returns a copy with every `added` field cloned as optional (`Field::cloneAsOptional()`). Returns `$this` unchanged if `$added` is empty.

## `toArray`

Serializes patchable operations in deterministic order (`dropped` -> `changed` drop+add -> `added`). Returns `['fields' => []]` if there are no patch operations.

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `array<array-key, Field>` `$added = []`, `array<array-key, Field>` `$changed = []`, `array<array-key, string>` `$dropped = []`, `array<array-key, string>` `$blocked = []` | `void` |
| `isEmpty` | — | `bool` |
| `hasPatchOperations` | — | `bool` |
| `hasBlocked` | — | `bool` |
| `operationCount` | — | `int` |
| `withOptionalAdditions` | — | `self` |
| `toArray` | — | `array{fields: list<array<string, mixed>>}` |
