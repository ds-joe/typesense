# Field

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Data\Schema\Field</span>
  <span class="doc-kind-pill">Schema DTO</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="collections.md">Collections</a> guide.</p>
</div>

Models a single field inside a Typesense collection schema, including relational `reference`, faceting, searchability, sorting, infix, stemming, locale, and vector options.

## `__construct`

Creates a field definition. Validates `truncateLen` (`>= 1`), `numDim` (`>= 0`), `vecDist` (`cosine` or `ip`), and non-empty string entries in `tokenSeparators` / `symbolsToIndex` (throwing `\InvalidArgumentException` on failure).

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$name` | `string` | *required* | Field/column name (or wildcard regex for `string*`) |
| `$type` | `FieldTypeEnum` | *required* | Typesense data type |
| `$reference` | `?string` | `null` | Foreign key reference as `<collection>.<field>` |
| `$facet` | `bool` | `false` | Enable faceting (`facet_by`) |
| `$searchable` | `bool` | `false` | Eligible for `query_by` (requires indexed text type) |
| `$optional` | `bool` | `false` | Allow documents to omit this field |
| `$index` | `bool` | `true` | Index the field (false = stored only) |
| `$sortable` | `bool` | `false` | Enable sorting (required for string sorts/joins) |
| `$infix` | `bool` | `false` | Enable substring/infix matching |
| `$store` | `bool` | `true` | Keep field value on disk |
| `$locale` | `?string` | `null` | Tokenization locale (e.g. `ja`, `zh`) |
| `$rangeIndex` | `bool` | `false` | Build numeric range-optimized index |
| `$stem` | `bool` | `false` | Enable stemming before indexing |
| `$truncateLen` | `int` | `100` | Max indexed characters per token (`>= 1`) |
| `$numDim` | `int` | `0` | Vector dimensions for `float[]` (`0` = plain array) |
| `$vecDist` | `string` | `'cosine'` | Vector metric: `'cosine'` or `'ip'` |
| `$tokenSeparators` | `array<int, string>` | `[]` | Extra token separator characters |
| `$symbolsToIndex` | `array<int, string>` | `[]` | Symbols indexed verbatim |

## Core Property Getters & Setters

Every option above has a matching getter and fluent setter returning `$this`:

- `getName(): string` / `setName(string $name): self` *(trims)*
- `getType(): FieldTypeEnum` / `setType(FieldTypeEnum $type): self`
- `getReference(): ?string` / `setReference(?string $reference): self` *(empty string becomes `null`)*
- `getFacet(): bool` / `setFacet(bool $facet): self`
- `getSearchable(): bool` / `setSearchable(bool $searchable): self`
- `getOptional(): bool` / `setOptional(bool $optional): self`
- `getIndex(): bool` / `setIndex(bool $index): self`
- `getSort(): bool` / `setSort(bool $sortable): self`
- `getInfix(): bool` / `setInfix(bool $infix): self`
- `getStore(): bool` / `setStore(bool $store): self`
- `getLocale(): ?string` / `setLocale(?string $locale): self` *(empty string becomes `null`)*
- `getRangeIndex(): bool` / `setRangeIndex(bool $rangeIndex): self`
- `getStem(): bool` / `setStem(bool $stem): self`
- `getTruncateLen(): int` / `setTruncateLen(int $truncateLen): self` *(throws if `< 1`)*
- `getNumDim(): int` / `setNumDim(int $numDim): self` *(throws if `< 0`)*
- `getVecDist(): string` / `setVecDist(string $vecDist): self` *(`cosine` or `ip` only)*
- `getTokenSeparators(): list<string>` / `setTokenSeparators(array $tokenSeparators): self`
- `getSymbolsToIndex(): list<string>` / `setSymbolsToIndex(array $symbolsToIndex): self`

## `isSearchable`

Returns `true` **only** when `$searchable === true`, `$index === true`, and `$type->isTextSearchable()` is `true` (`STRING`, `STRING_ARRAY`, `STRING_WILDCARD`, `AUTO`).

## `cloneAsOptional`

Returns a cloned `Field` with `optional` set to `true` without mutating the original. Used when adding fields to a non-empty Typesense collection (Typesense rejects adding required fields to populated collections).

**Expected output:**

## `toArray`

Renders the field definition expected by the Typesense collection API. Always emits `name`, `type`, `optional`, and `index`; emits all other options only when non-default (and `vec_dist` only when `numDim > 0`).

**Expected output:**

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `__construct` | `string` `$name`, `FieldTypeEnum` `$type`, `?string` `$reference = null`, `bool` `$facet = false`, `bool` `$searchable = false`, `bool` `$optional = false`, `bool` `$index = true`, `bool` `$sortable = false`, `bool` `$infix = false`, `bool` `$store = true`, `?string` `$locale = null`, `bool` `$rangeIndex = false`, `bool` `$stem = false`, `int` `$truncateLen = 100`, `int` `$numDim = 0`, `string` `$vecDist = 'cosine'`, `array<int, string>` `$tokenSeparators = []`, `array<int, string>` `$symbolsToIndex = []` | `void` |
| `getName` / `setName` | `—` / `string` `$name` | `string` / `self` |
| `getType` / `setType` | `—` / `FieldTypeEnum` `$type` | `FieldTypeEnum` / `self` |
| `getReference` / `setReference` | `—` / `?string` `$reference` | `?string` / `self` |
| `getFacet` / `setFacet` | `—` / `bool` `$facet` | `bool` / `self` |
| `getSearchable` / `setSearchable` | `—` / `bool` `$searchable` | `bool` / `self` |
| `getOptional` / `setOptional` | `—` / `bool` `$optional` | `bool` / `self` |
| `getIndex` / `setIndex` | `—` / `bool` `$index` | `bool` / `self` |
| `getSort` / `setSort` | `—` / `bool` `$sortable` | `bool` / `self` |
| `getInfix` / `setInfix` | `—` / `bool` `$infix` | `bool` / `self` |
| `getStore` / `setStore` | `—` / `bool` `$store` | `bool` / `self` |
| `getLocale` / `setLocale` | `—` / `?string` `$locale` | `?string` / `self` |
| `getRangeIndex` / `setRangeIndex` | `—` / `bool` `$rangeIndex` | `bool` / `self` |
| `getStem` / `setStem` | `—` / `bool` `$stem` | `bool` / `self` |
| `getTruncateLen` / `setTruncateLen` | `—` / `int` `$truncateLen` | `int` / `self` |
| `getNumDim` / `setNumDim` | `—` / `int` `$numDim` | `int` / `self` |
| `getVecDist` / `setVecDist` | `—` / `string` `$vecDist` | `string` / `self` |
| `getTokenSeparators` / `setTokenSeparators` | `—` / `array<int, string>` `$tokenSeparators` | `list<string>` / `self` |
| `getSymbolsToIndex` / `setSymbolsToIndex` | `—` / `array<int, string>` `$symbolsToIndex` | `list<string>` / `self` |
| `isSearchable` | — | `bool` |
| `cloneAsOptional` | — | `self` |
| `toArray` | — | `array<string, mixed>` |
