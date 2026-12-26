# QuerySearchTypeEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Query\QuerySearchTypeEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

Token matching mode applied to the main search term (`q`) inside `QuerySearch`.

## Cases

| Case | Value | Typesense `prefix` | Description |
|---|---|---|---|
| `DEFAULT` | `'default'` | `true` | Typeahead matching — last token treated as a prefix |
| `EXACT` | `'exact'` | `false` | Whole-token matching only |

## Method Reference

This backed enum defines no custom methods beyond PHP's built-in `BackedEnum` methods.
