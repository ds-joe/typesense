<?php

/*
 * Example Typesense connection settings.
 *
 * Copy this file to `config/typesense.php` (which is git-ignored) and fill in
 * your own values.
 *
 * `nearest_node` is only needed when connecting to a multi-node (Raft)
 * cluster; leave it out for a single node.
 *
 * `connection_timeout_seconds` is accepted for compatibility with the common
 * Typesense config shape, but typesense-php 6.1 does not support it.
 */
return [
  'api_key' => 'xyz',
  'nodes' => [
    [
      'host' => 'localhost',
      'port' => '8108',
      'path' => '',
      'protocol' => 'http',
    ],
  ],
  'connection_timeout_seconds' => 2,
  'healthcheck_interval_seconds' => 30,
  'num_retries' => 3,
  'retry_interval_seconds' => 1,
];
