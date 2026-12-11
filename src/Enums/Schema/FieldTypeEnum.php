<?php

namespace Yb\Typesense\Enums\Schema;

/**
 * Data type of a field inside a Typesense collection schema.
 *
 * @see https://typesense.org/docs/30.2/api/collections.html#field-types
 */
enum FieldTypeEnum: string
{
  /**
   * Single string value.
   */
  case STRING = 'string';

  /**
   * Array of string values.
   */
  case STRING_ARRAY = 'string[]';

  /**
   * 32 bit integer.
   */
  case INT32 = 'int32';

  /**
   * Array of 32 bit integers.
   */
  case INT32_ARRAY = 'int32[]';

  /**
   * 64 bit integer — the type to use for unix timestamps.
   */
  case INT64 = 'int64';

  /**
   * Array of 64 bit integers.
   */
  case INT64_ARRAY = 'int64[]';

  /**
   * Floating point number.
   */
  case FLOAT = 'float';

  /**
   * Array of floating point numbers.
   */
  case FLOAT_ARRAY = 'float[]';

  /**
   * Boolean value.
   */
  case BOOL = 'bool';

  /**
   * Array of boolean values.
   */
  case BOOL_ARRAY = 'bool[]';

  /**
   * Latitude/longitude pair, filterable and sortable by distance.
   */
  case GEOPOINT = 'geopoint';

  /**
   * Array of latitude/longitude pairs.
   */
  case GEOPOINT_ARRAY = 'geopoint[]';

  /**
   * Closed polygon of latitude/longitude pairs.
   */
  case GEOPOLYGON = 'geopolygon';

  /**
   * Nested object — requires the collection to enable nested fields.
   */
  case OBJECT = 'object';

  /**
   * Array of nested objects — requires the collection to enable nested fields.
   */
  case OBJECT_ARRAY = 'object[]';

  /**
   * Wildcard field: every matching key is indexed as a string.
   */
  case STRING_WILDCARD = 'string*';

  /**
   * Image field used by Typesense's image search models.
   */
  case IMAGE = 'image';

  /**
   * Type inferred by Typesense from the first document written.
   */
  case AUTO = 'auto';

  /**
   * Whether this type can be listed in `query_by`.
   *
   * Typesense only matches the search term against string and string array fields;
   * naming any other type in `query_by` is rejected by the engine.
   *
   * @return bool
   */
  public function isTextSearchable(): bool
  {
    return match ($this) {
      self::STRING, self::STRING_ARRAY, self::STRING_WILDCARD, self::AUTO => true,
      default => false,
    };
  }

}
