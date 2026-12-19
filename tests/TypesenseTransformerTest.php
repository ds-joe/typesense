<?php

namespace Yb\Typesense\Tests;

use PHPUnit\Framework\TestCase;
use Yb\Typesense\Transformers\TypesenseQueryTransformer;
use Yb\Typesense\Transformers\TypesenseTransformer;

class TypesenseTransformerTest extends TestCase
{
  public function test_it_lazily_resolves_the_query_transformer(): void
  {
    $transformer = new TypesenseTransformer();

    $this->assertInstanceOf(TypesenseQueryTransformer::class, $transformer->query());
    $this->assertSame($transformer->query(), $transformer->query());
  }

  public function test_it_accepts_an_injected_query_transformer(): void
  {
    $query = new TypesenseQueryTransformer();
    $transformer = new TypesenseTransformer($query);

    $this->assertSame($query, $transformer->query());
  }

  public function test_it_replaces_the_query_transformer(): void
  {
    $query = new TypesenseQueryTransformer();
    $transformer = new TypesenseTransformer();

    $this->assertSame($transformer, $transformer->setQuery($query));
    $this->assertSame($query, $transformer->query());
  }
}
