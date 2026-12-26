# Relationships

Typesense supports relational joins between collections using foreign key references (`reference: '<target_collection>.<target_field>'`). This guide walks through the full lifecycle from schema declaration to loading joined documents.

## 1. Schema Reference Diagram

The target collection (`countries`) **must exist before** creating the referencing collection (`products`).

<figure class="doc-diagram">
  <svg viewBox="0 0 760 215" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Foreign key reference schema between products and countries">
    <defs>
      <marker id="arr-rel" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
        <path d="M 0 0 L 10 5 L 0 10 z" fill="var(--diagram-border-blue)"/>
      </marker>
    </defs>
    <!-- products table -->
    <rect x="30" y="25" width="270" height="160" rx="10" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.6"/>
    <rect x="30" y="25" width="270" height="36" rx="10" fill="var(--diagram-node-accent)" stroke="var(--diagram-border-accent)" stroke-width="1.4"/>
    <text x="165" y="48" text-anchor="middle" font-size="13.5" font-weight="700" fill="var(--diagram-text)">products (child)</text>
    <text x="50" y="84" font-size="12" fill="var(--diagram-text)" font-family="var(--font-mono)">id : string</text>
    <text x="50" y="108" font-size="12" fill="var(--diagram-text)" font-family="var(--font-mono)">title : string (searchable)</text>
    <text x="50" y="132" font-size="12" fill="var(--diagram-text)" font-family="var(--font-mono)">price : float (facet)</text>
    <rect x="42" y="146" width="246" height="28" rx="6" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.2"/>
    <text x="52" y="164" font-size="11.5" font-weight="700" fill="var(--type-blue)" font-family="var(--font-mono)">country_id → countries.id</text>
    <!-- arrow -->
    <path d="M 300 160 C 370 160, 390 80, 456 80" fill="none" stroke="var(--diagram-border-blue)" stroke-width="2" marker-end="url(#arr-rel)"/>
    <text x="380" y="104" text-anchor="middle" font-size="11" font-weight="600" fill="var(--type-blue)">reference</text>
    <!-- countries table -->
    <rect x="462" y="25" width="268" height="145" rx="10" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.6"/>
    <rect x="462" y="25" width="268" height="36" rx="10" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.4"/>
    <text x="596" y="48" text-anchor="middle" font-size="13.5" font-weight="700" fill="var(--diagram-text)">countries (parent — create first)</text>
    <rect x="474" y="68" width="244" height="26" rx="6" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.2"/>
    <text x="484" y="85" font-size="11.5" font-weight="700" fill="var(--type-blue)" font-family="var(--font-mono)">id : string (target key)</text>
    <text x="484" y="114" font-size="12" fill="var(--diagram-text)" font-family="var(--font-mono)">code : string (facet)</text>
    <text x="484" y="138" font-size="12" fill="var(--diagram-text)" font-family="var(--font-mono)">name : string (sortable)</text>
  </svg>
  <figcaption>A child collection links to a parent collection via <code>Field(..., reference: 'countries.id')</code>.</figcaption>
</figure>

## 2. Creating Related Collections

```php
use Yb\Typesense\Data\Schema\Collection;
use Yb\Typesense\Data\Schema\Field;
use Yb\Typesense\Enums\Schema\FieldTypeEnum;

$repo = $typesense->repository()->collection();

# 1. Create parent first
$repo->create(new Collection('countries', [
    new Field('code', FieldTypeEnum::STRING, facet: true),
    new Field('name', FieldTypeEnum::STRING, searchable: true, sortable: true),
]));

# 2. Create child with foreign key reference
$repo->create(new Collection('products', [
    new Field('title', FieldTypeEnum::STRING, searchable: true),
    new Field('price', FieldTypeEnum::FLOAT),
    new Field('country_id', FieldTypeEnum::STRING, reference: 'countries.id'),
]));
```

## 3. Merge Strategies Visualized

When loading joined fields via `Query::with(new QueryRelation(...))`, `QueryIncludeStrategyEnum` controls how Typesense shapes the returned document:

<figure class="doc-diagram">
  <svg viewBox="0 0 760 196" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Comparison of MERGE, NEST, and NEST_ARRAY strategies">
    <!-- MERGE -->
    <rect x="16" y="18" width="232" height="158" rx="10" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="132" y="42" text-anchor="middle" font-size="12.5" font-weight="700" fill="var(--type-blue)">strategy:merge</text>
    <text x="32" y="70" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">'id' => '1',</text>
    <text x="32" y="90" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">'title' => 'Keyboard',</text>
    <text x="32" y="114" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">'name' => 'Germany',</text>
    <text x="32" y="134" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">'code' => 'DE',</text>
    <text x="132" y="162" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">Flattens onto root hit</text>
    <!-- NEST -->
    <rect x="264" y="18" width="232" height="158" rx="10" fill="var(--diagram-node)" stroke="var(--diagram-border-blue)" stroke-width="1.5"/>
    <text x="380" y="42" text-anchor="middle" font-size="12.5" font-weight="700" fill="var(--type-blue)">strategy:nest</text>
    <text x="280" y="70" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">'id' => '1',</text>
    <text x="280" y="90" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">'title' => 'Keyboard',</text>
    <text x="280" y="112" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">'countries' => [</text>
    <text x="294" y="130" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">'name' => 'Germany', 'code' => 'DE'</text>
    <text x="280" y="146" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">],</text>
    <text x="380" y="164" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">Nested object by collection</text>
    <!-- NEST_ARRAY -->
    <rect x="512" y="18" width="232" height="158" rx="10" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="628" y="42" text-anchor="middle" font-size="12.5" font-weight="700" fill="var(--type-blue)">strategy:nest_array</text>
    <text x="528" y="70" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">'id' => '1',</text>
    <text x="528" y="90" font-size="11.5" font-family="var(--font-mono)" fill="var(--diagram-text)">'title' => 'Keyboard',</text>
    <text x="528" y="112" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">'countries' => [[</text>
    <text x="542" y="130" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">'name' => 'Germany', 'code' => 'DE'</text>
    <text x="528" y="146" font-size="11.5" font-family="var(--font-mono)" fill="var(--type-blue)">]],</text>
    <text x="628" y="164" text-anchor="middle" font-size="10.5" fill="var(--diagram-muted)">List of nested objects (1:N)</text>
  </svg>
  <figcaption>How <code>QueryIncludeStrategyEnum</code> shapes joined data inside each returned hit.</figcaption>
</figure>

## 4. Loading Joined Documents

```php
use Yb\Typesense\Data\Query\Query;
use Yb\Typesense\Data\Query\QueryInclude;
use Yb\Typesense\Data\Query\QueryRelation;
use Yb\Typesense\Enums\Query\QueryIncludeStrategyEnum;

$query = (new Query('products'))
    ->include(new QueryInclude('*'))
    ->with(new QueryRelation('countries', ['name', 'code'], QueryIncludeStrategyEnum::NEST));

$result = $typesense->repository()->document()->search($query);
```

**Expected output** *(representative Typesense server response)*:

```php
# Representative Typesense server response
[
    'found' => 1,
    'hits' => [
        [
            'document' => [
                'id' => '101',
                'title' => 'Mechanical Keyboard',
                'price' => 129.99,
                'country_id' => 'de',
                'countries' => [
                    'name' => 'Germany',
                    'code' => 'DE',
                ],
            ],
        ],
    ],
]
```

### Sorting Across a Join

Because `TypesenseQueryTransformer::toSortExpression()` always formats `QuerySort` as `field:direction`, use `searchRaw()` for Typesense's `$countries(name:asc)` join-sort syntax:

```php
$result = $typesense->repository()->document()->searchRaw('products', [
    'q' => '*',
    'include_fields' => '*,$countries(name,code, strategy:nest)',
    'sort_by' => '$countries(name:asc)',
]);
```

## Related Classes

- `QueryRelation` · `QueryInclude` · `QueryIncludeStrategyEnum` · `Field`
