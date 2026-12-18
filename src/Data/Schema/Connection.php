<?php

declare(strict_types=1);

namespace Yb\Typesense\Data\Schema;

use Typesense\Client as TypesenseClient;
use Yb\Typesense\Data\Config\Connection as ConnectionConfig;

/**
 * Manages the lifecycle of a lazily initialized Typesense client instance.
 */
class Connection
{
  /**
   * Cached Typesense client instance, or null when not yet initialized.
   *
   * @var TypesenseClient|null
   */
  private ?TypesenseClient $client = null;

  /**
   * Active connection configuration used to instantiate the client.
   *
   * @var ConnectionConfig
   */
  private ConnectionConfig $config;

  /**
   * Initialize the connection manager without opening a client yet.
   *
   * Client instantiation is deferred until `connection()` or `reconnect()` is called.
   *
   * @param ConnectionConfig $config Initial Typesense connection configuration.
   */
  public function __construct(ConnectionConfig $config)
  {
    $this->config = $config;
  }

  /**
   * Get the active connection configuration.
   *
   * @return ConnectionConfig Current configuration instance.
   */
  public function getConfig(): ConnectionConfig
  {
    return $this->config;
  }

  /**
   * Replace the active connection configuration.
   *
   * Invalidates the cached client when a different configuration instance is
   * provided so the next `connection()` call builds a client with the new
   * settings. Passing the exact same instance is treated as a no-op.
   *
   * @param ConnectionConfig $config New Typesense connection configuration.
   * @return self Current instance for method chaining.
   */
  public function setConfig(ConnectionConfig $config): self
  {
    # Only invalidate the cached client when a different config instance is assigned.
    if ($this->config !== $config) {
      $this->config = $config;
      $this->client = null;
    }

    return $this;
  }

  /**
   * Get the cached Typesense client without initializing a new one.
   *
   * @return TypesenseClient|null Existing client instance, or null if not yet connected.
   */
  public function getClient(): ?TypesenseClient
  {
    return $this->client;
  }

  /**
   * Return the cached Typesense client, initializing it on first access.
   *
   * Subsequent calls return the same instance until `setConfig()` invalidates
   * it or `reconnect()` replaces it.
   *
   * @return TypesenseClient Active Typesense client instance.
   */
  public function connection(): TypesenseClient
  {
    # Reuse the existing client if already created; otherwise instantiate lazily.
    return $this->client ??= new TypesenseClient($this->config->toClientConfig());
  }

  /**
   * Replace the cached Typesense client with a freshly instantiated one.
   *
   * When `$config` is provided, it also becomes the active configuration returned
   * by `getConfig()`. Both properties are updated only after instantiation
   * succeeds so a failure leaves the previous state intact.
   *
   * @param ConnectionConfig|null $config Optional replacement configuration; reuses the current config when null.
   * @return self Current instance for method chaining.
   */
  public function reconnect(?ConnectionConfig $config = null): self
  {
    $targetConfig = $config ?? $this->config;
    $client = new TypesenseClient($targetConfig->toClientConfig());

    # Swap both properties only after instantiation succeeds to avoid mismatched state on failure.
    $this->config = $targetConfig;
    $this->client = $client;

    return $this;
  }
}
