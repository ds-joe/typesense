<?php


namespace Yb\Typesense\Repositories;

use Yb\Typesense\Data\Connection\Connection;

class TypesenseDocumentRepository
{

  /**
   * Connection instance
   *
   * @var Connection
   */
  private Connection $connection;

  /**
   * Constructor
   *
   * @param Connection $connection
   * @return void
   */
  public function __construct(
    Connection $connection
  ) {
    $this->connection = $connection;
  }

}
