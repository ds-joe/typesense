<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Document\DocumentImportActionEnum;
use Yb\Typesense\Enums\Document\DocumentImportDirtyValuesEnum;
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
   * Whether the import response echoes each document's id
   *
   * @var bool
   */
  private bool $returnId;

  /**
   * Whether the import response echoes each indexed document
   *
   * @var bool
   */
  private bool $returnDoc;

  /**
   * Behavior when a field does not match the schema type
   *
   * @var ?DocumentImportDirtyValuesEnum
   */
  private ?DocumentImportDirtyValuesEnum $dirtyValues;

  /**
   * Constructor
   *
   * @param DocumentImportActionEnum $action Action applied to every document.
   * @param int $batchSize Number of documents sent per request.
   * @param bool $returnId Whether to include each document's id in the response.
   * @param bool $returnDoc Whether to include each indexed document in the response.
   * @param ?DocumentImportDirtyValuesEnum $dirtyValues How mismatched field types are handled.
   * @return void
   * @throws QueryProcessingException If the batch size is less than 1.
   */
  public function __construct(
    DocumentImportActionEnum $action = DocumentImportActionEnum::UPSERT,
    int $batchSize = 500,
    bool $returnId = false,
    bool $returnDoc = false,
    ?DocumentImportDirtyValuesEnum $dirtyValues = null,
  ) {
    $this->setAction($action);
    $this->setBatchSize($batchSize);
    $this->setReturnId($returnId);
    $this->setReturnDoc($returnDoc);
    $this->setDirtyValues($dirtyValues);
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
   * Optional flags are only included when they carry a non-default value.
   *
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    $params = [
      'action' => $this->action->value,
      'batch_size' => $this->batchSize,
    ];

    if ($this->returnId) {
      $params['return_id'] = true;
    }

    if ($this->returnDoc) {
      $params['return_doc'] = true;
    }

    if ($this->dirtyValues !== null) {
      $params['dirty_values'] = $this->dirtyValues->value;
    }

    return $params;
  }

  /**
   * Get whether ids are echoed in the response.
   *
   * @return bool
   */
  public function getReturnId(): bool
  {
    return $this->returnId;
  }

  /**
   * Set whether ids are echoed in the response.
   *
   * @param bool $returnId
   * @return self
   */
  public function setReturnId(bool $returnId): self
  {
    $this->returnId = $returnId;
    return $this;
  }

  /**
   * Get whether indexed documents are echoed in the response.
   *
   * @return bool
   */
  public function getReturnDoc(): bool
  {
    return $this->returnDoc;
  }

  /**
   * Set whether indexed documents are echoed in the response.
   *
   * @param bool $returnDoc
   * @return self
   */
  public function setReturnDoc(bool $returnDoc): self
  {
    $this->returnDoc = $returnDoc;
    return $this;
  }

  /**
   * Get the dirty-values behavior.
   *
   * @return ?DocumentImportDirtyValuesEnum
   */
  public function getDirtyValues(): ?DocumentImportDirtyValuesEnum
  {
    return $this->dirtyValues;
  }

  /**
   * Set the dirty-values behavior; null leaves it to Typesense.
   *
   * @param ?DocumentImportDirtyValuesEnum $dirtyValues
   * @return self
   */
  public function setDirtyValues(?DocumentImportDirtyValuesEnum $dirtyValues): self
  {
    $this->dirtyValues = $dirtyValues;
    return $this;
  }
}
