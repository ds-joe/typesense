<?php

namespace Yb\Typesense\Tests;

use PHPUnit\Framework\TestCase;
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;
use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;
use Yb\Typesense\Enums\Query\QuerySortTypeEnum;
use Yb\Typesense\Exceptions\Query\QueryProcessingException;
use Yb\Typesense\Transformers\TypesenseQueryTransformer;

class TypesenseQueryTransformerTest extends TestCase
{
  private TypesenseQueryTransformer $transformer;

  protected function setUp(): void
  {
    $this->transformer = new TypesenseQueryTransformer();
  }

  public function test_it_renders_a_browse_query_by_default(): void
  {
    $this->assertSame(
      ['q' => '*'],
      $this->transformer->toSearchParams(new Query('users'))
    );
  }

  public function test_it_renders_a_search_term_with_prefix_mode(): void
  {
    $query = (new Query('users'))->search('john')->queryBy('username');

    $this->assertSame(
      ['q' => 'john', 'prefix' => true, 'query_by' => 'username'],
      $this->transformer->toSearchParams($query)
    );
  }

  public function test_it_renders_exact_search_without_prefix(): void
  {
    $query = (new Query('users'))->search('john', QuerySearchTypeEnum::EXACT)->queryBy('username');

    $this->assertSame(
      ['q' => 'john', 'prefix' => false, 'query_by' => 'username'],
      $this->transformer->toSearchParams($query)
    );
  }

  public function test_it_requires_query_by_when_a_term_is_given(): void
  {
    $this->expectException(QueryProcessingException::class);

    $this->transformer->toSearchParams((new Query('users'))->search('john'));
  }

  public function test_it_renders_query_by_fields_in_priority_order(): void
  {
    $query = (new Query('users'))->search('john')->queryBy(['username', 'email']);

    $this->assertSame('username,email', $this->transformer->toSearchParams($query)['query_by']);
  }

  public function test_it_renders_every_filter_type_with_conditions(): void
  {
    $query = (new Query('users'))
      ->filterBy('name', 'jo')
      ->filterBy('status', 'active', QueryFilterTypeEnum::EXACT)
      ->filterBy('age', [18, 30], QueryFilterTypeEnum::RANGE)
      ->orFilterBy('role', ['admin', 'editor'], QueryFilterTypeEnum::IN);

    $this->assertSame(
      'name:jo* && status:=active && age:[18..30] || role:[admin,editor]',
      $this->transformer->toSearchParams($query)['filter_by']
    );
  }

  public function test_it_renders_boolean_filter_values(): void
  {
    $query = (new Query('users'))->filterBy('active', true, QueryFilterTypeEnum::EXACT);

    $this->assertSame('active:=true', $this->transformer->toSearchParams($query)['filter_by']);
  }

  public function test_it_rejects_invalid_range_filters(): void
  {
    $this->expectException(QueryProcessingException::class);

    $query = (new Query('users'))->filterBy('age', [18], QueryFilterTypeEnum::RANGE);

    $this->transformer->toSearchParams($query);
  }

  public function test_it_renders_sorts_in_order(): void
  {
    $query = (new Query('users'))
      ->sortBy('created_at', QuerySortTypeEnum::DESC)
      ->sortBy('name');

    $this->assertSame('created_at:desc,name:asc', $this->transformer->toSearchParams($query)['sort_by']);
  }

  public function test_it_renders_include_fields_with_strategies(): void
  {
    $query = (new Query('users'))
      ->include('title')
      ->include('$countries(name)', QueryIncludeStrategyEnum::MERGE);

    $this->assertSame(
      'title,$countries(name, strategy:merge)',
      $this->transformer->toSearchParams($query)['include_fields']
    );
  }

  public function test_it_expands_pagination(): void
  {
    $query = (new Query('users'))->paginate(15, 2);

    $this->assertSame(
      ['q' => '*', 'page' => 2, 'per_page' => 15],
      $this->transformer->toSearchParams($query)
    );
  }

  public function test_it_renders_limit_and_offset(): void
  {
    $query = (new Query('users'))->offset(20)->limit(10);

    $this->assertSame(
      ['q' => '*', 'offset' => 20, 'limit' => 10],
      $this->transformer->toSearchParams($query)
    );
  }

  public function test_it_renders_a_full_golden_query(): void
  {
    $query = (new Query('users'))
      ->search('john', QuerySearchTypeEnum::EXACT)
      ->queryBy(['username', 'email'])
      ->filterBy('status', 'active', QueryFilterTypeEnum::EXACT)
      ->orFilterBy('role', ['admin', 'editor'], QueryFilterTypeEnum::IN)
      ->sortBy('created_at', QuerySortTypeEnum::DESC)
      ->include('username')
      ->paginate(15, 2);

    $this->assertSame(
      [
        'q' => 'john',
        'prefix' => false,
        'query_by' => 'username,email',
        'filter_by' => 'status:=active || role:[admin,editor]',
        'sort_by' => 'created_at:desc',
        'include_fields' => 'username',
        'page' => 2,
        'per_page' => 15,
      ],
      $this->transformer->toSearchParams($query)
    );
  }
}
