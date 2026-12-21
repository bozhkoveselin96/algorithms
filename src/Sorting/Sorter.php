<?php

declare(strict_types=1);

namespace Algorithms\Sorting;

use Algorithms\Tracing\TracedArray;

/**
 * Entry point for sorting: runs an algorithm and collects its trace.
 *
 *     $result = new Sorter()->sort(Algorithm::Quick, [5, 3, 8]);
 *     $result->sorted; // [3, 5, 8]
 */
final class Sorter
{
    /**
     * @param list<int> $numbers
     * @param bool      $recordSteps false when you only need the sorted list
     */
    #[\NoDiscard]
    public function sort(Algorithm $algorithm, array $numbers, bool $recordSteps = true): SortResult
    {
        $numbers = array_values($numbers);
        $traced = new TracedArray($numbers, $recordSteps);

        $algorithm->implementation()->sort($traced);
        if (\count($traced) > 0) {
            $traced->markRestSorted();
        }

        return new SortResult(
            algorithm: $algorithm,
            input: $numbers,
            sorted: $traced->toArray(),
            steps: $traced->steps,
            comparisons: $traced->comparisons,
            swaps: $traced->swaps,
            writes: $traced->writes,
        );
    }
}
