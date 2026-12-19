<?php

namespace Yb\Typesense\Data\Schema;

use InvalidArgumentException;

/**
 * Immutable schema diff between a live Typesense collection and a declared model schema.
 *
 * Typesense applies collection updates in a single `PATCH` request containing
 * ordered field operations: removed fields use `{name, drop: true}`, changed
 * fields are dropped then re-added in the same payload, and new fields send
 * their full definition. Existing documents are re-indexed automatically.
 *
 * Changes that a `PATCH` request cannot express (such as `default_sorting_field`)
 * are recorded in {@see self::$blocked} because they require recreating the collection.
 */
class CollectionAlteration
{
  /**
   * Fields declared by the schema that the live collection does not have yet.
   *
   * @var list<Field>
   */
  public readonly array $added;

  /**
   * Fields whose live definition differs from the schema and must be dropped and re-added.
   *
   * @var list<Field>
   */
  public readonly array $changed;

  /**
   * Field names present on the live collection that the schema no longer declares.
   *
   * @var list<string>
   */
  public readonly array $dropped;

  /**
   * Human-readable descriptions of differences that require recreating the collection.
   *
   * @var list<string>
   */
  public readonly array $blocked;

  /**
   * Create and validate an immutable collection schema diff.
   *
   * Each bucket is validated and re-indexed into a zero-based list via focused
   * helpers so serialized `PATCH` payloads stay deterministic regardless of input keys.
   *
   * @param array<array-key, Field> $added Fields to add to the collection.
   * @param array<array-key, Field> $changed Fields to drop and re-add.
   * @param array<array-key, string> $dropped Field names to drop from the collection.
   * @param array<array-key, string> $blocked Unpatchable differences, one sentence each.
   * @throws InvalidArgumentException If an entry has an invalid type, is blank, or duplicates/conflicts across field buckets.
   */
  public function __construct(
    array $added = [],
    array $changed = [],
    array $dropped = [],
    array $blocked = [],
  ) {
    /** @var array<string, string> $seen Tracks each field name and its bucket in O(1). */
    $seen = [];

    # Validate and normalize each bucket; `dropped`, `changed`, and `added` share `$seen`.
    $this->dropped = self::normalizeDropped($dropped, $seen);
    $this->changed = self::normalizeFields($changed, 'changed', $seen);
    $this->added = self::normalizeFields($added, 'added', $seen);
    $this->blocked = self::normalizeBlocked($blocked);
  }

  /**
   * Determine whether the live collection already matches the schema completely.
   *
   * Returns `true` only when there are no patchable operations and no blocked differences.
   * Use {@see self::hasPatchOperations()} when checking whether a `PATCH` request should be sent.
   *
   * @return bool True when all four buckets are empty.
   */
  public function isEmpty(): bool
  {
    return !$this->hasPatchOperations() && !$this->hasBlocked();
  }

  /**
   * Determine whether there are any field operations to send in a `PATCH` request.
   *
   * Blocked differences are excluded because Typesense cannot apply them via `PATCH`.
   *
   * @return bool True when at least one field is added, changed, or dropped.
   */
  public function hasPatchOperations(): bool
  {
    return $this->added !== []
      || $this->changed !== []
      || $this->dropped !== [];
  }

  /**
   * Determine whether any differences require recreating the collection.
   *
   * @return bool True when one or more blocked differences are recorded.
   */
  public function hasBlocked(): bool
  {
    return $this->blocked !== [];
  }

  /**
   * Count the total field operations that {@see self::toArray()} will emit.
   *
   * Each changed field counts as two operations (drop followed by re-add)
   * without allocating or serializing the full payload array.
   *
   * @return int Total number of entries in the `fields` payload list.
   */
  public function operationCount(): int
  {
    return count($this->dropped)
      + (count($this->changed) * 2)
      + count($this->added);
  }

  /**
   * Return a copy of this diff with every added field marked optional.
   *
   * Typesense rejects adding a required field to a non-empty collection because
   * existing documents do not contain that key yet. Landing additions as optional
   * allows a reindex to populate values before a subsequent run tightens them.
   *
   * @return self Current instance if there are no added fields; otherwise a new validated instance.
   */
  public function withOptionalAdditions(): self
  {
    # Skip cloning and re-validating when there are no added fields to relax.
    if ($this->added === []) {
      return $this;
    }

    return new self(
      added: array_map(
        static fn(Field $field): Field => $field->cloneAsOptional(),
        $this->added,
      ),
      changed: $this->changed,
      dropped: $this->dropped,
      blocked: $this->blocked,
    );
  }

  /**
   * Serialize the patchable field operations into the `PATCH` payload expected by Typesense.
   *
   * Operations are strictly ordered as dropped fields first, then changed fields
   * (drop immediately followed by the full new definition), and finally added fields.
   *
   * @return array{fields: list<array<string, mixed>>}
   */
  public function toArray(): array
  {
    # Return immediately without iterating when there are no patchable operations.
    if (!$this->hasPatchOperations()) {
      return ['fields' => []];
    }

    $fields = [];

    # Drop removed fields first.
    foreach ($this->dropped as $name) {
      $fields[] = ['name' => $name, 'drop' => true];
    }

    # Drop changed fields before re-adding them; Typesense applies operations in order.
    foreach ($this->changed as $field) {
      $fields[] = ['name' => $field->getName(), 'drop' => true];
      $fields[] = $field->toArray();
    }

    # Append newly added fields last.
    foreach ($this->added as $field) {
      $fields[] = $field->toArray();
    }

    return ['fields' => $fields];
  }

  /**
   * Validate and re-index the list of field names to drop.
   *
   * @param array<array-key, mixed> $dropped Raw dropped field names.
   * @param array<string, string> $seen Map of registered field names to their owning bucket.
   * @param-out array<string, string> $seen
   * @return list<string> Validated, zero-based list of dropped field names.
   * @throws InvalidArgumentException If a field name is invalid, blank, or duplicated.
   */
  private static function normalizeDropped(array $dropped, array &$seen): array
  {
    $normalized = [];

    foreach ($dropped as $index => $name) {
      # Ensure the entry is a non-empty, non-whitespace field name.
      $validName = self::assertNonEmptyString($name, "dropped[{$index}]");

      # Ensure the field name has not already been registered.
      self::registerFieldName($validName, 'dropped', $seen);

      $normalized[] = $validName;
    }

    return $normalized;
  }

  /**
   * Validate and re-index `Field` entries for the `changed` or `added` bucket.
   *
   * @param array<array-key, mixed> $fields Raw field entries.
   * @param string $bucket Bucket name (`changed` or `added`) used in error messages.
   * @param array<string, string> $seen Map of registered field names to their owning bucket.
   * @param-out array<string, string> $seen
   * @return list<Field> Validated, zero-based list of `Field` instances.
   * @throws InvalidArgumentException If an entry is not a `Field`, has a blank name, or conflicts with another entry.
   */
  private static function normalizeFields(array $fields, string $bucket, array &$seen): array
  {
    $normalized = [];

    foreach ($fields as $index => $field) {
      # Ensure each entry is a Field instance.
      if (!$field instanceof Field) {
        throw new InvalidArgumentException(sprintf(
          '`%s[%s]` must be an instance of %s, %s given.',
          $bucket,
          $index,
          Field::class,
          get_debug_type($field),
        ));
      }

      $name = $field->getName();
      # Ensure the field carries a non-empty, non-whitespace name.
      if (trim($name) === '') {
        throw new InvalidArgumentException(sprintf(
          '`%s[%s]` must have a non-empty field name.',
          $bucket,
          $index,
        ));
      }

      # Ensure the field name does not duplicate or conflict with another bucket.
      self::registerFieldName($name, $bucket, $seen);

      $normalized[] = $field;
    }

    return $normalized;
  }

  /**
   * Validate and re-index the list of unpatchable difference descriptions.
   *
   * @param array<array-key, mixed> $blocked Raw blocked reason strings.
   * @return list<string> Validated, zero-based list of reason strings.
   * @throws InvalidArgumentException If any reason is not a non-empty string.
   */
  private static function normalizeBlocked(array $blocked): array
  {
    $normalized = [];

    foreach ($blocked as $index => $reason) {
      # Ensure each blocked reason is a non-empty, non-whitespace string.
      $normalized[] = self::assertNonEmptyString($reason, "blocked[{$index}]");
    }

    return $normalized;
  }

  /**
   * Assert that a value is a string containing non-whitespace characters.
   *
   * @param mixed $value Candidate value to check.
   * @param string $label Context label (for example `dropped[0]`) included in error messages.
   * @return string Validated non-empty string.
   * @throws InvalidArgumentException If `$value` is not a string or contains only whitespace.
   */
  private static function assertNonEmptyString(mixed $value, string $label): string
  {
    # Reject non-strings and empty/whitespace-only strings.
    if (!is_string($value) || trim($value) === '') {
      throw new InvalidArgumentException(sprintf(
        '`%s` must be a non-empty string, %s given.',
        $label,
        is_string($value) ? 'empty or whitespace-only string' : get_debug_type($value),
      ));
    }

    return $value;
  }

  /**
   * Record a field name in `$seen` and reject duplicates or cross-bucket conflicts.
   *
   * @param string $name Field name to register.
   * @param string $bucket Owning bucket (`dropped`, `changed`, or `added`).
   * @param array<string, string> $seen Map of already-seen field names to their owning bucket.
   * @param-out array<string, string> $seen
   * @throws InvalidArgumentException If `$name` is already present in `$seen`.
   */
  private static function registerFieldName(string $name, string $bucket, array &$seen): void
  {
    # Reject duplicates within the same bucket or conflicts across buckets.
    if (isset($seen[$name])) {
      $message = $seen[$name] === $bucket
        ? sprintf('Duplicate field `%s` in `%s`.', $name, $bucket)
        : sprintf('Field `%s` cannot appear in both `%s` and `%s`.', $name, $seen[$name], $bucket);

      throw new InvalidArgumentException($message);
    }

    $seen[$name] = $bucket;
  }
}
