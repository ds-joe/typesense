<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$docsDir = __DIR__;
$buildDir = $root . '/build/docs';
$srcDir = $root . '/src';
$errors = [];

# Helper: mirror the slugger in render.php.
function checkSlugify(string $text, array &$usedSlugs): string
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

# 1. Verify every PHP class/enum/exception under src/ has a dedicated kebab-case .md page.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($srcDir));
$srcClasses = [];
foreach ($it as $info) {
  if ($info->isFile() && $info->getExtension() === 'php') {
    $className = $info->getBasename('.php');
    $kebab = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $className));
    $srcClasses[$className] = $kebab . '.md';
    if (!is_file($docsDir . '/' . $kebab . '.md')) {
      $errors[] = "Missing dedicated doc page for {$className}: expected docs/{$kebab}.md";
    }
  }
}

# 2. Index heading anchors for every Markdown file (skipping fenced code blocks).
$anchorsByFile = [];
$mdFiles = glob($docsDir . '/*.md') ?: [];
foreach ($mdFiles as $mdPath) {
  $file = basename($mdPath);
  $lines = file($mdPath, FILE_IGNORE_NEW_LINES) ?: [];
  $usedSlugs = [];
  $inFence = false;
  foreach ($lines as $line) {
    if (preg_match('/^```/', $line)) {
      $inFence = !$inFence;
      continue;
    }
    if ($inFence) {
      continue;
    }
    if (preg_match('/^#{2,3}\s+(.+)$/', $line, $m)) {
      $slug = checkSlugify($m[1], $usedSlugs);
      $anchorsByFile[$file][$slug] = true;
    }
  }
}

# 3. Verify internal links inside docs/*.md and README.md.
$checkTargets = array_merge($mdFiles, [$root . '/README.md']);
foreach ($checkTargets as $path) {
  $content = file_get_contents($path);
  if ($content === false) {
    continue;
  }
  $relSource = str_starts_with($path, $docsDir) ? 'docs/' . basename($path) : basename($path);

  # Strip fenced code blocks so example snippets are not treated as links.
  $stripped = preg_replace('/```.*?```/s', '', $content) ?? $content;

  if (preg_match_all('/(?:href="|\]\()([^"\)\s]+)(?:"|\))/', $stripped, $matches)) {
    foreach ($matches[1] as $target) {
      if (
        str_starts_with($target, 'http://')
        || str_starts_with($target, 'https://')
        || str_starts_with($target, 'mailto:')
        || str_starts_with($target, 'assets/')
      ) {
        continue;
      }

      [$filePart, $anchor] = array_pad(explode('#', $target, 2), 2, null);
      if ($filePart === '') {
        $resolvedFile = basename($path);
      } elseif (str_starts_with($filePart, 'docs/')) {
        $resolvedFile = substr($filePart, 5);
      } else {
        $resolvedFile = $filePart;
      }

      if (!str_ends_with($resolvedFile, '.md')) {
        continue;
      }

      if (!is_file($docsDir . '/' . $resolvedFile)) {
        $errors[] = "{$relSource}: broken link to {$target}";
        continue;
      }

      if ($anchor !== null && $anchor !== '' && !isset($anchorsByFile[$resolvedFile][$anchor])) {
        $errors[] = "{$relSource}: broken anchor #{$anchor} in {$resolvedFile}";
      }
    }
  }
}

# 4. If build/docs exists, verify every rendered HTML file's internal href/src and anchors.
if (is_dir($buildDir)) {
  $htmlFiles = glob($buildDir . '/*.html') ?: [];
  $htmlIds = [];
  foreach ($htmlFiles as $htmlPath) {
    $file = basename($htmlPath);
    $html = file_get_contents($htmlPath) ?: '';
    if (preg_match_all('/\bid="([^"]+)"/', $html, $idMatches)) {
      foreach ($idMatches[1] as $id) {
        $htmlIds[$file][$id] = true;
      }
    }
  }

  foreach ($htmlFiles as $htmlPath) {
    $file = basename($htmlPath);
    $html = file_get_contents($htmlPath) ?: '';
    if (preg_match('/<code\b[^>]*>[^<]*&lt;(?:svg|rect|path|text|line|!--|figure)\b/is', $html)) {
      $errors[] = "build/docs/{$file}: raw SVG/HTML leaked into a code block (check blank lines inside HTML blocks)";
    }
    if (preg_match_all('/\b(?:href|src)="([^"]+)"/', $html, $attrMatches)) {
      foreach ($attrMatches[1] as $target) {
        if (
          str_starts_with($target, 'http://')
          || str_starts_with($target, 'https://')
          || str_starts_with($target, 'mailto:')
          || str_starts_with($target, 'data:')
          || str_starts_with($target, '../api/')
        ) {
          continue;
        }
        [$filePart, $anchor] = array_pad(explode('#', $target, 2), 2, null);
        $resolvedPath = $filePart === '' ? $buildDir . '/' . $file : $buildDir . '/' . $filePart;
        $resolvedName = $filePart === '' ? $file : $filePart;

        if (!is_file($resolvedPath)) {
          $errors[] = "build/docs/{$file}: missing target {$target}";
          continue;
        }

        if ($anchor !== null && $anchor !== '' && str_ends_with($resolvedName, '.html')) {
          if (!isset($htmlIds[$resolvedName][$anchor])) {
            $errors[] = "build/docs/{$file}: missing anchor #{$anchor} in {$resolvedName}";
          }
        }
      }
    }
  }
}

if ($errors !== []) {
  foreach ($errors as $error) {
    fwrite(STDERR, "ERROR: {$error}\n");
  }
  fwrite(STDERR, sprintf("\nFailed with %d error(s).\n", count($errors)));
  exit(1);
}

printf(
  "OK: %d source classes covered, %d markdown pages verified%s.\n",
  count($srcClasses),
  count($mdFiles),
  is_dir($buildDir) ? ', build/docs HTML links verified' : ''
);
