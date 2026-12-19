<?php


namespace Yb\Typesense\Repositories;

use Yb\Typesense\Data\Schema\Connection;

class TypesenseRepository
{

  /**
   * Connection instance
   *
   * @var Connection
   */
  private Connection $connection;

  /**
   * Collection repository instance
   *
   * @var ?TypesenseCollectionRepository
   */
  private ?TypesenseCollectionRepository $collection = null;

  /**
   * Constructor
   *
   * @param Connection $connection
   * @param ?TypesenseCollectionRepository $collection Optional collection repository instance
   * @return void
   */
  public function __construct(
    Connection $connection,
    ?TypesenseCollectionRepository $collection = null
  ) {
    $this->connection = $connection;
    $this->collection = $collection;
  }

  /**
   * Set connection instance
   *
   * @param Connection $connection
   * @return self
   */
  public function setConnection(Connection $connection): self
  {
    $this->connection = $connection;
    return $this;
  }

  /**
   * Get connection instance
   *
   * @return Connection
   */
  public function connection(): Connection
  {
    return $this->connection;
  }

  /**
   * Set collection repository instance
   *
   * @param TypesenseCollectionRepository $collection
   * @return self
   */
  public function setCollection(TypesenseCollectionRepository $collection): self
  {
    $this->collection = $collection;
    return $this;
  }

  /**
   * Get collection repository instance, creating it on first access
   *
   * @return TypesenseCollectionRepository
   */
  public function collection(): TypesenseCollectionRepository
  {
    return $this->collection ??= new TypesenseCollectionRepository($this->connection);
  }

}
