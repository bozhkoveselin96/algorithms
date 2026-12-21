<?php

declare(strict_types=1);

namespace Algorithms\Sorting;

use Algorithms\Tracing\TracedArray;

/**
 * Sorts a TracedArray in place, in ascending order.
 *
 * Implementations should call `markSorted()` as positions reach their final
 * value; `Sorter` marks whatever is left once `sort()` returns.
 */
interface SortingAlgorithm
{
    public function sort(TracedArray $numbers): void;
}
