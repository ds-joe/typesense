<?php

namespace Yb\Typesense\Exceptions\Document;

use Throwable;
use Typesense\Exceptions\ObjectNotFound;

/**
 * Thrown when a Typesense document does not exist.
 */
class TypesenseDocumentNotFoundException extends ObjectNotFound
{
  /**
   * Collection name
   *
   * @var string
   */
  private string $collectionName;

  /**
   * Document id
   *
   * @var string
   */
  private string $documentId;

  /**
   * Constructor
   *
   * @param string $collectionName
   * @param string $documentId
   * @param Throwable|null $previous
   * @return void
   */
  public function __construct(string $collectionName, string $documentId, ?Throwable $previous = null)
  {
    $this->collectionName = $collectionName;
    $this->documentId = $documentId;

    parent::__construct(
      sprintf('Typesense document `%s` does not exist in collection `%s`.', $documentId, $collectionName),
      404,
      $previous,
    );
  }

  /**
   * Get the collection name
   *
   * @return string
   */
  public function getCollectionName(): string
  {
    return $this->collectionName;
  }

  /**
   * Get the document id
   *
   * @return string
   */
  public function getDocumentId(): string
  {
    return $this->documentId;
  }
}
