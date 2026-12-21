<?php

declare(strict_types=1);

namespace Algorithms\Http;

use InvalidArgumentException;

/** Thrown when a request body or query is malformed; the API answers 422. */
final class InvalidRequest extends InvalidArgumentException
{
}
