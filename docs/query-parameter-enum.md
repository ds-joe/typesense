# QueryParameterEnum

<div class="doc-meta-bar">
  <span class="doc-ns-pill">Yb\Typesense\Enums\Query\QueryParameterEnum</span>
  <span class="doc-kind-pill">string Enum</span>
</div>

<div class="callout callout-tip">
  <p><strong>Usage examples:</strong> This reference page documents class methods only. See complete runnable PHP examples and outputs in the <a href="queries.md">Queries</a> guide.</p>
</div>

All 22 Typesense search parameter keys accepted by `QueryParameter`.

## Cases

| Case | Value | Description |
|---|---|---|
| `QUERY` | `'q'` | Main full-text search term (`'*'` browses all) |
| `QUERY_BY` | `'query_by'` | Priority-ordered searchable string fields |
| `PREFIX` | `'prefix'` | Typeahead prefix flag (`true`/`false` or per-field CSV) |
| `FILTER_BY` | `'filter_by'` | Boolean filter expression |
| `SORT_BY` | `'sort_by'` | Comma-separated sort rules |
| `INCLUDE_FIELDS` | `'include_fields'` | Fields or joined selectors to return |
| `PAGINATE` | `'paginate'` | Composite `QueryPaginate` slot expanded to `page` & `per_page` |
| `OFFSET` | `'offset'` | Offset-based pagination start |
| `LIMIT` | `'limit'` | Offset-based pagination limit |
| `QUERY_BY_WEIGHTS` | `'query_by_weights'` | Per-field ranking weights (`0`–`127`) |
| `EXCLUDE_FIELDS` | `'exclude_fields'` | Fields to omit from hits |
| `HIGHLIGHT_FIELDS` | `'highlight_fields'` | Fields to highlight with snippets |
| `HIGHLIGHT_FULL_FIELDS` | `'highlight_full_fields'` | Fields to highlight without snippetting |
| `HIGHLIGHT_AFFIX_NUM_TOKENS` | `'highlight_affix_num_tokens'` | Context tokens around highlight (Typesense default: `4`) |
| `HIGHLIGHT_START_TAG` | `'highlight_start_tag'` | Opening highlight tag (Typesense default: `<mark>`) |
| `HIGHLIGHT_END_TAG` | `'highlight_end_tag'` | Closing highlight tag (Typesense default: `</mark>`) |
| `SNIPPET_THRESHOLD` | `'snippet_threshold'` | Max length for full highlight (Typesense default: `30`) |
| `ENABLE_HIGHLIGHT_V1` | `'enable_highlight_v1'` | Legacy highlight toggle (Typesense default: `true`) |
| `GROUP_BY` | `'group_by'` | Faceted fields to group hits by |
| `GROUP_LIMIT` | `'group_limit'` | Max hits per group (Typesense default: `3`) |
| `GROUP_MISSING_VALUES` | `'group_missing_values'` | Group null values together (Typesense default: `true`) |
| `GROUP_MAX_CANDIDATES` | `'group_max_candidates'` | Candidate pool for grouped `found` accuracy |

## Method Reference

This backed enum defines no custom methods beyond PHP's built-in `BackedEnum` methods (`from`, `tryFrom`, `cases`).
