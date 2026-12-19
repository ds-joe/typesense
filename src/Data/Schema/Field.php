<?php

declare(strict_types=1);

namespace Yb\Typesense\Data\Schema;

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
   * @return void
   */
  public function __construct(
    string $name,
    FieldTypeEnum $type,
    ?string $reference = null,
    bool $facet = false,
    bool $searchable = false,
    bool $optional = false,
    bool $index = false,
    bool $sortable = false,
    bool $infix = false,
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
   * Flags are only emitted when they carry meaning, so the payload stays
   * close to the schemas written by hand elsewhere in the project.
   *
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    return [
      'name' => $this->name,
      'type' => $this->type->value,
      'optional' => $this->optional,
      'index' => $this->index,
      ...array_filter([
        'reference' => $this->reference,
        'facet' => $this->facet,
        'sort' => $this->sort,
        'infix' => $this->infix,
      ]),
    ];
  }
}
