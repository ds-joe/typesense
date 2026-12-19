<?php


namespace Yb\Typesense\Repositories;

use Yb\Typesense\Data\Connection\Connection;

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
   * Document repository instance
   *
   * @var ?TypesenseDocumentRepository
   */
  private ?TypesenseDocumentRepository $document = null;

  /**
   * Constructor
   *
   * @param Connection $connection
   * @param ?TypesenseCollectionRepository $collection Optional collection repository instance
   * @param ?TypesenseDocumentRepository $document Optional document repository instance
   * @return void
   */
  public function __construct(
    Connection $connection,
    ?TypesenseCollectionRepository $collection = null,
    ?TypesenseDocumentRepository $document = null
  ) {
    $this->connection = $connection;
    $this->collection = $collection;
    $this->document = $document;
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

  /**
   * Set document repository instance
   *
   * @param TypesenseDocumentRepository $document
   * @return self
   */
  public function setDocument(TypesenseDocumentRepository $document): self
  {
    $this->document = $document;
    return $this;
  }

  /**
   * Get document repository instance, creating it on first access
   *
   * @return TypesenseDocumentRepository
   */
  public function document(): TypesenseDocumentRepository
  {
    return $this->document ??= new TypesenseDocumentRepository($this->collection());
  }

}
