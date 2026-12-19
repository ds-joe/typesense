<?php

namespace Yb\Typesense\Data\Query;

use InvalidArgumentException;

/**
 * Value object representing page-based pagination parameters (`page` and `per_page`)
 * for a Typesense search query.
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
   * @throws InvalidArgumentException If page or perPage is less than 1, or perPage exceeds 250.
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
   * @throws InvalidArgumentException If perPage is outside Typesense's allowed range (1-250).
   */
  public function setPerPage(int $perPage): self
  {
    if ($perPage < 1 || $perPage > 250) {
      throw new InvalidArgumentException('Typesense per_page must be between 1 and 250.');
    }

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
   * @throws InvalidArgumentException If page is less than 1.
   */
  public function setPage(int $page): self
  {
    if ($page < 1) {
      throw new InvalidArgumentException('Typesense page must be greater than or equal to 1.');
    }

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
