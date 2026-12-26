# DocumentImportActionEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Document\DocumentImportActionEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="documents.md">Documents</a> guide.</p>
</div>

Action applied to every document in a bulk import (`DocumentImportParameter`).

## Cases

| Case | Value | Description |
|---|---|---|
| `CREATE` | `'create'` | Create new doc; fails if `id` already exists |
| `UPDATE` | `'update'` | Partially update existing doc; fails if missing |
| `UPSERT` | `'upsert'` | Create if missing, otherwise replace |
| `EMPLACE` | `'emplace'` | Create if missing, otherwise merge given fields |

## Method Reference

This backed enum defines no custom methods beyond PHP's built-in `BackedEnum` methods.
