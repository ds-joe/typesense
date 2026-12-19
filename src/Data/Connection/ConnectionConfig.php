<?php

namespace Yb\Typesense\Data\Connection;

use InvalidArgumentException;
use Psr\Log\LoggerInterface;

/**
 * Immutable, validated Typesense client configuration.
 *
 * @phpstan-type NodeConfig array{host: string, port: string, path: string, protocol: string}
 */
final readonly class ConnectionConfig
{
  /**
   * Supported node protocol lookup table.
   *
   * @var array<string, true>
   */
  private const array PROTOCOLS = [
    'http' => true,
    'https' => true,
  ];

  /**
   * Allowed node definition key lookup table.
   *
   * @var array<string, true>
   */
  private const array NODE_KEYS = [
    'host' => true,
    'port' => true,
    'path' => true,
    'protocol' => true,
  ];

  /**
   * API key used to authenticate requests to Typesense.
   *
   * @var string
   */
  public string $apiKey;

  /**
   * Normalized list of Typesense node definitions.
   *
   * @var list<NodeConfig>
   */
  public array $nodes;

  /**
   * Normalized nearest node definition, if configured.
   *
   * @var NodeConfig|null
   */
  public ?array $nearestNode;

  /**
   * Connection timeout in seconds.
   *
   * Retained for compatibility with common Typesense config shapes,
   * though not forwarded to typesense-php 6.1.
   *
   * @var int
   */
  public int $connectionTimeoutSeconds;

  /**
   * Interval in seconds between node healthchecks.
   *
   * @var int
   */
  public int $healthcheckIntervalSeconds;

  /**
   * Maximum number of request retries on transient failures.
   *
   * @var int
   */
  public int $numRetries;

  /**
   * Delay in seconds between retry attempts.
   *
   * @var float
   */
  public float $retryIntervalSeconds;

  /**
   * Custom PSR-3 logger instance, if provided.
   *
   * @var LoggerInterface|null
   */
  public ?LoggerInterface $logger;

  /**
   * Log level used when no custom logger is provided.
   *
   * @var int|null
   */
  public ?int $logLevel;

  /**
   * Initialize an immutable Typesense configuration instance.
   *
   * @param string $apiKey API key used to authenticate requests to Typesense.
   * @param list<NodeConfig> $nodes Normalized list of Typesense node definitions.
   * @param NodeConfig|null $nearestNode Normalized nearest node definition, or null if unset.
   * @param int $connectionTimeoutSeconds Connection timeout in seconds.
   * @param int $healthcheckIntervalSeconds Interval in seconds between node healthchecks.
   * @param int $numRetries Maximum number of request retries.
   * @param float $retryIntervalSeconds Delay in seconds between retry attempts.
   * @param LoggerInterface|null $logger Optional custom PSR-3 logger instance.
   * @param int|null $logLevel Optional log level when no custom logger is provided.
   */
  private function __construct(
    string $apiKey,
    array $nodes,
    ?array $nearestNode,
    int $connectionTimeoutSeconds,
    int $healthcheckIntervalSeconds,
    int $numRetries,
    float $retryIntervalSeconds,
    ?LoggerInterface $logger,
    ?int $logLevel,
  ) {
    $this->apiKey = $apiKey;
    $this->nodes = $nodes;
    $this->nearestNode = $nearestNode;
    $this->connectionTimeoutSeconds = $connectionTimeoutSeconds;
    $this->healthcheckIntervalSeconds = $healthcheckIntervalSeconds;
    $this->numRetries = $numRetries;
    $this->retryIntervalSeconds = $retryIntervalSeconds;
    $this->logger = $logger;
    $this->logLevel = $logLevel;
  }


  /**
   * Build and validate a configuration instance from connection settings.
   *
   * @param array<string, mixed> $config Raw Typesense connection settings.
   * @return self Validated, immutable configuration instance.
   * @throws InvalidArgumentException If any configuration value is missing or invalid.
   */
  public static function fromArray(array $config): self
  {
    $apiKey = $config['api_key'] ?? null;
    # Ensure api_key is a non-empty, non-whitespace string.
    if (!is_string($apiKey) || trim($apiKey) === '') {
      throw new InvalidArgumentException('`api_key` must be a non-empty string.');
    }

    $nearestNode = $config['nearest_node'] ?? null;
    # Treat an empty array for nearest_node as unset.
    if ($nearestNode === []) {
      $nearestNode = null;
      # Ensure nearest_node, when provided, is a single associative node definition.
    } elseif ($nearestNode !== null && (!is_array($nearestNode) || array_is_list($nearestNode))) {
      throw new InvalidArgumentException('`nearest_node` must be a single node definition.');
    }

    $logger = $config['logger'] ?? null;
    # Ensure custom logger, when provided, implements Psr\Log\LoggerInterface.
    if ($logger !== null && !$logger instanceof LoggerInterface) {
      throw new InvalidArgumentException(sprintf(
        '`logger` must implement %s, %s given.',
        LoggerInterface::class,
        get_debug_type($logger),
      ));
    }

    $logLevel = $config['log_level'] ?? null;
    # Ensure log_level, when provided, is an integer.
    if ($logLevel !== null && !is_int($logLevel)) {
      throw new InvalidArgumentException(sprintf(
        '`log_level` must be an integer or null, %s given.',
        get_debug_type($logLevel),
      ));
    }

    # Reject setting log_level alongside a custom logger instance.
    if ($logger !== null && $logLevel !== null) {
      throw new InvalidArgumentException('`log_level` cannot be set when a custom `logger` is provided.');
    }

    $connectionTimeoutSeconds = $config['connection_timeout_seconds'] ?? 2;
    # Ensure connection_timeout_seconds is an integer >= 1.
    if (!is_int($connectionTimeoutSeconds) || $connectionTimeoutSeconds < 1) {
      throw new InvalidArgumentException(sprintf(
        '`connection_timeout_seconds` must be an integer >= 1, %s given.',
        is_int($connectionTimeoutSeconds)
        ? (string) $connectionTimeoutSeconds
        : get_debug_type($connectionTimeoutSeconds),
      ));
    }

    $healthcheckIntervalSeconds = $config['healthcheck_interval_seconds'] ?? 30;
    # Ensure healthcheck_interval_seconds is an integer >= 1.
    if (!is_int($healthcheckIntervalSeconds) || $healthcheckIntervalSeconds < 1) {
      throw new InvalidArgumentException(sprintf(
        '`healthcheck_interval_seconds` must be an integer >= 1, %s given.',
        is_int($healthcheckIntervalSeconds)
        ? (string) $healthcheckIntervalSeconds
        : get_debug_type($healthcheckIntervalSeconds),
      ));
    }

    $numRetries = $config['num_retries'] ?? 3;
    # Ensure num_retries is an integer >= 0.
    if (!is_int($numRetries) || $numRetries < 0) {
      throw new InvalidArgumentException(sprintf(
        '`num_retries` must be an integer >= 0, %s given.',
        is_int($numRetries) ? (string) $numRetries : get_debug_type($numRetries),
      ));
    }

    $retryIntervalSeconds = $config['retry_interval_seconds'] ?? 1.0;
    # Ensure retry_interval_seconds is a finite int or float >= 0.
    if (
      (!is_int($retryIntervalSeconds) && !is_float($retryIntervalSeconds))
      || !is_finite((float) $retryIntervalSeconds)
      || $retryIntervalSeconds < 0.0
    ) {
      throw new InvalidArgumentException(sprintf(
        '`retry_interval_seconds` must be a finite number >= 0, %s given.',
        is_int($retryIntervalSeconds) || is_float($retryIntervalSeconds)
        ? (string) $retryIntervalSeconds
        : get_debug_type($retryIntervalSeconds),
      ));
    }

    return new self(
      apiKey: $apiKey,
      nodes: self::parseNodes($config['nodes'] ?? null),
      nearestNode: $nearestNode === null ? null : self::parseNodes([$nearestNode], 'nearest_node')[0],
      connectionTimeoutSeconds: $connectionTimeoutSeconds,
      healthcheckIntervalSeconds: $healthcheckIntervalSeconds,
      numRetries: $numRetries,
      retryIntervalSeconds: (float) $retryIntervalSeconds,
      logger: $logger,
      logLevel: $logLevel,
    );
  }

  /**
   * Return the configuration array expected by typesense-php 6.1.
   *
   * `connection_timeout_seconds` is intentionally omitted because
   * typesense-php 6.1 does not support it.
   *
   * @return array{
   *     api_key: string,
   *     nodes: list<NodeConfig>,
   *     num_retries: int,
   *     retry_interval_seconds: float,
   *     healthcheck_interval_seconds: int,
   *     nearest_node?: NodeConfig,
   *     logger?: LoggerInterface,
   *     log_level?: int,
   * }
   */
  public function toClientConfig(): array
  {
    $config = [
      'api_key' => $this->apiKey,
      'nodes' => $this->nodes,
      'num_retries' => $this->numRetries,
      'retry_interval_seconds' => $this->retryIntervalSeconds,
      'healthcheck_interval_seconds' => $this->healthcheckIntervalSeconds,
    ];

    if ($this->nearestNode !== null) {
      $config['nearest_node'] = $this->nearestNode;
    }

    if ($this->logger !== null) {
      $config['logger'] = $this->logger;
    } elseif ($this->logLevel !== null) {
      $config['log_level'] = $this->logLevel;
    }

    return $config;
  }

  /**
   * Validate and normalize one or more Typesense node definitions.
   *
   * When `$singleLabel` is provided, `$nodes` must be a single-element list
   * containing that named node (such as `nearest_node`), and validation
   * errors use `$singleLabel` directly without a numeric index.
   *
   * @param mixed $nodes Raw node list, single node definition, or wrapped named node.
   * @param string|null $singleLabel Optional error label for a single named node.
   * @return list<NodeConfig> Normalized node definitions.
   * @throws InvalidArgumentException If `$nodes` or any node definition is invalid.
   */
  private static function parseNodes(mixed $nodes, ?string $singleLabel = null): array
  {
    # Reject missing, non-array, or empty node definitions.
    if (!is_array($nodes) || $nodes === []) {
      throw new InvalidArgumentException('`nodes` must be a non-empty list of node definitions.');
    }

    # Wrap a single associative node definition as a list when not validating a named node.
    if ($singleLabel === null && !array_is_list($nodes)) {
      # Reject non-list arrays that contain no recognized node keys (e.g., sparse lists).
      if (array_intersect_key($nodes, self::NODE_KEYS) === []) {
        throw new InvalidArgumentException(
          '`nodes` must be a list of node definitions or a single node definition.',
        );
      }

      $nodes = [$nodes];
    }

    $normalized = [];

    foreach ($nodes as $index => $node) {
      $label = $singleLabel ?? "nodes[{$index}]";

      # Ensure each node entry is an array.
      if (!is_array($node)) {
        throw new InvalidArgumentException("`{$label}` must be an array.");
      }

      $unknown = array_diff_key($node, self::NODE_KEYS);
      # Reject unexpected node keys to catch typos early.
      if ($unknown !== []) {
        throw new InvalidArgumentException(sprintf(
          '`%s` contains unknown key(s): %s.',
          $label,
          implode(', ', array_keys($unknown)),
        ));
      }

      $rawProtocol = $node['protocol'] ?? 'http';
      # Ensure protocol is a string before lowercasing.
      if (!is_string($rawProtocol)) {
        throw new InvalidArgumentException(sprintf(
          '`%s.protocol` must be a string, %s given.',
          $label,
          get_debug_type($rawProtocol),
        ));
      }

      $protocol = strtolower($rawProtocol);
      # Ensure protocol is one of the supported values (`http` or `https`).
      if (!isset(self::PROTOCOLS[$protocol])) {
        throw new InvalidArgumentException(sprintf(
          '`%s.protocol` must be one of [http, https], `%s` given.',
          $label,
          $rawProtocol,
        ));
      }

      $host = $node['host'] ?? 'localhost';
      # Ensure host is a non-empty string without whitespace, scheme, path, query, or fragment.
      if (!is_string($host) || trim($host) === '' || strpbrk($host, " \t\n\r/?#") !== false) {
        throw new InvalidArgumentException(sprintf(
          '`%s.host` must be a non-empty hostname or IP without scheme, path, or whitespace.',
          $label,
        ));
      }

      $rawPort = $node['port'] ?? '8108';
      # Accept only an integer or digit-only string for port.
      $port = match (true) {
        is_int($rawPort) => $rawPort,
        is_string($rawPort) && ctype_digit($rawPort) => (int) $rawPort,
        default => null,
      };

      # Ensure port was parsed and falls within the valid TCP port range (1-65535).
      if ($port === null || $port < 1 || $port > 65535) {
        throw new InvalidArgumentException(sprintf(
          '`%s.port` must be an integer or numeric string between 1 and 65535.',
          $label,
        ));
      }

      $path = $node['path'] ?? '';
      # Ensure path is a string without whitespace, query strings, or fragments.
      if (!is_string($path) || ($path !== '' && strpbrk($path, " \t\n\r?#") !== false)) {
        throw new InvalidArgumentException(sprintf(
          '`%s.path` must be a string without whitespace, query, or fragment.',
          $label,
        ));
      }

      $normalized[] = [
        'host' => $host,
        'port' => (string) $port,
        'path' => $path,
        'protocol' => $protocol,
      ];
    }

    return $normalized;
  }


}
