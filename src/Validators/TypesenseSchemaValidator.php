<?php

declare(strict_types=1);

namespace Yb\Typesense\Validators;

use InvalidArgumentException;
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

/**
 * Validates Typesense collection schema values before they are sent to the
 * collection API.
 *
 * Every method is static and only asserts: it throws
 * {@see InvalidArgumentException} on invalid input and returns nothing on
 * success.
 */
class TypesenseSchemaValidator
{
  /**
   * Validate that every entry is a Field instance.
   *
   * @param array<array-key, mixed> $fields The raw field entries.
   * @return void
   * @throws InvalidArgumentException If an entry is not a Field.
   */
  public static function validateFields(array $fields): void
  {
    foreach ($fields as $field) {
      if (! $field instanceof Field) {
        throw new InvalidArgumentException(sprintf(
          'Collection fields must be instances of %s, %s given.',
          Field::class,
          get_debug_type($field),
        ));
      }
    }
  }

  /**
   * Validate that a field can be used as the collection's default sorting field.
   *
   * Typesense requires the field to be declared, numeric, non-optional and
   * indexed - otherwise searches without an explicit `sort_by` fail.
   *
   * @param array<array-key, Field> $fields The collection's declared fields.
   * @param string $name The candidate default sorting field name.
   * @return void
   * @throws InvalidArgumentException If the field is not declared, numeric, non-optional or indexed.
   */
  public static function validateDefaultSortingField(array $fields, string $name): void
  {
    $field = null;

    foreach ($fields as $candidate) {
      if ($candidate instanceof Field && $candidate->getName() === $name) {
        $field = $candidate;
        break;
      }
    }

    if ($field === null) {
      throw new InvalidArgumentException(sprintf(
        'Default sorting field `%s` is not declared in the collection fields.',
        $name,
      ));
    }

    if (! in_array($field->getType(), [FieldTypeEnum::INT32, FieldTypeEnum::INT64, FieldTypeEnum::FLOAT], true)) {
      throw new InvalidArgumentException(sprintf(
        'Default sorting field `%s` must be numeric (int32, int64 or float), `%s` given.',
        $name,
        $field->getType()->value,
      ));
    }

    if ($field->getOptional()) {
      throw new InvalidArgumentException(sprintf(
        'Default sorting field `%s` must not be optional.',
        $name,
      ));
    }

    if (! $field->getIndex()) {
      throw new InvalidArgumentException(sprintf(
        'Default sorting field `%s` must be indexed.',
        $name,
      ));
    }
  }
}
