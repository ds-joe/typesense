<?php

namespace Yb\Typesense\Exceptions\Query;

use InvalidArgumentException;

/**
 * Thrown when a query parameter cannot be rendered into Typesense search parameters.
 *
 * Extends {@see InvalidArgumentException} so callers that already treat bad
 * query input as an argument error keep working.
 */
class QueryProcessingException extends InvalidArgumentException
{
}
