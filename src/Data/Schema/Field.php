<?php

namespace Yb\Typesense\Data\Schema;

use InvalidArgumentException;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

/**
 * One field of a Typesense collection schema.
 *
 * The field knows how to render itself: {@see self::toArray()} returns the exact
 * shape the collection API expects, so nothing outside this class needs to know
 * the payload rules.
 */
class Field
{
  /**
   * MySQL Example:
   * ```sql
   * SELECT id, title, price FROM products; -- column name `title`
   * ```
   *
   * Database column name this field mirrors. Kept identical to the column behind
   * it so a schema can be read against the model's table without a translation step.
   * Typesense also accepts a regular expression here when the type is a wildcard (`string*`).
   *
   * @var string
   */
  private string $name;

  /**
   * MySQL Example:
   * ```sql
   * CREATE TABLE products (
   *     title VARCHAR(255),
   *     price DECIMAL(10, 2),
   *     is_active TINYINT(1),
   *     created_at BIGINT
   * );
   * ```
   *
   * Typesense data type of the field. Decides what the field may be used for:
   * only text types may appear in `query_by`, and `default_sorting_field` must
   * name a numeric one.
   *
   * @var FieldTypeEnum
   */
  private FieldTypeEnum $type;

  /**
   * MySQL Example:
   * ```sql
   * ALTER TABLE products
   *     ADD CONSTRAINT fk_products_country
   *     FOREIGN KEY (country_id) REFERENCES countries(id);
   * ```
   *
   * Field in another collection this one points at, as `<collection>.<field>`.
   * This is what makes relational joins work — `$countries(...)` in `filter_by`,
   * `sort_by` and `include_fields` resolves through this reference. The target
   * collection must already exist when this one is created. `null` for a field
   * that is not a foreign key.
   *
   * @var ?string
   */
  private ?string $reference;

  /**
   * MySQL Example:
   * ```sql
   * SELECT category, COUNT(*) AS total
   * FROM products
   * GROUP BY category;
   * ```
   *
   * Whether the field is faceted. Faceted fields can be counted per distinct
   * value (`facet_by`) and are the ones worth filtering large result sets on.
   *
   * @var bool
   */
  private bool $facet;

  /**
   * MySQL Example:
   * ```sql
   * SELECT * FROM products
   * WHERE MATCH(title, description) AGAINST('mechanical keyboard' IN NATURAL LANGUAGE MODE);
   * ```
   *
   * Whether the field is listed in the collection's `query_by`. Only text types
   * qualify — Typesense rejects a `query_by` naming a numeric, boolean or geo
   * field — so this flag alone does not decide membership; see {@see self::isSearchable()}.
   *
   * @var bool
   */
  private bool $searchable;

  /**
   * MySQL Example:
   * ```sql
   * CREATE TABLE products (
   *     sku VARCHAR(64) NOT NULL,      -- optional: false
   *     subtitle VARCHAR(255) NULL     -- optional: true
   * );
   * ```
   *
   * Whether a document may omit the field. Typesense rejects a document that
   * leaves a declared, non-optional field out. `default_sorting_field` must
   * point at a field that is **not** optional.
   *
   * @var bool
   */
  private bool $optional;

  /**
   * MySQL Example:
   * ```sql
   * CREATE INDEX idx_products_status ON products (status); -- index: true
   * -- vs. an unindexed `internal_notes TEXT` column read only in SELECT (index: false)
   * ```
   *
   * Whether the field is indexed at all. An unindexed field is stored and
   * returned with the document but cannot be searched, filtered, faceted or sorted on.
   *
   * @var bool
   */
  private bool $index;

  /**
   * MySQL Example:
   * ```sql
   * SELECT * FROM products ORDER BY title ASC, price DESC;
   * ```
   *
   * Whether the field can be sorted on. String fields need this flag explicitly;
   * numeric fields are sortable anyway. A child sorting through a join
   * (`sort_by=$countries(name:asc)`) reads the parent's sort index, so the flag
   * belongs on the parent's field.
   *
   * @var bool
   */
  private bool $sort;

  /**
   * MySQL Example:
   * ```sql
   * SELECT * FROM products WHERE sku LIKE '%PRO-2026%';
   * ```
   *
   * Whether substring matching is enabled for the field. Required for `infix`
   * searches — matching in the middle of a token, which prefix matching cannot do.
   * Costs extra index space, so it is off by default.
   *
   * @var bool
   */
  private bool $infix;

  /**
   * Whether the field value is kept on disk (`store`). When false, Typesense
   * drops the value before saving; useful for large inputs sent only for
   * embedding generation.
   *
   * @var bool
   */
  private bool $store;

  /**
   * Language locale used for tokenization (`locale`), e.g. `ja` or `zh`.
   * `null` omits the option and leaves Typesense's default (`en`).
   *
   * @var ?string
   */
  private ?string $locale;

  /**
   * Whether an index optimized for numeric range filtering is built (`range_index`).
   *
   * @var bool
   */
  private bool $rangeIndex;

  /**
   * Whether values are stemmed before in-memory indexing (`stem`).
   *
   * @var bool
   */
  private bool $stem;

  /**
   * Maximum number of characters indexed per token (`truncate_len`). Defaults to 100.
   *
   * @var int
   */
  private int $truncateLen;

  /**
   * Vector dimensions for a `float[]` field (`num_dim`). Zero means the field is
   * a plain float array rather than a vector.
   *
   * @var int
   */
  private int $numDim;

  /**
   * Vector distance metric (`vec_dist`): `cosine` (default) or `ip`.
   *
   * @var string
   */
  private string $vecDist;

  /**
   * Additional token separators for this field (`token_separators`).
   *
   * @var list<string>
   */
  private array $tokenSeparators;

  /**
   * Symbols indexed verbatim for this field (`symbols_to_index`).
   *
   * @var list<string>
   */
  private array $symbolsToIndex;

  /**
   * Constructor.
   *
   * @param string        $name       Database column name this field mirrors.
   * @param FieldTypeEnum $type       Typesense data type.
   * @param ?string       $reference  Foreign collection field this one points at, e.g. `countries.id`.
   * @param bool          $facet      Whether the field is faceted.
   * @param bool          $searchable Whether the field is listed in `query_by`; only text types qualify.
   * @param bool          $optional   Whether a document may omit the field.
   * @param bool          $index      Whether the field is indexed at all.
   * @param bool          $sortable   Whether the field can be sorted on, including through a join.
   * @param bool          $infix      Whether substring matching is enabled for the field.
   * @param bool          $store      Whether the value is kept on disk.
   * @param ?string       $locale     Language locale for tokenization; null uses Typesense's default.
   * @param bool          $rangeIndex Whether a range-optimized numeric index is built.
   * @param bool          $stem       Whether values are stemmed before indexing.
   * @param int           $truncateLen Maximum characters indexed per token.
   * @param int           $numDim     Vector dimensions for a float[] field; 0 disables vectors.
   * @param string        $vecDist    Vector distance metric (`cosine` or `ip`).
   * @param array<int, string> $tokenSeparators Extra token separators for the field.
   * @param array<int, string> $symbolsToIndex Symbols indexed verbatim for the field.
   * @return void
   * @throws InvalidArgumentException If a locale, length, vector or list option is invalid.
   */
  public function __construct(
    string $name,
    FieldTypeEnum $type,
    ?string $reference = null,
    bool $facet = false,
    bool $searchable = false,
    bool $optional = false,
    bool $index = true,
    bool $sortable = false,
    bool $infix = false,
    bool $store = true,
    ?string $locale = null,
    bool $rangeIndex = false,
    bool $stem = false,
    int $truncateLen = 100,
    int $numDim = 0,
    string $vecDist = 'cosine',
    array $tokenSeparators = [],
    array $symbolsToIndex = [],
  ) {
    $this->setName($name);
    $this->setReference($reference);
    $this->type = $type;
    $this->facet = $facet;
    $this->searchable = $searchable;
    $this->optional = $optional;
    $this->index = $index;
    $this->sort = $sortable;
    $this->infix = $infix;
    $this->store = $store;
    $this->setLocale($locale);
    $this->rangeIndex = $rangeIndex;
    $this->stem = $stem;
    $this->setTruncateLen($truncateLen);
    $this->setNumDim($numDim);
    $this->setVecDist($vecDist);
    $this->setTokenSeparators($tokenSeparators);
    $this->setSymbolsToIndex($symbolsToIndex);
  }

  /**
   * Get the field name.
   *
   * @return string
   */
  public function getName(): string
  {
    return $this->name;
  }

  /**
   * Set the field name.
   *
   * @param string $name
   * @return self
   */
  public function setName(string $name): self
  {
    $this->name = trim($name);

    return $this;
  }

  /**
   * Get the field type.
   *
   * @return FieldTypeEnum
   */
  public function getType(): FieldTypeEnum
  {
    return $this->type;
  }

  /**
   * Set the field type.
   *
   * @param FieldTypeEnum $type
   * @return self
   */
  public function setType(FieldTypeEnum $type): self
  {
    $this->type = $type;

    return $this;
  }

  /**
   * Get the referenced collection field.
   *
   * @return ?string
   */
  public function getReference(): ?string
  {
    return $this->reference;
  }

  /**
   * Set the referenced collection field.
   *
   * @param ?string $reference
   * @return self
   */
  public function setReference(?string $reference): self
  {
    $trimmed = $reference !== null ? trim($reference) : null;
    $this->reference = $trimmed !== '' ? $trimmed : null;

    return $this;
  }

  /**
   * Get the facet flag.
   *
   * @return bool
   */
  public function getFacet(): bool
  {
    return $this->facet;
  }

  /**
   * Set the facet flag.
   *
   * @param bool $facet
   * @return self
   */
  public function setFacet(bool $facet): self
  {
    $this->facet = $facet;

    return $this;
  }

  /**
   * Get the searchable flag.
   *
   * @return bool
   */
  public function getSearchable(): bool
  {
    return $this->searchable;
  }

  /**
   * Set the searchable flag.
   *
   * @param bool $searchable
   * @return self
   */
  public function setSearchable(bool $searchable): self
  {
    $this->searchable = $searchable;

    return $this;
  }

  /**
   * Get the optional flag.
   *
   * @return bool
   */
  public function getOptional(): bool
  {
    return $this->optional;
  }

  /**
   * Set the optional flag.
   *
   * @param bool $optional
   * @return self
   */
  public function setOptional(bool $optional): self
  {
    $this->optional = $optional;

    return $this;
  }

  /**
   * Get the index flag.
   *
   * @return bool
   */
  public function getIndex(): bool
  {
    return $this->index;
  }

  /**
   * Set the index flag.
   *
   * @param bool $index
   * @return self
   */
  public function setIndex(bool $index): self
  {
    $this->index = $index;

    return $this;
  }

  /**
   * Get the sort flag.
   *
   * @return bool
   */
  public function getSort(): bool
  {
    return $this->sort;
  }

  /**
   * Set the sort flag.
   *
   * @param bool $sortable
   * @return self
   */
  public function setSort(bool $sortable): self
  {
    $this->sort = $sortable;

    return $this;
  }

  /**
   * Get the infix flag.
   *
   * @return bool
   */
  public function getInfix(): bool
  {
    return $this->infix;
  }

  /**
   * Set the infix flag.
   *
   * @param bool $infix
   * @return self
   */
  public function setInfix(bool $infix): self
  {
    $this->infix = $infix;

    return $this;
  }

  /**
   * Get the store flag.
   *
   * @return bool
   */
  public function getStore(): bool
  {
    return $this->store;
  }

  /**
   * Set the store flag.
   *
   * @param bool $store
   * @return self
   */
  public function setStore(bool $store): self
  {
    $this->store = $store;

    return $this;
  }

  /**
   * Get the locale.
   *
   * @return ?string
   */
  public function getLocale(): ?string
  {
    return $this->locale;
  }

  /**
   * Set the locale; null or an empty string clears it.
   *
   * @param ?string $locale
   * @return self
   */
  public function setLocale(?string $locale): self
  {
    $trimmed = $locale !== null ? trim($locale) : null;
    $this->locale = $trimmed !== '' ? $trimmed : null;

    return $this;
  }

  /**
   * Get the range index flag.
   *
   * @return bool
   */
  public function getRangeIndex(): bool
  {
    return $this->rangeIndex;
  }

  /**
   * Set the range index flag.
   *
   * @param bool $rangeIndex
   * @return self
   */
  public function setRangeIndex(bool $rangeIndex): self
  {
    $this->rangeIndex = $rangeIndex;

    return $this;
  }

  /**
   * Get the stem flag.
   *
   * @return bool
   */
  public function getStem(): bool
  {
    return $this->stem;
  }

  /**
   * Set the stem flag.
   *
   * @param bool $stem
   * @return self
   */
  public function setStem(bool $stem): self
  {
    $this->stem = $stem;

    return $this;
  }

  /**
   * Get the truncate length.
   *
   * @return int
   */
  public function getTruncateLen(): int
  {
    return $this->truncateLen;
  }

  /**
   * Set the truncate length.
   *
   * @param int $truncateLen Maximum indexed characters per token.
   * @return self
   * @throws InvalidArgumentException If the length is less than 1.
   */
  public function setTruncateLen(int $truncateLen): self
  {
    if ($truncateLen < 1) {
      throw new InvalidArgumentException('`truncate_len` must be an integer >= 1.');
    }

    $this->truncateLen = $truncateLen;

    return $this;
  }

  /**
   * Get the vector dimensions.
   *
   * @return int
   */
  public function getNumDim(): int
  {
    return $this->numDim;
  }

  /**
   * Set the vector dimensions.
   *
   * @param int $numDim Vector dimensions; 0 disables vector handling.
   * @return self
   * @throws InvalidArgumentException If the value is negative.
   */
  public function setNumDim(int $numDim): self
  {
    if ($numDim < 0) {
      throw new InvalidArgumentException('`num_dim` must be an integer >= 0.');
    }

    $this->numDim = $numDim;

    return $this;
  }

  /**
   * Get the vector distance metric.
   *
   * @return string
   */
  public function getVecDist(): string
  {
    return $this->vecDist;
  }

  /**
   * Set the vector distance metric.
   *
   * @param string $vecDist `cosine` or `ip`.
   * @return self
   * @throws InvalidArgumentException If the metric is not supported.
   */
  public function setVecDist(string $vecDist): self
  {
    $normalized = strtolower(trim($vecDist));

    if (! in_array($normalized, ['cosine', 'ip'], true)) {
      throw new InvalidArgumentException('`vec_dist` must be either `cosine` or `ip`.');
    }

    $this->vecDist = $normalized;

    return $this;
  }

  /**
   * Get the field-level token separators.
   *
   * @return list<string>
   */
  public function getTokenSeparators(): array
  {
    return $this->tokenSeparators;
  }

  /**
   * Set the field-level token separators.
   *
   * @param array<int, string> $tokenSeparators
   * @return self
   * @throws InvalidArgumentException If an entry is not a non-empty string.
   */
  public function setTokenSeparators(array $tokenSeparators): self
  {
    $this->tokenSeparators = $this->normalizeSymbolList($tokenSeparators, 'token_separators');

    return $this;
  }

  /**
   * Get the symbols indexed verbatim.
   *
   * @return list<string>
   */
  public function getSymbolsToIndex(): array
  {
    return $this->symbolsToIndex;
  }

  /**
   * Set the symbols indexed verbatim.
   *
   * @param array<int, string> $symbolsToIndex
   * @return self
   * @throws InvalidArgumentException If an entry is not a non-empty string.
   */
  public function setSymbolsToIndex(array $symbolsToIndex): self
  {
    $this->symbolsToIndex = $this->normalizeSymbolList($symbolsToIndex, 'symbols_to_index');

    return $this;
  }

  /**
   * Validate and re-index a list of symbols.
   *
   * @param array<int, mixed> $symbols
   * @param string $label Parameter name used in error messages.
   * @return list<string>
   * @throws InvalidArgumentException If an entry is not a non-empty string.
   */
  private function normalizeSymbolList(array $symbols, string $label): array
  {
    $normalized = [];

    foreach ($symbols as $symbol) {
      if (! is_string($symbol) || $symbol === '') {
        throw new InvalidArgumentException(sprintf('`%s` entries must be non-empty strings.', $label));
      }

      $normalized[] = $symbol;
    }

    return $normalized;
  }

  /**
   * Whether this field belongs in the collection's `query_by` list.
   *
   * @return bool
   */
  public function isSearchable(): bool
  {
    return $this->searchable && $this->index && $this->type->isTextSearchable();
  }

  /**
   * Return a copy of this field marked as optional.
   *
   * For the one case Typesense refuses outright: a required field cannot be
   * added to a collection whose documents predate it.
   *
   * @return self
   */
  public function cloneAsOptional(): self
  {
    $copy = clone $this;
    $copy->optional = true;

    return $copy;
  }

  /**
   * Render the field as a Typesense collection schema field.
   *
   * Only non-default options are emitted, so the payload stays close to the
   * schemas written by hand elsewhere in the project. `optional` and `index`
   * are always emitted because they are explicit schema decisions.
   *
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    $payload = [
      'name' => $this->name,
      'type' => $this->type->value,
      'optional' => $this->optional,
      'index' => $this->index,
    ];

    if ($this->reference !== null) {
      $payload['reference'] = $this->reference;
    }

    if ($this->facet) {
      $payload['facet'] = true;
    }

    if ($this->sort) {
      $payload['sort'] = true;
    }

    if ($this->infix) {
      $payload['infix'] = true;
    }

    if ($this->rangeIndex) {
      $payload['range_index'] = true;
    }

    if ($this->stem) {
      $payload['stem'] = true;
    }

    if ($this->locale !== null) {
      $payload['locale'] = $this->locale;
    }

    if ($this->numDim > 0) {
      $payload['num_dim'] = $this->numDim;
      $payload['vec_dist'] = $this->vecDist;
    }

    if ($this->truncateLen !== 100) {
      $payload['truncate_len'] = $this->truncateLen;
    }

    if ($this->tokenSeparators !== []) {
      $payload['token_separators'] = $this->tokenSeparators;
    }

    if ($this->symbolsToIndex !== []) {
      $payload['symbols_to_index'] = $this->symbolsToIndex;
    }

    if (! $this->store) {
      $payload['store'] = false;
    }

    return $payload;
  }
}
