<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Document\DocumentImportActionEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Validators\TypesenseQueryValidator;

/**
 * Parameters for a bulk document import.
 *
 * Holds the action applied to every imported document and the batch size the
 * client uses when splitting the payload into requests.
 */
class DocumentImportParameter
{
  /**
   * Action applied to every document
   *
   * @var DocumentImportActionEnum
   */
  private DocumentImportActionEnum $action;

  /**
   * Number of documents sent per request
   *
   * @var int
   */
  private int $batchSize;

  /**
   * Constructor
   *
   * @param DocumentImportActionEnum $action Action applied to every document.
   * @param int $batchSize Number of documents sent per request.
   * @return void
   * @throws QueryProcessingException If the batch size is less than 1.
   */
  public function __construct(
    DocumentImportActionEnum $action = DocumentImportActionEnum::UPSERT,
    int $batchSize = 500,
  ) {
    $this->setAction($action);
    $this->setBatchSize($batchSize);
  }

  /**
   * Get the import action.
   *
   * @return DocumentImportActionEnum
   */
  public function getAction(): DocumentImportActionEnum
  {
    return $this->action;
  }

  /**
   * Set the import action.
   *
   * @param DocumentImportActionEnum $action
   * @return self
   */
  public function setAction(DocumentImportActionEnum $action): self
  {
    $this->action = $action;
    return $this;
  }

  /**
   * Get the batch size.
   *
   * @return int
   */
  public function getBatchSize(): int
  {
    return $this->batchSize;
  }

  /**
   * Set the batch size.
   *
   * @param int $batchSize
   * @return self
   * @throws QueryProcessingException If the batch size is less than 1.
   */
  public function setBatchSize(int $batchSize): self
  {
    TypesenseQueryValidator::validateBatchSize($batchSize);
    $this->batchSize = $batchSize;
    return $this;
  }

  /**
   * Render the parameters as Typesense import options.
   *
   * @return array{action: string, batch_size: int}
   */
  public function toArray(): array
  {
    return [
      'action' => $this->action->value,
      'batch_size' => $this->batchSize,
    ];
  }
}
