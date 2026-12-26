# Queries

The fluent `Query` builder records typed search options into a `QueryParameter` bag. Nothing is sent to Typesense until you pass the query to `TypesenseDocumentRepository::search()` or `multiSearch()`.

## Complex Query Compilation Flow

<figure class="doc-diagram">
  <svg viewBox="0 0 760 220" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Query compilation pipeline">
    <defs>
      <marker id="arr-q" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
        <path d="M 0 0 L 10 5 L 0 10 z" fill="var(--diagram-line)"/>
      </marker>
    </defs>
    <rect x="16" y="26" width="150" height="72" rx="9" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.6"/>
    <text x="91" y="52" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">Query Builder</text>
    <text x="91" y="70" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">search · filterBy · sortBy</text>
    <text x="91" y="84" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">with · paginate · groupBy</text>
    <line x1="166" y1="62" x2="202" y2="62" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-q)"/>
    <rect x="208" y="26" width="150" height="72" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="283" y="52" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">QueryParameter</text>
    <text x="283" y="70" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">Stores typed DTOs keyed</text>
    <text x="283" y="84" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">by QueryParameterEnum</text>
    <line x1="358" y1="62" x2="394" y2="62" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-q)"/>
    <rect x="400" y="26" width="165" height="72" rx="9" fill="var(--diagram-node-accent)" stroke="var(--diagram-border-accent)" stroke-width="1.5"/>
    <text x="482" y="50" text-anchor="middle" font-size="12.5" font-weight="700" fill="var(--diagram-text)">QueryTransformer</text>
    <text x="482" y="67" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">Calls QueryValidator first</text>
    <text x="482" y="82" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">Outputs flat array params</text>
    <line x1="565" y1="62" x2="601" y2="62" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-q)"/>
    <rect x="607" y="26" width="138" height="72" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="676" y="52" text-anchor="middle" font-size="12.5" font-weight="700" fill="var(--diagram-text)">DocumentRepo</text>
    <text x="676" y="70" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">searchRaw() → HTTP</text>
    <text x="676" y="84" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">Typesense API</text>
    <rect x="16" y="136" width="549" height="58" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.4" stroke-dasharray="5 4"/>
    <text x="290" y="161" text-anchor="middle" font-size="12.5" font-weight="700" fill="var(--diagram-text)">TypesenseQueryValidator (assertions only — returns void)</text>
    <text x="290" y="179" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Throws QueryProcessingException on invalid term, missing query_by, &gt;3 sorts, bad range, or per_page outside 1–250</text>
    <line x1="91" y1="136" x2="91" y2="104" stroke="var(--diagram-line)" stroke-width="1.2" stroke-dasharray="3 3" marker-end="url(#arr-q)"/>
    <line x1="482" y1="136" x2="482" y2="104" stroke="var(--diagram-line)" stroke-width="1.2" stroke-dasharray="3 3" marker-end="url(#arr-q)"/>
    <rect x="607" y="136" width="138" height="58" rx="9" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.4"/>
    <text x="676" y="161" text-anchor="middle" font-size="12" font-weight="700" fill="var(--diagram-text)">array Response</text>
    <text x="676" y="179" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">found, hits, page…</text>
    <line x1="676" y1="98" x2="676" y2="130" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-q)"/>
  </svg>
  <figcaption>From fluent <code>Query</code> calls to validated flat parameters, HTTP execution, and Typesense array output.</figcaption>
</figure>

## Complete Query Example

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Data\Query\QueryRelation;
use Yb\Typesense\Data\Query\QuerySearch;
use Yb\Typesense\Data\Query\QuerySort;
use Yb\Typesense\Enums\Query\QueryFilterConditionEnum;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;
use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;
use Yb\Typesense\Enums\Query\QuerySearchTypeEnum;
use Yb\Typesense\Enums\Query\QuerySortTypeEnum;

$query = (new Query('products'))
    ->search(new QuerySearch('wireless', [QuerySearchTypeEnum::DEFAULT, QuerySearchTypeEnum::EXACT]))
    ->queryBy(['title', 'brand'])
    ->queryByWeights([5, 2])
    ->filterBy(new QueryFilter('in_stock', true, QueryFilterTypeEnum::EXACT))
    ->filterBy(new QueryFilter('price', [20, 150], QueryFilterTypeEnum::RANGE, QueryFilterConditionEnum::AND))
    ->with(new QueryRelation('countries', ['name', 'code'], QueryIncludeStrategyEnum::NEST))
    ->sortBy(new QuerySort('price', QuerySortTypeEnum::ASC))
    ->excludeFields(['internal_notes'])
    ->highlightFields(['title'])
    ->highlightStartTag('<mark>')
    ->highlightEndTag('</mark>')
    ->snippetThreshold(30)
    ->enableHighlightV1(true)
    ->paginate(new QueryPaginate(perPage: 15, page: 1));

$params = $typesense->transformer()->query()->toSearchParams($query);
```

**Compiled Typesense parameters:**

```php
[
    'q' => 'wireless',
    'prefix' => 'true,false',
    'query_by' => 'title,brand',
    'query_by_weights' => '5,2',
    'filter_by' => 'in_stock:=true && price:[20..150]',
    'sort_by' => 'price:asc',
    'include_fields' => '$countries(name,code, strategy:nest)',
    'exclude_fields' => 'internal_notes',
    'highlight_fields' => 'title',
    'highlight_start_tag' => '<mark>',
    'highlight_end_tag' => '</mark>',
    'snippet_threshold' => 30,
    'enable_highlight_v1' => true,
    'page' => 1,
    'per_page' => 15,
]
```

## Filter Precedence (`AND` / `OR`)

`AND` binds tighter than `OR`. Multi-fragment `AND` groups are automatically wrapped in parentheses:

<figure class="doc-diagram">
  <svg viewBox="0 0 740 155" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Filter AND/OR precedence diagram">
    <rect x="20" y="24" width="145" height="44" rx="8" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.4"/>
    <text x="92" y="50" text-anchor="middle" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">status:=active</text>
    <text x="190" y="50" text-anchor="middle" font-size="12" font-weight="700" fill="var(--brand)">AND</text>
    <rect x="215" y="24" width="145" height="44" rx="8" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.4"/>
    <text x="287" y="50" text-anchor="middle" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">price:[50..200]</text>
    <text x="386" y="50" text-anchor="middle" font-size="12" font-weight="700" fill="var(--type-blue)">OR</text>
    <rect x="412" y="24" width="150" height="44" rx="8" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.4"/>
    <text x="487" y="50" text-anchor="middle" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">featured:=true</text>
    <rect x="20" y="92" width="542" height="42" rx="8" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.4"/>
    <text x="291" y="118" text-anchor="middle" font-size="12.5" font-weight="700" font-family="var(--font-mono)" fill="var(--type-blue)">(status:=active &amp;&amp; price:[50..200]) || featured:=true</text>
  </svg>
  <figcaption>How <code>TypesenseQueryTransformer::toFilterExpression()</code> groups <code>AND</code> runs inside parentheses when joined by <code>OR</code>.</figcaption>
</figure>

```php
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Enums\Query\QueryFilterConditionEnum;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

$expr = $typesense->transformer()->query()->toFilterExpression([
    new QueryFilter('category', 'Keyboards & Mice', QueryFilterTypeEnum::EXACT),
    new QueryFilter('price', [50, 200], QueryFilterTypeEnum::RANGE, QueryFilterConditionEnum::AND),
    new QueryFilter('featured', true, QueryFilterTypeEnum::EXACT, QueryFilterConditionEnum::OR),
]);

# '(category:=`Keyboards & Mice` && price:[50..200]) || featured:=true'
```

## Pagination, Grouping & Conditional Chaining

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryFilter;
use Yb\Typesense\Data\Query\QueryPaginate;
use Yb\Typesense\Enums\Query\QueryFilterTypeEnum;

$category = $_GET['category'] ?? null;

$query = (new Query('products'))
    ->groupBy('category')
    ->groupLimit(3)
    ->groupMissingValues(true)
    ->groupMaxCandidates(100)
    # Offset/limit and paginate are mutually exclusive; the last call wins:
    ->offset(20)->limit(10)
    ->paginate(new QueryPaginate(perPage: 10, page: 3))
    ->when($category, function (Query $q, string $cat): void {
        $q->filterBy(new QueryFilter('category', $cat, QueryFilterTypeEnum::EXACT));
    });
```

## Related Classes

- `Query` · `QueryParameter` · `QuerySearch` · `QueryFilter` · `QuerySort` · `QueryInclude` · `QueryRelation` · `QueryPaginate`
- `TypesenseQueryTransformer` · `TypesenseQueryValidator`
