<?php

namespace Yb\Typesense\Data\Query;

use Yb\Typesense\Enums\Query\QueryParameterEnum;

/**
 * Container for Typesense search query parameters.
 *
 * Accepts {@see QueryParameterEnum} cases and renders the exact associative
 * array expected by the Typesense search endpoint via {@see self::toArray()}.
 */
class QueryParameter
{
  /**
   * Query parameters.
   *
   * @var array<string, mixed>
   */
  private array $parameters = [];

  /**
   * Set a query parameter value.
   *
   * Passing `null` removes the parameter.
   *
   * @param QueryParameterEnum $key
   * @param mixed              $value
   * @return self
   */
  public function set(QueryParameterEnum $key, mixed $value): self
  {
    if ($value === null) {
      return $this->remove($key);
    }
    $this->parameters[$key->value] = $value;
    return $this;
  }

  /**
   * Retrieve a query parameter value.
   *
   * @param QueryParameterEnum $key
   * @param mixed              $default
   * @return mixed
   */
  public function get(QueryParameterEnum $key, mixed $default = null): mixed
  {
    return $this->parameters[$key->value] ?? $default;
  }

  /**
   * Determine whether a query parameter is currently set.
   *
   * @param QueryParameterEnum $key
   * @return bool
   */
  public function has(QueryParameterEnum $key): bool
  {
    return array_key_exists($key->value, $this->parameters);
  }

  /**
   * Remove a query parameter.
   *
   * @param QueryParameterEnum $key
   * @return self
   */
  public function remove(QueryParameterEnum $key): self
  {
    unset($this->parameters[$key->value]);
    return $this;
  }

  /**
   * Merge another parameter container or enum-backed values into this instance.
   *
   * @param self|array<string, mixed> $parameters
   * @return self
   */
  public function merge(self|array $parameters): self
  {
    $items = $parameters instanceof self ? $parameters->parameters : $parameters;

    foreach ($items as $key => $value) {
      $this->set(QueryParameterEnum::from((string) $key), $value);
    }

    return $this;
  }

  /**
   * Clear all configured query parameters.
   *
   * @return self
   */
  public function reset(): self
  {
    $this->parameters = [];

    return $this;
  }

  /**
   * Render the configured parameters exactly as stored.
   *
   * Unlike {@see self::toRawArray()}, no default `q` is injected. Use this for
   * plain parameter bags such as the common options of a multi-search.
   *
   * @return array<string, mixed>
   */
  public function toArray(): array
  {
    return $this->parameters;
  }

  /**
   * Render the configured parameters as a raw Typesense search payload.
   *
   * This is an internal escape hatch: values are stored as objects
   * ({@see QuerySearch}, {@see QueryFilter}, {@see QuerySort}, {@see QueryInclude},
   * {@see QueryPaginate}) and are only rendered into their Typesense string
   * forms by {@see \Yb\Typesense\Transformers\TypesenseQueryTransformer::toSearchParams()}.
   * Do not send this array to Typesense directly.
   *
   * Defaults `q` to `*` when omitted so filter-only or sort-only queries
   * remain valid against the Typesense search endpoint.
   *
   * @return array<string, mixed>
   */
  public function toRawArray(): array
  {
    return [
      QueryParameterEnum::QUERY->value => '*',
      ...array_filter(
        $this->parameters,
        static fn(mixed $value): bool => $value !== null,
      ),
    ];
  }
}
