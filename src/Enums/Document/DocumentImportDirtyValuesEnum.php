<?php

namespace Yb\Typesense\Enums\Document;

/**
 * Behavior when a document field does not match the inferred or declared type
 * (`dirty_values`).
 *
 * @see https://typesense.org/docs/30.2/api/documents.md#dealing-with-dirty-data
 */
enum DocumentImportDirtyValuesEnum: string
{
  /**
   * Attempt coercion to the expected type; reject the write if it fails.
   */
  case COERCE_OR_REJECT = 'coerce_or_reject';

  /**
   * Attempt coercion to the expected type; drop the field if it fails.
   */
  case COERCE_OR_DROP = 'coerce_or_drop';

  /**
   * Drop the mismatched field and index the rest of the document.
   */
  case DROP = 'drop';

  /**
   * Reject the document outright.
   */
  case REJECT = 'reject';
}
