<?php

namespace Yb\Typesense\Enums\Document;

/**
 * Action applied to every document sent through a bulk import.
 *
 * @see https://typesense.org/docs/30.2/api/documents.html#import-documents
 */
enum DocumentImportActionEnum: string
{
  /**
   * Create a new document; a document whose `id` already exists fails.
   */
  case CREATE = 'create';

  /**
   * Partially update an existing document by `id`; a missing document fails.
   */
  case UPDATE = 'update';

  /**
   * Create the document when missing, otherwise replace the existing one.
   */
  case UPSERT = 'upsert';

  /**
   * Create the document when missing, otherwise merge the given fields into it.
   */
  case EMPLACE = 'emplace';

  /**
   * Delete the document matching each `id`.
   */
  case DELETE = 'delete';
}
