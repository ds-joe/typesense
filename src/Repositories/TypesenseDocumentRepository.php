<?php


namespace Yb\Typesense\Repositories;

use JsonException;
use Typesense\Exceptions\ObjectNotFound;
use Yb\Typesense\Data\Query\DocumentExportParameter;
use Yb\Typesense\Data\Query\DocumentImportParameter;
use Yb\Typesense\Data\Query\QueryParameter;
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Exceptions\Document\TypesenseDocumentNotFoundException;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionNotFoundException;
use Yb\Typesense\Transformers\TypesenseTransformer;

class TypesenseDocumentRepository
{

  /**
   * Collection repository instance
   *
   * @var TypesenseCollectionRepository
   */
  private TypesenseCollectionRepository $collection;

  /**
   * Master transformer instance
   *
   * @var ?TypesenseTransformer
   */
  private ?TypesenseTransformer $transformer = null;

  /**
   * Constructor
   *
   * @param TypesenseCollectionRepository $collection
   * @param ?TypesenseTransformer $transformer Optional master transformer instance
   * @return void
   */
  public function __construct(
    TypesenseCollectionRepository $collection,
    ?TypesenseTransformer $transformer = null
  ) {
    $this->collection = $collection;
    $this->transformer = $transformer;
  }

  /**
   * Set master transformer instance
   *
   * @param TypesenseTransformer $transformer
   * @return self
   */
  public function setTransformer(TypesenseTransformer $transformer): self
  {
    $this->transformer = $transformer;
    return $this;
  }

  /**
   * Get master transformer instance, creating it on first access
   *
   * @return TypesenseTransformer
   */
  public function transformer(): TypesenseTransformer
  {
    return $this->transformer ??= new TypesenseTransformer();
  }

  /**
   * Search the documents of a collection using a built query.
   *
   * @param Query $query The query to run; its collection name is the target.
   * @return array The search result as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function search(Query $query): array
  {
    return $this->searchRaw(
      $query->getCollectionName(),
      $this->transformer()->query()->toSearchParams($query)
    );
  }

  /**
   * Search the documents of a collection with raw Typesense parameters.
   *
   * @param string $collection The collection name.
   * @param array $params The Typesense search parameters.
   * @return array The search result as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function searchRaw(string $collection, array $params): array
  {
    return $this->collection
      ->collection($collection)
      ->documents
      ->search($params);
  }

  /**
   * Run multiple search requests in a single call (`POST /multi_search`).
   *
   * Each Query is rendered into its own search payload and keeps its own
   * collection. Common parameters are sent as URL query parameters, and
   * `union: true` merges every result set into one ranked hit list.
   *
   * @param array<int, Query> $queries One query per search request.
   * @param ?QueryParameter $common Parameters applied to every search.
   * @param bool $union Whether to merge all hits into a single ranked result set.
   * @return array<string, mixed> The Typesense response.
   * @throws QueryProcessingException If the query list or a query parameter is invalid.
   */
  public function multiSearch(
    array $queries,
    ?QueryParameter $common = null,
    bool $union = false
  ): array {
    $payload = ['searches' => $this->transformer()->query()->toMultiSearchParams($queries)];

    if ($union) {
      $payload['union'] = true;
    }

    return $this->collection
      ->connection()
      ->connect()
      ->multiSearch
      ->perform($payload, $common?->toArray() ?? []);
  }

  /**
   * Find a single document by id, returning null when it does not exist.
   *
   * A missing collection still throws: only the document-level 404 is
   * converted to null.
   *
   * @param string $collection The collection name.
   * @param string $id The document id.
   * @return array|null The document as returned by Typesense, or null when missing.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function find(string $collection, string $id): ?array
  {
    try {
      return $this->collection
        ->collection($collection)
        ->documents[$id]
        ->retrieve();
    } catch (TypesenseCollectionNotFoundException $exception) {
      throw $exception;
    } catch (ObjectNotFound) {
      return null;
    }
  }

  /**
   * Find a single document by id or throw when it does not exist.
   *
   * @param string $collection The collection name.
   * @param string $id The document id.
   * @return array The document as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   * @throws TypesenseDocumentNotFoundException If the document does not exist.
   */
  public function findOrFail(string $collection, string $id): array
  {
    return $this->find($collection, $id)
      ?? throw new TypesenseDocumentNotFoundException($collection, $id);
  }

  /**
   * Retrieve every document of a collection.
   *
   * Exports the collection as JSONL and decodes each line, so the whole
   * collection is fetched in one request instead of paginating searches.
   * Optional export parameters (e.g. `filter_by`) narrow the result.
   *
   * @param string $collection The collection name.
   * @param DocumentExportParameter|QueryFilter|array<int, QueryFilter>|null $parameter Optional export options or filter input.
   * @return array<int, array<string, mixed>> The decoded documents.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   * @throws JsonException If an exported line is not valid JSON.
   */
  public function all(string $collection, DocumentExportParameter|QueryFilter|array|null $parameter = null): array
  {
    $export = $this->export($collection, $parameter);

    if (trim($export) === '') {
      return [];
    }

    return array_map(
      static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
      explode("\n", trim($export))
    );
  }

  /**
   * Create a document in a collection.
   *
   * @param string $collection The collection name.
   * @param array $document The document to index.
   * @return array The created document as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function create(string $collection, array $document): array
  {
    return $this->collection
      ->collection($collection)
      ->documents
      ->create($document);
  }

  /**
   * Create or replace a document in a collection.
   *
   * @param string $collection The collection name.
   * @param array $document The document to upsert.
   * @return array The upserted document as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function upsert(string $collection, array $document): array
  {
    return $this->collection
      ->collection($collection)
      ->documents
      ->upsert($document);
  }

  /**
   * Partially update a single document by id.
   *
   * @param string $collection The collection name.
   * @param string $id The document id.
   * @param array $document The fields to merge into the document.
   * @return array The updated document as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function update(string $collection, string $id, array $document): array
  {
    return $this->collection
      ->collection($collection)
      ->documents[$id]
      ->update($document);
  }

  /**
   * Partially update every document matching a filter.
   *
   * @param string $collection The collection name.
   * @param array $document The fields to merge into the matching documents.
   * @param string|QueryFilter|array<int, QueryFilter> $filterBy A raw filter expression, one filter or a list of filters.
   * @return array The update result as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function updateBy(string $collection, array $document, string|QueryFilter|array $filterBy): array
  {
    return $this->collection
      ->collection($collection)
      ->documents
      ->update($document, [
        'filter_by' => $this->transformer()->query()->toFilterExpression($filterBy),
      ]);
  }

  /**
   * Delete a document by id.
   *
   * @param string $collection The collection name.
   * @param string $id The document id.
   * @return array The deleted document as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function delete(string $collection, string $id): array
  {
    return $this->collection
      ->collection($collection)
      ->documents[$id]
      ->delete();
  }

  /**
   * Delete every document matching a filter.
   *
   * @param string $collection The collection name.
   * @param string|QueryFilter|array<int, QueryFilter> $filterBy A raw filter expression, one filter or a list of filters.
   * @return array The deletion result as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function deleteBy(string $collection, string|QueryFilter|array $filterBy): array
  {
    return $this->collection
      ->collection($collection)
      ->documents
      ->delete([
        'filter_by' => $this->transformer()->query()->toFilterExpression($filterBy),
      ]);
  }

  /**
   * Delete every document in a collection.
   *
   * @param string $collection The collection name.
   * @return array The deletion result as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function truncate(string $collection): array
  {
    return $this->collection
      ->collection($collection)
      ->documents
      ->delete(['truncate' => true]);
  }

  /**
   * Import documents in bulk.
   *
   * An empty document list is a no-op: the client cannot decode the empty
   * response an empty payload would produce.
   *
   * @param string $collection The collection name.
   * @param array $documents The documents to import.
   * @param ?DocumentImportParameter $parameter The import options; defaults to upsert with a batch size of 500.
   * @return mixed The per-document results as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function import(
    string $collection,
    array $documents,
    ?DocumentImportParameter $parameter = null
  ): mixed {
    # Nothing to import: the client cannot decode an empty response.
    if ($documents === []) {
      return [];
    }

    $parameter ??= new DocumentImportParameter();

    return $this->collection
      ->collection($collection)
      ->documents
      ->import($documents, $parameter->toArray());
  }

  /**
   * Export documents of a collection as JSONL.
   *
   * Filter objects are compiled into a `filter_by` expression before the
   * export request; a DocumentExportParameter is passed through as-is.
   *
   * @param string $collection The collection name.
   * @param DocumentExportParameter|QueryFilter|array<int, QueryFilter>|null $parameter Optional export options or filter input.
   * @return string The documents in JSONL format.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function export(string $collection, DocumentExportParameter|QueryFilter|array|null $parameter = null): string
  {
    $params = match (true) {
      $parameter instanceof DocumentExportParameter => $parameter->toArray(),
      $parameter === null => [],
      default => ['filter_by' => $parameter],
    };

    # A filter object (from either input shape) is compiled into an expression.
    if (isset($params['filter_by']) && ! is_string($params['filter_by'])) {
      $params['filter_by'] = $this->transformer()->query()->toFilterExpression($params['filter_by']);
    }

    return $this->collection
      ->collection($collection)
      ->documents
      ->export($params);
  }

}
