<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use Symplify\EasyCodingStandard\ValueObject\Set\SetList;

$finder = Finder::create()
  ->in(__DIR__ . '/src')
  ->in(__DIR__ . '/tests')
  ->name('*.php')
  ->notName('*.blade.php')
  ->ignoreDotFiles(true)
  ->ignoreVCS(true);

return (new Config())
  ->setRules([
    '@PSR12' => true,
    'array_syntax' => ['syntax' => 'short'],
    'blank_line_before_statement' => [
      'statements' => ['break', 'continue', 'declare', 'return', 'throw', 'try'],
    ],
    'class_attributes_separation' => [
      'elements' => [
        'method' => 'one',
        'property' => 'one',
        'trait_import' => 'none',
      ],
    ],
    'declare_strict_types' => true,
    'global_namespace_import' => [
      'import_constants' => true,
      'import_functions' => true,
      'import_classes' => true,
    ],
    'fully_qualified_strict_types' => true,
    'linebreak_after_opening_tag' => true,
    'method_argument_space' => [
      'on_multiline' => 'ensure_fully_multiline',
    ],
    'no_superfluous_phpdoc_tags' => [
      'allow_mixed' => true,
      'allow_unused_params' => true,
      'remove_inheritdoc' => true,
    ],
    'no_unused_imports' => true,
    'no_whitespace_in_blank_line' => true,
    'ordered_class_elements' => [
      'order' => [
        'use_trait',
        'case',
        'constant_public',
        'constant_protected',
        'constant_private',
        'property_public',
        'property_protected',
        'property_private',
        'construct',
        'destruct',
        'magic',
        'method_public',
        'method_protected',
        'method_private',
      ],
      'sort_algorithm' => 'alpha',
    ],
    'ordered_imports' => [
      'sort_algorithm' => 'alpha',
      'imports_order' => [
        'class',
        'function',
        'const',
      ],
    ],
    'php_unit_test_case_static_method_calls' => [
      'call_type' => 'this',
    ],
    'phpdoc_add_missing_param_annotation' => [
      'only_untyped' => false,
    ],
    'phpdoc_align' => [
      'align' => 'left',
    ],
    'phpdoc_annotation_without_dot' => true,
    'phpdoc_no_empty_return' => true,
    'phpdoc_no_useless_inheritdoc' => true,
    'phpdoc_order' => true,
    'phpdoc_return_self_reference' => [
      'replacements' => [
        'this' => '$this',
        'self' => 'self',
        'static' => 'static',
      ],
    ],
    'phpdoc_separation' => true,
    'phpdoc_single_line_var_spacing' => true,
    'phpdoc_summary' => false,
    'phpdoc_to_return_type' => [
      'remove_existing_annotation' => true,
    ],
    'phpdoc_types_order' => [
      'sort_algorithm' => 'alpha',
      'null_adjustment' => 'always_last',
    ],
    'return_assignment' => true,
    'return_type_declaration' => [
      'space_before' => 'none',
    ],
    'self_accessor' => true,
    'single_import_per_statement' => true,
    'single_line_throw' => false,
    'single_trait_import_per_statement' => true,
    'static_lambda' => true,
    'strict_param' => true,
    'strict_comparison' => true,
    'trailing_comma_in_multiline' => [
      'elements' => ['arrays'],
    ],
    'yoda_style' => [
      'equal' => false,
      'identical' => false,
      'less_and_greater' => false,
    ],
  ])
  ->setFinder($finder)
  ->setRiskyAllowed(true)
  ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache');
