# yb/typesense Documentation

Welcome to the documentation for **`yb/typesense`**, a strongly typed PHP 8.4 client wrapper around the official [`typesense/typesense-php`](https://github.com/typesense/typesense-php) SDK.

Every public class, enum, exception, validator, transformer, repository, and DTO in `src/` has its own dedicated page with real-world PHP examples, expected array outputs, shared-method links, and a clickable method reference table.

## Architecture at a Glance

<figure class="doc-diagram">
  <svg viewBox="0 0 760 210" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="yb/typesense architecture overview">
    <defs>
      <marker id="arr-idx" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
        <path d="M 0 0 L 10 5 L 0 10 z" fill="var(--diagram-line)"/>
      </marker>
    </defs>
    <rect x="20" y="75" width="145" height="60" rx="10" fill="var(--diagram-node-accent)" stroke="var(--diagram-border-accent)" stroke-width="1.8"/>
    <text x="92" y="102" text-anchor="middle" font-size="14" font-weight="700" fill="var(--diagram-text)">Typesense</text>
    <text x="92" y="121" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Facade Entry Point</text>
    <line x1="165" y1="90" x2="228" y2="48" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-idx)"/>
    <line x1="165" y1="105" x2="228" y2="105" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-idx)"/>
    <line x1="165" y1="120" x2="228" y2="162" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-idx)"/>
    <rect x="235" y="18" width="185" height="52" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="327" y="41" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">Connection</text>
    <text x="327" y="58" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">ConnectionConfig → Client</text>
    <rect x="235" y="80" width="185" height="52" rx="9" fill="var(--diagram-node-alt)" stroke="var(--diagram-border-blue)" stroke-width="1.5"/>
    <text x="327" y="103" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">TypesenseRepository</text>
    <text x="327" y="120" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">collection() &amp; document()</text>
    <rect x="235" y="142" width="185" height="52" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="327" y="165" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">Validator &amp; Transformer</text>
    <text x="327" y="182" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Assert &amp; Compile Params</text>
    <line x1="420" y1="106" x2="488" y2="62" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-idx)"/>
    <line x1="420" y1="106" x2="488" y2="148" stroke="var(--diagram-line)" stroke-width="1.5" marker-end="url(#arr-idx)"/>
    <rect x="495" y="28" width="240" height="58" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="615" y="53" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">CollectionRepository</text>
    <text x="615" y="71" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Collection · Field · CollectionAlteration</text>
    <rect x="495" y="122" width="240" height="58" rx="9" fill="var(--diagram-node)" stroke="var(--diagram-border)" stroke-width="1.5"/>
    <text x="615" y="147" text-anchor="middle" font-size="13" font-weight="700" fill="var(--diagram-text)">DocumentRepository</text>
    <text x="615" y="165" text-anchor="middle" font-size="11" fill="var(--diagram-muted)">Query · Filters · Sort · Import / Export</text>
  </svg>
  <figcaption>High-level flow from the <code>Typesense</code> facade to repositories, validators, transformers, and DTOs.</figcaption>
</figure>

## Start Reading

<div class="card-grid">
  <a class="doc-card" href="getting-started.html">
    <div class="doc-card-title">Getting Started</div>
    <div class="doc-card-desc">Requirements, installation, configuration arrays, and bootstrapping the client.</div>
  </a>
  <a class="doc-card" href="collections.html">
    <div class="doc-card-title">Collections</div>
    <div class="doc-card-desc">Define schemas with Field &amp; Collection, create, alter (PATCH), clone, and delete.</div>
  </a>
  <a class="doc-card" href="documents.html">
    <div class="doc-card-title">Documents</div>
    <div class="doc-card-desc">CRUD, bulk JSONL import/export, search, and multi-search operations.</div>
  </a>
  <a class="doc-card" href="queries.html">
    <div class="doc-card-title">Queries</div>
    <div class="doc-card-desc">Fluent Query builder with filters, sorting, highlighting, grouping, and pagination.</div>
  </a>
  <a class="doc-card" href="relationships.html">
    <div class="doc-card-title">Relationships</div>
    <div class="doc-card-desc">Visual guide to foreign key references, joined filters, sorts, and merge strategies.</div>
  </a>
  <a class="doc-card" href="validation-and-transformation.html">
    <div class="doc-card-title">Validation &amp; Transformation</div>
    <div class="doc-card-desc">How assertions, parameter compilation, and domain exceptions work together.</div>
  </a>
</div>

## Recommended Reading Order

1. **[Getting Started](getting-started.md)** — configure `ConnectionConfig`, `Connection`, and `Typesense`.
2. **[Collections](collections.md)** — model schemas with `Collection`, `Field`, and `CollectionAlteration`.
3. **[Documents](documents.md)** — index, upsert, search, import, and export documents.
4. **[Queries](queries.md)** — master the fluent `Query` builder and its value objects.
5. **[Relationships](relationships.md)** — join related collections with `QueryRelation` and merge strategies.
6. **[Validation & Transformation](validation-and-transformation.md)** — understand validation contracts and error handling.
7. **[Enums & Class Index](enums-and-reference.md)** — browse all 37 classes, enums, and exceptions in one table.

## Conventions Used in These Docs

- **Blue type pills** like `Connection` or `QueryFilter` are clickable links directly to that class's dedicated documentation page.
- **Shared methods** such as `connection()` or `transformer()` are documented **once** on their owning class page; subclasses and consumers link back instead of duplicating the docs.
- **Representative server outputs** are clearly labeled when showing array responses returned by a live Typesense server.
- All examples use placeholder credentials (`YOUR_API_KEY`, `localhost`, `8108`).
