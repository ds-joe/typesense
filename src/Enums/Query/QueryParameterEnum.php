<?php

namespace Yb\Typesense\Enums\Query;

/**
 * Supported Typesense search query parameter keys.
 */
enum QueryParameterEnum: string
{
  /**
   * Main query parameter ('q') used for fuzzy, tokenized full-text search.
   *
   * Executes a full-text search against the fields defined in `query_by` on the
   * target collection only. To match against related collection data, use
   * relational joins within `filter_by` (e.g., `$collection(...)`).
   *
   * Common Search Modes & Companion Parameters:
   *
   *   - Match All (Browse):         'q' => '*'
   *                                  → Ignores `query_by`; used when you only need to apply `filter_by` or `sort_by`.
   *
   *   - Prefix / Typeahead:         'q' => 'John', 'prefix' => true (default)
   *                                  → Treats the last token as a prefix; matches "John", "Johnny", "Johnathan", etc.
   *
   *   - Exact Word (No Prefix):     'q' => 'John', 'prefix' => false
   *                                  → Requires exact whole-token matches; "John" will not match "Johnny".
   *
   *   - Typo-Tolerant (Fuzzy):      'q' => 'Jon', 'num_typos' => 1
   *                                  → Matches close terms like "John" within the allowed edit distance.
   *
   *   - Exact Phrase:               'q' => '"John Doe"'
   *                                  → Enclosing in quotes forces tokens to appear together in exact order.
   *
   *   - Substring / Infix:          'q' => 'ohn', 'infix' => 'always'
   *                                  → Matches substrings anywhere in a token. Requires the field schema to
   *                                    have `infix: true` enabled.
   *
   * Note: For exact field equality, use `filter_by` instead (e.g., `email:=john@example.com`),
   * as `q` is always tokenized and fuzzy.
   */
  case QUERY = 'q';

  /**
   * Fields parameter ('query_by') defining which indexed fields the search query (`q`) is matched against.
   *
   * Accepts a comma-separated list of field names in priority order. Matches found in
   * earlier fields are weighted higher in search relevance ranking than matches in later fields.
   *
   * Example:
   *   'query_by' => 'title,description,tags'
   *   → Searches `title` first (highest priority), then `description`, then `tags`.
   *
   * Note: All fields listed must be indexed string or string-array fields
   * present in the target collection schema.
   */
  case QUERY_BY = 'query_by';

  /**
   * Query prefix ('prefix').
   *
   * true = treat the last token of `q` as a prefix (typeahead); false = match whole words only.
   */
  case PREFIX = 'prefix';

  /**
   * Filter expression parameter ('filter_by').
   *
   * Used to filter search results based on boolean expressions, exact value matches,
   * ranges, array inclusion, or relational joins across collections.
   *
   * Examples:
   *   - Exact match:     'status:=active'
   *   - Range filter:    'price:[100..500]'
   *   - Relational join: '$countries(code:=US)'
   */
  case FILTER_BY = 'filter_by';

  /**
   * Sorting criteria parameter ('sort_by').
   *
   * Specifies a comma-separated list of fields and sort directions (`field:asc|desc`).
   * Multiple fields are evaluated in order. Including `_seq_id:asc` as a final tiebreaker
   * ensures stable pagination results.
   *
   * Example:
   *   'created_at:desc,_seq_id:asc'
   */
  case SORT_BY = 'sort_by';

  /**
   * Returned fields parameter ('include_fields').
   *
   * Specifies a comma-separated list of document fields to return. `*` returns every
   * root field, and a relational selector pulls fields from a joined collection —
   * optionally with the strategy used to merge them into each hit.
   *
   * Examples:
   *   - Root fields only:  'id,first_name,email'
   *   - Everything + join: '*,$countries(name)'
   *   - With a strategy:   '*,$countries(name, strategy:merge)'
   */
  case INCLUDE_FIELDS = 'include_fields';

  /**
   * Composite page-based pagination parameter ('paginate').
   *
   * Encapsulates both `page` (1-indexed page number) and `per_page` (results per page,
   * maximum 250) via a `QueryPaginate` value object, expanding into separate `page` and
   * `per_page` keys when serialized for Typesense.
   *
   * Used as an alternative to `offset` and `limit`.
   */
  case PAGINATE = 'paginate';

  /**
   * Offset parameter ('offset').
   *
   * Specifies the 0-indexed number of records to skip when using offset-based pagination.
   * Used as an alternative to `page`, in combination with `limit`.
   */
  case OFFSET = 'offset';

  /**
   * Result limit parameter ('limit').
   *
   * Specifies the maximum number of results to return when using offset-based pagination.
   * Used as an alternative to `per_page`, in combination with `offset`.
   */
  case LIMIT = 'limit';

  /**
   * Ranking weights parameter ('query_by_weights').
   *
   * Comma-separated relative weights (0-127) for each field in `query_by`, in the
   * same order. A later field with a higher weight outranks an earlier one.
   */
  case QUERY_BY_WEIGHTS = 'query_by_weights';

  /**
   * Excluded fields parameter ('exclude_fields').
   *
   * Comma-separated list of fields to omit from each hit. Useful for hiding
   * sensitive or large fields (such as vectors) from the response.
   */
  case EXCLUDE_FIELDS = 'exclude_fields';

  /**
   * Highlighted fields parameter ('highlight_fields').
   *
   * Comma-separated list of fields to highlight with snippets. Defaults to the
   * queried fields; `none` disables snippetting.
   */
  case HIGHLIGHT_FIELDS = 'highlight_fields';

  /**
   * Fully highlighted fields parameter ('highlight_full_fields').
   *
   * Comma-separated list of fields to highlight without snippetting.
   */
  case HIGHLIGHT_FULL_FIELDS = 'highlight_full_fields';

  /**
   * Snippet length parameter ('highlight_affix_num_tokens').
   *
   * Number of tokens surrounding the highlighted text on each side. Default: 4.
   */
  case HIGHLIGHT_AFFIX_NUM_TOKENS = 'highlight_affix_num_tokens';

  /**
   * Highlight start tag parameter ('highlight_start_tag'). Default: `<mark>`.
   */
  case HIGHLIGHT_START_TAG = 'highlight_start_tag';

  /**
   * Highlight end tag parameter ('highlight_end_tag'). Default: `</mark>`.
   */
  case HIGHLIGHT_END_TAG = 'highlight_end_tag';

  /**
   * Snippet threshold parameter ('snippet_threshold').
   *
   * Field values shorter than this are highlighted fully instead of snippetted.
   * Default: 30.
   */
  case SNIPPET_THRESHOLD = 'snippet_threshold';

  /**
   * Legacy highlight toggle ('enable_highlight_v1'). Default: true.
   */
  case ENABLE_HIGHLIGHT_V1 = 'enable_highlight_v1';

  /**
   * Grouping fields parameter ('group_by').
   *
   * Comma-separated list of faceted fields to group hits by.
   */
  case GROUP_BY = 'group_by';

  /**
   * Group size parameter ('group_limit').
   *
   * Maximum number of hits returned per group. Default: 3.
   */
  case GROUP_LIMIT = 'group_limit';

  /**
   * Group missing values parameter ('group_missing_values').
   *
   * When true (default), documents with a null group field share one group.
   */
  case GROUP_MISSING_VALUES = 'group_missing_values';

  /**
   * Group candidate parameter ('group_max_candidates').
   *
   * Makes the approximate `found` count of grouped searches accurate up to
   * this many candidates.
   */
  case GROUP_MAX_CANDIDATES = 'group_max_candidates';
}
