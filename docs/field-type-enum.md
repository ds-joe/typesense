# FieldTypeEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Schema\FieldTypeEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="collections.md">Collections</a> guide.</p>
</div>

All Typesense collection schema field types supported by `Field`.

## Cases

| Case | Value | Description | Text Searchable |
|---|---|---|---|
| `STRING` | `'string'` | Single string | Yes |
| `STRING_ARRAY` | `'string[]'` | Array of strings | Yes |
| `INT32` | `'int32'` | 32-bit integer | No |
| `INT32_ARRAY` | `'int32[]'` | Array of 32-bit integers | No |
| `INT64` | `'int64'` | 64-bit integer (e.g. Unix timestamps) | No |
| `INT64_ARRAY` | `'int64[]'` | Array of 64-bit integers | No |
| `FLOAT` | `'float'` | Floating-point number | No |
| `FLOAT_ARRAY` | `'float[]'` | Array of floats / vectors | No |
| `BOOL` | `'bool'` | Boolean | No |
| `BOOL_ARRAY` | `'bool[]'` | Array of booleans | No |
| `GEOPOINT` | `'geopoint'` | Latitude/longitude pair | No |
| `GEOPOINT_ARRAY` | `'geopoint[]'` | Array of lat/lng pairs | No |
| `GEOPOLYGON` | `'geopolygon'` | Closed polygon of lat/lng pairs | No |
| `OBJECT` | `'object'` | Nested object (requires `enable_nested_fields`) | No |
| `OBJECT_ARRAY` | `'object[]'` | Array of nested objects | No |
| `STRING_WILDCARD` | `'string*'` | Wildcard string fields | Yes |
| `IMAGE` | `'image'` | Image field for image search | No |
| `AUTO` | `'auto'` | Type inferred from first document | Yes |

## `isTextSearchable`

Returns `true` for types allowed in `query_by`: `STRING`, `STRING_ARRAY`, `STRING_WILDCARD`, and `AUTO`.

## Method Reference

| Method | Parameters | Return Type |
|---|---|---|
| `isTextSearchable` | — | `bool` |
