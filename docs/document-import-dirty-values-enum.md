# DocumentImportDirtyValuesEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Document\DocumentImportDirtyValuesEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="documents.md">Documents</a> guide.</p>
</div>

Controls how Typesense handles fields whose values do not match the declared or inferred schema type during bulk imports (`DocumentImportParameter`).

## Cases

| Case | Value | Description |
|---|---|---|
| `COERCE_OR_REJECT` | `'coerce_or_reject'` | Coerce to expected type; reject write if coercion fails |
| `COERCE_OR_DROP` | `'coerce_or_drop'` | Coerce to expected type; drop field if coercion fails |
| `DROP` | `'drop'` | Drop mismatched field and index remaining fields |
| `REJECT` | `'reject'` | Reject the document outright |

## Method Reference

This backed enum defines no custom methods beyond PHP's built-in `BackedEnum` methods.
