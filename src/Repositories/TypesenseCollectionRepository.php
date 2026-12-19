<?php


namespace Yb\Typesense\Repositories;

use Yb\Typesense\Data\Schema\Collection;
use Yb\Typesense\Data\Schema\CollectionAlteration;
use Yb\Typesense\Data\Connection\Connection;
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionAlreadyExistsException;
use Yb\Typesense\Exceptions\Schema\TypesenseCollectionNotFoundException;

class TypesenseCollectionRepository
{

  /**
   * Connection instance
   *
   * @var Connection
   */
  private Connection $connection;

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
   * Determine whether a collection with the given name exists.
   *
   * Lists the collection summaries once and matches by name, so callers can
   * check existence without retrieving a collection that may not exist.
   *
   * @param string $name The collection name.
   * @return bool True when the collection exists, false otherwise.
   */
  public function collection(string $name): bool
  {
    foreach ($this->connection->connect()->collections->retrieve() as $collection) {
      if (($collection['name'] ?? null) === $name) {
        return true;
      }
    }

    return false;
  }

  /**
   * Retrieve a collection by name.
   *
   * Verifies the collection exists first (see {@see self::collection()}), then
   * returns its full definition from Typesense.
   *
   * @param string $name The collection name.
   * @return array<string, mixed> The collection definition returned by Typesense.
   * @throws TypesenseCollectionNotFoundException If no collection has that name.
   */
  public function get(string $name): array
  {
    if (! $this->collection($name)) {
      throw new TypesenseCollectionNotFoundException($name);
    }

    return $this->connection
      ->connect()
      ->collections[$name]
      ->retrieve();
  }

  /**
   * Create the collection described by the given schema.
   *
   * The payload comes from the schema itself, so the collection is created exactly
   * as the model declared it. The name must not exist yet (checked with
   * {@see self::collection()}); Typesense also rejects a `reference` field whose
   * target collection has not been created yet.
   *
   * @param Collection $collection The schema to create.
   * @return mixed The created collection as returned by Typesense.
   * @throws TypesenseCollectionAlreadyExistsException If a collection with the same name already exists.
   */
  public function create(Collection $collection): mixed
  {
    if ($this->collection($collection->getName())) {
      throw new TypesenseCollectionAlreadyExistsException($collection->getName());
    }

    return $this->connection
      ->connect()
      ->collections
      ->create($collection->toArray());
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

    return $this->connection
      ->connect()
      ->collections[$name]
      ->update($alterations->toArray());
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

    return $this->connection
      ->connect()
      ->collections[$name]
      ->delete();
  }

}
