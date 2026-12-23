<?php


namespace Yb\Typesense\Repositories;

use Typesense\Collection as TypesenseCollection;
use Yb\Typesense\Data\Connection\Connection;
use Yb\Typesense\Data\Schema\Collection;
use Yb\Typesense\Data\Schema\CollectionAlteration;
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionAlreadyExistsException;
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionNotFoundException;
use Yb\Typesense\Validators\TypesenseSchemaValidator;

class TypesenseCollectionRepository
{

  /**
   * Connection instance
   *
   * @var Connection
   */
  private Connection $connection;

  /**
   * Cached collection existence, keyed by collection name.
   *
   * @var array<string, bool>
   */
  private array $existence = [];

  /**
   * Initialize the repository with the connection it uses to reach Typesense.
   *
   * @param Connection $connection Connection manager that resolves the Typesense client.
   */
  public function __construct(
    Connection $connection
  ) {
    $this->connection = $connection;
  }

  /**
   * Get the connection instance.
   *
   * @return Connection
   */
  public function connection(): Connection
  {
    return $this->connection;
  }

  /**
   * Get the Typesense collection resource for the given name.
   *
   * Verifies the collection exists first, then returns the lightweight
   * client-side handle; no request is sent until one of its operations runs.
   *
   * @param string $name The collection name.
   * @return TypesenseCollection The collection resource.
   * @throws TypesenseCollectionNotFoundException If no collection has that name.
   */
  public function collection(string $name): TypesenseCollection
  {
    if (! $this->exists($name)) {
      throw new TypesenseCollectionNotFoundException($name);
    }

    return $this->connection->connect()->collections[$name];
  }

  /**
   * Retrieve a collection by name.
   *
   * Resolves the collection resource (which verifies existence) and returns
   * its full definition from Typesense.
   *
   * @param string $name The collection name.
   * @return array<string, mixed> The collection definition returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If no collection has that name.
   */
  public function get(string $name): array
  {
    return $this->collection($name)->retrieve();
  }

  /**
   * Create the collection described by the given schema.
   *
   * The payload comes from the schema itself, so the collection is created exactly
   * as the model declared it. The name must not exist yet (checked with
   * {@see self::exists()}); Typesense also rejects a `reference` field whose
   * target collection has not been created yet.
   *
   * @param Collection $collection The schema to create.
   * @return mixed The created collection as returned by Typesense.
   * @throws TypesenseCollectionAlreadyExistsException If a collection with the same name already exists.
   */
  public function create(Collection $collection): mixed
  {
    if ($this->exists($collection->getName())) {
      throw new TypesenseCollectionAlreadyExistsException($collection->getName());
    }

    $created = $this->connection
      ->connect()
      ->collections
      ->create($collection->toArray());

    # The collection now exists; keep the cache truthful.
    $this->existence[$collection->getName()] = true;

    return $created;
  }

  /**
   * Apply field changes to a live collection while keeping its documents.
   *
   * Typesense exposes a single `PATCH` for collections: fields can be added,
   * dropped, or dropped and re-added to change them, and the documents already
   * indexed are re-indexed from what the engine stored rather than thrown away.
   * Everything else about a collection - its `default_sorting_field` above all -
   * is fixed for its lifetime, which is why only a {@see CollectionAlteration}
   * can be passed here.
   *
   * @param string $name The collection name.
   * @param CollectionAlteration $alterations The field changes to send.
   * @return array<string, mixed> The updated collection as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function update(string $name, CollectionAlteration $alterations): array
  {
    $this->get($name);

    return $this->collection($name)->update($alterations->toArray());
  }

  /**
   * Delete a collection and everything indexed in it.
   *
   * Ensures the collection exists first, so deleting a missing name fails with a
   * domain exception instead of a client error.
   *
   * @param string $name The collection name.
   * @return array<string, mixed> The deletion result returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the collection does not exist.
   */
  public function delete(string $name): array
  {
    $this->get($name);

    $deleted = $this->collection($name)->delete();

    # The collection is gone; drop the cached answer.
    unset($this->existence[$name]);

    return $deleted;
  }

  /**
   * Clone a collection's schema, synonyms/curations and optionally its documents.
   *
   * Uses Typesense's `src_name` clone option: the schema, overrides and
   * synonyms are copied; documents are only copied with `copy_documents`.
   *
   * @param string $source The collection to clone.
   * @param string $target The new collection name.
   * @param bool $copyDocuments Whether to copy the documents as well.
   * @return array<string, mixed> The created collection as returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If the source collection does not exist.
   * @throws TypesenseCollectionAlreadyExistsException If the target collection already exists.
   */
  public function clone(string $source, string $target, bool $copyDocuments = false): array
  {
    $this->get($source);

    if ($this->exists($target)) {
      throw new TypesenseCollectionAlreadyExistsException($target);
    }

    $created = $this->connection
      ->connect()
      ->collections
      ->create(
        ['name' => $target],
        [
          'src_name' => $source,
          'copy_documents' => $copyDocuments ? 'true' : 'false',
        ]
      );

    # The collection now exists; keep the cache truthful.
    $this->existence[$target] = true;

    return $created;
  }

  /**
   * List collection summaries with optional pagination and field exclusion.
   *
   * typesense-php 6.1 does not forward query parameters on the list endpoint,
   * so pagination and exclusion are applied client-side after one request.
   *
   * @param int $offset Number of collections to skip.
   * @param int|null $limit Maximum number of collections to return; null returns all.
   * @param array<int, string> $excludeFields Top-level keys to strip (e.g. `fields`).
   * @return array<int, array<string, mixed>> The collection summaries.
   * @throws \InvalidArgumentException If the offset or limit is negative.
   */
  public function list(int $offset = 0, ?int $limit = null, array $excludeFields = []): array
  {
    TypesenseSchemaValidator::validateListPagination($offset, $limit);

    $collections = $this->connection->connect()->collections->retrieve();

    if ($excludeFields !== []) {
      $collections = array_map(
        static function (array $collection) use ($excludeFields): array {
          foreach ($excludeFields as $field) {
            unset($collection[$field]);
          }

          return $collection;
        },
        $collections
      );
    }

    return array_slice($collections, $offset, $limit);
  }

  /**
   * Determine whether a collection with the given name exists.
   *
   * The first lookup lists the collection summaries once; later lookups reuse
   * the cached answer until the collection is created or deleted through this
   * repository.
   *
   * @param string $name The collection name.
   * @return bool True when the collection exists, false otherwise.
   */
  private function exists(string $name): bool
  {
    return $this->existence[$name] ??= $this->fetchExistence($name);
  }

  /**
   * Ask Typesense whether a collection exists.
   *
   * @param string $name The collection name.
   * @return bool True when Typesense lists the collection, false otherwise.
   */
  private function fetchExistence(string $name): bool
  {
    foreach ($this->connection->connect()->collections->retrieve() as $collection) {
      if (($collection['name'] ?? null) === $name) {
        return true;
      }
    }

    return false;
  }

}
