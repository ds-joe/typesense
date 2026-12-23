<?php

namespace Yb\Typesense\Data\Query;

/**
 * Value object representing page-based pagination parameters (`page` and `per_page`)
 * for a Typesense search query.
 *
 * Values are validated by {@see \Yb\Typesense\Validators\TypesenseQueryValidator}
 * when the pagination is added to a query.
 */
class QueryPaginate
{
  /**
   * Number of hits to return per page (`per_page`).
   *
   * @var int
   */
  private int $perPage;

  /**
   * 1-based page number to retrieve (`page`).
   *
   * @var int
   */
  private int $page;

  /**
   * Initialize pagination settings with Typesense defaults.
   *
   * @param int $perPage Number of results per page (1-250).
   * @param int $page    1-based target page number.
   */
  public function __construct(
    int $perPage = 10,
    int $page = 1
  ) {
    $this->setPerPage($perPage);
    $this->setPage($page);
  }

  /**
   * Set the number of hits returned per page (`per_page`).
   *
   * @param int $perPage Number of results per page (1-250).
   * @return self
   */
  public function setPerPage(int $perPage): self
  {
    $this->perPage = $perPage;
    return $this;
  }

  /**
   * Retrieve the configured number of hits per page.
   *
   * @return int
   */
  public function getPerPage(): int
  {
    return $this->perPage;
  }

  /**
   * Set the 1-based target page number (`page`).
   *
   * @param int $page 1-based page number.
   * @return self
   */
  public function setPage(int $page): self
  {
    $this->page = $page;
    return $this;
  }

  /**
   * Retrieve the configured 1-based page number.
   *
   * @return int
   */
  public function getPage(): int
  {
    return $this->page;
  }

  /**
   * Serialize the pagination object into Typesense query parameters.
   *
   * @return array{page: int, per_page: int}
   */
  public function toArray(): array
  {
    return [
      'page' => $this->page,
      'per_page' => $this->perPage,
    ];
  }
}
