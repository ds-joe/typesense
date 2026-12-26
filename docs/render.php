<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Highlight\Highlighter;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

$docsDir = __DIR__;
$outDir = dirname(__DIR__) . '/build/docs';
$assetsOut = $outDir . '/assets';

# Ensure output directories exist.
if (!is_dir($assetsOut) && !mkdir($assetsOut, 0777, true) && !is_dir($assetsOut)) {
  fwrite(STDERR, "Failed to create output directory: {$assetsOut}\n");
  exit(1);
}

# Copy static assets.
foreach (glob($docsDir . '/assets/*') ?: [] as $asset) {
  if (is_file($asset)) {
    copy($asset, $assetsOut . '/' . basename($asset));
  }
}

# Canonical sidebar navigation (order also drives Previous / Next pager).
# Guides come first with friendly topic names; class reference pages sit at the end.
$navGroups = [
  'Guides' => [
    ['file' => 'index.md', 'title' => 'Overview'],
    ['file' => 'getting-started.md', 'title' => 'Getting Started'],
    ['file' => 'collections.md', 'title' => 'Collections'],
    ['file' => 'documents.md', 'title' => 'Documents'],
    ['file' => 'queries.md', 'title' => 'Queries'],
    ['file' => 'relationships.md', 'title' => 'Relationships'],
    ['file' => 'validation-and-transformation.md', 'title' => 'Validation & Transformation'],
    ['file' => 'enums-and-reference.md', 'title' => 'Enums & Class Index'],
  ],
  'Core & Connection' => [
    ['file' => 'typesense.md', 'title' => 'Typesense'],
    ['file' => 'connection.md', 'title' => 'Connection'],
    ['file' => 'connection-config.md', 'title' => 'ConnectionConfig'],
  ],
  'Repositories' => [
    ['file' => 'typesense-repository.md', 'title' => 'TypesenseRepository'],
    ['file' => 'typesense-collection-repository.md', 'title' => 'TypesenseCollectionRepository'],
    ['file' => 'typesense-document-repository.md', 'title' => 'TypesenseDocumentRepository'],
  ],
  'Schema Models' => [
    ['file' => 'collection.md', 'title' => 'Collection'],
    ['file' => 'field.md', 'title' => 'Field'],
    ['file' => 'collection-alteration.md', 'title' => 'CollectionAlteration'],
  ],
  'Query Builder & DTOs' => [
    ['file' => 'query.md', 'title' => 'Query'],
    ['file' => 'query-parameter.md', 'title' => 'QueryParameter'],
    ['file' => 'query-search.md', 'title' => 'QuerySearch'],
    ['file' => 'query-filter.md', 'title' => 'QueryFilter'],
    ['file' => 'query-sort.md', 'title' => 'QuerySort'],
    ['file' => 'query-include.md', 'title' => 'QueryInclude'],
    ['file' => 'query-relation.md', 'title' => 'QueryRelation'],
    ['file' => 'query-paginate.md', 'title' => 'QueryPaginate'],
    ['file' => 'document-import-parameter.md', 'title' => 'DocumentImportParameter'],
    ['file' => 'document-export-parameter.md', 'title' => 'DocumentExportParameter'],
  ],
  'Transformers' => [
    ['file' => 'typesense-transformer.md', 'title' => 'TypesenseTransformer'],
    ['file' => 'typesense-query-transformer.md', 'title' => 'TypesenseQueryTransformer'],
  ],
  'Validators' => [
    ['file' => 'typesense-validator.md', 'title' => 'TypesenseValidator'],
    ['file' => 'typesense-query-validator.md', 'title' => 'TypesenseQueryValidator'],
    ['file' => 'typesense-schema-validator.md', 'title' => 'TypesenseSchemaValidator'],
  ],
  'Enums' => [
    ['file' => 'field-type-enum.md', 'title' => 'FieldTypeEnum'],
    ['file' => 'query-parameter-enum.md', 'title' => 'QueryParameterEnum'],
    ['file' => 'query-search-type-enum.md', 'title' => 'QuerySearchTypeEnum'],
    ['file' => 'query-filter-type-enum.md', 'title' => 'QueryFilterTypeEnum'],
    ['file' => 'query-filter-condition-enum.md', 'title' => 'QueryFilterConditionEnum'],
    ['file' => 'query-sort-type-enum.md', 'title' => 'QuerySortTypeEnum'],
    ['file' => 'query-include-strategy-enum.md', 'title' => 'QueryIncludeStrategyEnum'],
    ['file' => 'document-import-action-enum.md', 'title' => 'DocumentImportActionEnum'],
    ['file' => 'document-import-dirty-values-enum.md', 'title' => 'DocumentImportDirtyValuesEnum'],
  ],
  'Exceptions' => [
    ['file' => 'query-processing-exception.md', 'title' => 'QueryProcessingException'],
    ['file' => 'typesense-collection-already-exists-exception.md', 'title' => 'TypesenseCollectionAlreadyExistsException'],
    ['file' => 'typesense-collection-not-found-exception.md', 'title' => 'TypesenseCollectionNotFoundException'],
    ['file' => 'typesense-document-not-found-exception.md', 'title' => 'TypesenseDocumentNotFoundException'],
  ],
];

# Map every package class/enum/exception short name -> its HTML page.
$typeLinks = [
  'Typesense' => 'typesense.html',
  'Connection' => 'connection.html',
  'ConnectionConfig' => 'connection-config.html',
  'TypesenseRepository' => 'typesense-repository.html',
  'TypesenseCollectionRepository' => 'typesense-collection-repository.html',
  'TypesenseDocumentRepository' => 'typesense-document-repository.html',
  'Collection' => 'collection.html',
  'Field' => 'field.html',
  'CollectionAlteration' => 'collection-alteration.html',
  'Query' => 'query.html',
  'QueryParameter' => 'query-parameter.html',
  'QuerySearch' => 'query-search.html',
  'QueryFilter' => 'query-filter.html',
  'QuerySort' => 'query-sort.html',
  'QueryInclude' => 'query-include.html',
  'QueryRelation' => 'query-relation.html',
  'QueryPaginate' => 'query-paginate.html',
  'DocumentImportParameter' => 'document-import-parameter.html',
  'DocumentExportParameter' => 'document-export-parameter.html',
  'TypesenseTransformer' => 'typesense-transformer.html',
  'TypesenseQueryTransformer' => 'typesense-query-transformer.html',
  'TypesenseValidator' => 'typesense-validator.html',
  'TypesenseQueryValidator' => 'typesense-query-validator.html',
  'TypesenseSchemaValidator' => 'typesense-schema-validator.html',
  'FieldTypeEnum' => 'field-type-enum.html',
  'QueryParameterEnum' => 'query-parameter-enum.html',
  'QuerySearchTypeEnum' => 'query-search-type-enum.html',
  'QueryFilterTypeEnum' => 'query-filter-type-enum.html',
  'QueryFilterConditionEnum' => 'query-filter-condition-enum.html',
  'QuerySortTypeEnum' => 'query-sort-type-enum.html',
  'QueryIncludeStrategyEnum' => 'query-include-strategy-enum.html',
  'DocumentImportActionEnum' => 'document-import-action-enum.html',
  'DocumentImportDirtyValuesEnum' => 'document-import-dirty-values-enum.html',
  'QueryProcessingException' => 'query-processing-exception.html',
  'TypesenseCollectionAlreadyExistsException' => 'typesense-collection-already-exists-exception.html',
  'TypesenseCollectionNotFoundException' => 'typesense-collection-not-found-exception.html',
  'TypesenseDocumentNotFoundException' => 'typesense-document-not-found-exception.html',
];

# Sort longest-first so shorter names never shadow longer names.
uksort($typeLinks, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

# Flat ordered list for Previous / Next navigation.
$flatPages = [];
$pageGroupMap = [];
$pageTitleMap = [];
foreach ($navGroups as $groupName => $items) {
  foreach ($items as $item) {
    $flatPages[] = $item;
    $pageGroupMap[$item['file']] = $groupName;
    $pageTitleMap[$item['file']] = $item['title'];
  }
}

# Configure CommonMark (GFM tables + autolink + raw HTML allowed for inline SVG diagrams).
$environment = new Environment([
  'html_input' => 'allow',
  'allow_unsafe_links' => false,
]);
$environment->addExtension(new CommonMarkCoreExtension());
$environment->addExtension(new TableExtension());
$environment->addExtension(new AutolinkExtension());
$converter = new MarkdownConverter($environment);

$highlighter = new Highlighter();
$hasApiDocs = is_file(dirname(__DIR__) . '/build/api/index.html');

# Build a clean slug matching GitHub-style heading IDs.
function slugify(string $text, array &$usedSlugs): string
{
  $clean = strtolower(trim(strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
  $clean = preg_replace('/\(\s*\)/', '', $clean) ?? $clean;
  $clean = preg_replace('/[^a-z0-9]+/', '-', $clean) ?? $clean;
  $clean = trim($clean, '-');
  if ($clean === '') {
    $clean = 'section';
  }
  $base = $clean;
  $n = 2;
  while (isset($usedSlugs[$clean])) {
    $clean = $base . '-' . $n;
    $n++;
  }
  $usedSlugs[$clean] = true;

  return $clean;
}

# Replace bare package type names inside inline code/type cells with blue clickable links.
function linkifyPackageTypes(string $html, array $typeLinks): string
{
  $pattern = '/\b(' . implode('|', array_map(static fn (string $k): string => preg_quote($k, '/'), array_keys($typeLinks))) . ')\b/';

  # Only transform text inside <code>...</code> elements outside <pre> and not already inside <a>.
  return preg_replace_callback(
    '/(<a\b[^>]*>.*?<\/a>|<div class="code-viewer">.*?<\/div>|<pre\b[^>]*>.*?<\/pre>)|(<code(?:\s[^>]*)?>)(.*?)(<\/code>)/is',
    static function (array $m) use ($pattern, $typeLinks): string {
      if (!empty($m[1])) {
        return $m[1];
      }
      $open = $m[2];
      $inner = $m[3];
      $close = $m[4];

      # When the entire code span is an exact package type name, turn it straight into a blue pill link.
      $trimmed = trim(html_entity_decode($inner, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
      $bare = ltrim($trimmed, '?\\');
      if (isset($typeLinks[$bare])) {
        $prefix = str_starts_with($trimmed, '?') ? '?' : '';
        return $prefix . '<a class="type-link" href="' . $typeLinks[$bare] . '">' . htmlspecialchars($bare, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</a>';
      }

      # Inside composite type expressions (e.g. array<int, QueryFilter>, ?QuerySearch|array), link each type token.
      $isTypeLike = str_contains($trimmed, '|') || str_contains($trimmed, '&lt;') || str_starts_with($trimmed, '?');
      if ($isTypeLike && !str_contains($trimmed, '->') && !str_contains($trimmed, '::') && !str_contains($trimmed, '$')) {
        $replaced = preg_replace_callback(
          $pattern,
          static fn (array $tm): string => '<a class="type-link" href="' . $typeLinks[$tm[1]] . '">' . $tm[1] . '</a>',
          $inner
        );
        if ($replaced !== null && $replaced !== $inner) {
          return $open . $replaced . $close;
        }
      }

      return $m[0];
    },
    $html
  ) ?? $html;
}

# Render fenced code blocks into syntax-highlighted code editor viewers with language label and copy button.
function upgradeCodeBlocks(string $html, Highlighter $highlighter): string
{
  return preg_replace_callback(
    '/<pre><code(?:\s+class="language-([^"]+)")?>(.*?)<\/code><\/pre>/is',
    static function (array $m) use ($highlighter): string {
      $lang = strtolower(trim($m[1] !== '' ? $m[1] : 'text'));
      $raw = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

      $labelMap = [
        'php' => 'PHP',
        'bash' => 'BASH',
        'sh' => 'SHELL',
        'shell' => 'SHELL',
        'sql' => 'SQL',
        'json' => 'JSON',
        'jsonl' => 'JSONL',
        'xml' => 'XML',
        'yaml' => 'YAML',
        'yml' => 'YAML',
        'text' => 'TEXT',
        'txt' => 'TEXT',
        'http' => 'HTTP',
      ];
      $label = $labelMap[$lang] ?? strtoupper($lang);

      $hlLang = match ($lang) {
        'sh', 'shell' => 'bash',
        'jsonl' => 'json',
        default => $lang,
      };

      $highlighted = '';
      if (!in_array($hlLang, ['text', 'txt', 'plain'], true)) {
        try {
          # highlight.php requires <?php for PHP snippets to tokenize nicely; strip synthetic tag if added.
          if ($hlLang === 'php' && !str_contains($raw, '<?php')) {
            $res = $highlighter->highlight('php', "<?php\n" . $raw);
            $code = preg_replace('/^<span class="hljs-meta">&lt;\?php<\/span>\R/', '', $res->value) ?? $res->value;
          } else {
            $res = $highlighter->highlight($hlLang, $raw);
            $code = $res->value;
          }
          $highlighted = $code;
        } catch (Throwable) {
          $highlighted = htmlspecialchars($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
      } else {
        $highlighted = htmlspecialchars($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
      }

      return '<div class="code-viewer">'
        . '<div class="code-viewer-header">'
        . '<div class="code-viewer-left">'
        . '<span class="code-dots" aria-hidden="true"><span></span><span></span><span></span></span>'
        . '<span class="code-lang">' . htmlspecialchars($label, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</span>'
        . '</div>'
        . '<button type="button" class="code-copy-btn" aria-label="Copy code">'
        . '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>'
        . '<span class="copy-label">Copy</span>'
        . '</button>'
        . '</div>'
        . '<pre><code class="language-' . htmlspecialchars($lang, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '">' . $highlighted . '</code></pre>'
        . '</div>';
    },
    $html
  ) ?? $html;
}

# Add heading IDs, permalink anchors, and collect h2/h3 items for "On this page".
function processHeadings(string $html): array
{
  $usedSlugs = [];
  $toc = [];

  $processed = preg_replace_callback(
    '/<h([23])>(.*?)<\/h\1>/is',
    static function (array $m) use (&$usedSlugs, &$toc): string {
      $level = (int) $m[1];
      $inner = $m[2];
      $plain = trim(strip_tags(html_entity_decode($inner, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
      $slug = slugify($plain, $usedSlugs);
      $toc[] = [
        'level' => $level,
        'id' => $slug,
        'text' => $plain,
      ];

      return sprintf(
        '<h%d id="%s">%s<a class="heading-anchor" href="#%s" aria-label="Link to section">#</a></h%d>',
        $level,
        $slug,
        $inner,
        $slug,
        $level
      );
    },
    $html
  ) ?? $html;

  return [$processed, $toc];
}

# Rewrite internal markdown links (.md -> .html) and wrap tables for responsive horizontal scrolling.
function finalizeArticleHtml(string $html, array $typeLinks): string
{
  # Rewrite relative .md links (with optional #anchor) to .html.
  $html = preg_replace_callback(
    '/href="([^":#]+)\.md(#[^"]*)?"/i',
    static fn (array $m): string => 'href="' . $m[1] . '.html' . ($m[2] ?? '') . '"',
    $html
  ) ?? $html;

  # Add .type-link class to links explicitly pointing to a known package type page inside inline code or table cells.
  $html = preg_replace_callback(
    '/<a href="([a-z0-9-]+\.html)"><code>([^<]+)<\/code><\/a>/i',
    static function (array $m) use ($typeLinks): string {
      $target = $m[1];
      $label = $m[2];
      if (in_array($target, $typeLinks, true)) {
        return '<a class="type-link" href="' . $target . '">' . $label . '</a>';
      }
      return $m[0];
    },
    $html
  ) ?? $html;

  # Auto-link bare package types inside inline <code> tags.
  $html = linkifyPackageTypes($html, $typeLinks);

  # Wrap tables in scrollable .table-wrap containers.
  $html = preg_replace('/<table>/i', '<div class="table-wrap"><table>', $html) ?? $html;
  $html = preg_replace('/<\/table>/i', '</table></div>', $html) ?? $html;

  return $html;
}

# Build sidebar HTML.
function renderSidebar(array $navGroups, string $currentFile): string
{
  $html = '<aside class="sidebar" id="docs-sidebar" aria-label="Documentation navigation">';
  $html .= '<div class="sidebar-search-wrap">'
    . '<svg class="sidebar-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>'
    . '<input type="search" class="sidebar-search" id="sidebar-search" placeholder="Filter classes &amp; guides..." aria-label="Filter documentation">'
    . '<span class="sidebar-kbd">/</span>'
    . '</div>';

  $isFirstClassGroup = true;
  foreach ($navGroups as $groupName => $items) {
    if ($groupName !== 'Guides' && $isFirstClassGroup) {
      $html .= '<div class="nav-section-divider">Classes Reference</div>';
      $isFirstClassGroup = false;
    }
    $html .= '<div class="nav-group">';
    $html .= '<p class="nav-group-title">' . htmlspecialchars($groupName, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</p>';
    $html .= '<ul class="nav-list">';
    foreach ($items as $item) {
      $href = substr($item['file'], 0, -3) . '.html';
      $active = $item['file'] === $currentFile ? ' is-active' : '';
      $html .= '<li><a class="nav-link' . $active . '" href="' . $href . '">'
        . htmlspecialchars($item['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
        . '</a></li>';
    }
    $html .= '</ul></div>';
  }

  $html .= '<p class="nav-empty" id="nav-empty">No matching pages found.</p>';
  $html .= '</aside>';

  return $html;
}

# Render every markdown file present in docs/.
$mdFiles = glob($docsDir . '/*.md') ?: [];
sort($mdFiles);
$builtCount = 0;

foreach ($mdFiles as $mdPath) {
  $file = basename($mdPath);
  $markdown = file_get_contents($mdPath);
  if ($markdown === false) {
    continue;
  }

  $rawHtml = $converter->convert($markdown)->getContent();
  $html = upgradeCodeBlocks($rawHtml, $highlighter);
  [$html, $toc] = processHeadings($html);
  $html = finalizeArticleHtml($html, $typeLinks);

  $pageTitle = $pageTitleMap[$file] ?? pathinfo($file, PATHINFO_FILENAME);
  if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $titleMatch)) {
    $pageTitle = trim(strip_tags(html_entity_decode($titleMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  }

  $groupName = $pageGroupMap[$file] ?? 'Documentation';

  # Determine previous / next pages.
  $pagerHtml = '';
  $idx = null;
  foreach ($flatPages as $i => $item) {
    if ($item['file'] === $file) {
      $idx = $i;
      break;
    }
  }
  if ($idx !== null) {
    $prev = $flatPages[$idx - 1] ?? null;
    $next = $flatPages[$idx + 1] ?? null;
    $pagerHtml = '<nav class="page-pager" aria-label="Page navigation">';
    if ($prev !== null) {
      $prevHref = substr($prev['file'], 0, -3) . '.html';
      $pagerHtml .= '<a class="pager-link" href="' . $prevHref . '"><span class="pager-dir">&larr; Previous</span><span class="pager-label">' . htmlspecialchars($prev['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</span></a>';
    } else {
      $pagerHtml .= '<span></span>';
    }
    if ($next !== null) {
      $nextHref = substr($next['file'], 0, -3) . '.html';
      $pagerHtml .= '<a class="pager-link pager-next" href="' . $nextHref . '"><span class="pager-dir">Next &rarr;</span><span class="pager-label">' . htmlspecialchars($next['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</span></a>';
    } else {
      $pagerHtml .= '<span></span>';
    }
    $pagerHtml .= '</nav>';
  }

  # Right-hand "On this page" TOC.
  $tocHtml = '<aside class="toc" aria-label="On this page">';
  if ($toc !== []) {
    $tocHtml .= '<p class="toc-title">On this page</p><ul class="toc-list">';
    foreach ($toc as $entry) {
      $cls = $entry['level'] === 3 ? 'toc-link toc-level-3' : 'toc-link';
      $tocHtml .= '<li><a class="' . $cls . '" href="#' . $entry['id'] . '">'
        . htmlspecialchars($entry['text'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
        . '</a></li>';
    }
    $tocHtml .= '</ul>';
  }
  $tocHtml .= '</aside>';

  $apiLink = $hasApiDocs
    ? '<a class="header-link" href="../api/index.html">API Reference</a>'
    : '';

  $sidebarHtml = renderSidebar($navGroups, $file);
  $escapedTitle = htmlspecialchars($pageTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $escapedGroup = htmlspecialchars($groupName, ENT_QUOTES | ENT_HTML5, 'UTF-8');

  $document = <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$escapedTitle} — yb/typesense Docs</title>
  <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('yb-docs-theme');
        if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.setAttribute('data-theme', 'dark');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="assets/docs.css">
</head>
<body>
  <header class="site-header">
    <div class="header-left">
      <button type="button" class="icon-btn mobile-menu-btn" id="mobile-menu-btn" aria-label="Toggle navigation menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
      </button>
      <a class="brand" href="index.html">
        <span class="brand-mark" aria-hidden="true">Ts</span>
        <span>yb/typesense</span>
      </a>
      <span class="version-pill">PHP 8.4</span>
    </div>
    <div class="header-right">
      <a class="header-link" href="getting-started.html">Guides</a>
      <a class="header-link" href="enums-and-reference.html">Class Index</a>
      {$apiLink}
      <button type="button" class="icon-btn" id="theme-toggle" aria-label="Toggle dark mode">
        <svg class="theme-icon-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        <svg class="theme-icon-sun" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
      </button>
    </div>
  </header>

  <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

  <div class="docs-shell">
    {$sidebarHtml}
    <main class="doc-main">
      <article class="doc-article">
        <div class="doc-meta-bar">
          <span class="doc-eyebrow">{$escapedGroup}</span>
        </div>
        {$html}
        {$pagerHtml}
      </article>
    </main>
    {$tocHtml}
  </div>

  <script src="assets/docs.js"></script>
</body>
</html>
HTML;

  $outFile = $outDir . '/' . substr($file, 0, -3) . '.html';
  file_put_contents($outFile, $document);
  $builtCount++;
}

echo "Built {$builtCount} HTML documentation page(s) in build/docs/\n";
