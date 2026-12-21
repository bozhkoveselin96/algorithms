<?php

declare(strict_types=1);

namespace Algorithms\Sorting\Algorithms;

use Algorithms\Sorting\SortingAlgorithm;
use Algorithms\Tracing\TracedArray;
use InvalidArgumentException;
use Override;

/**
 * Counting sort: count how many times each value appears, then write the
 * values back in order.
 *
 * It never compares two elements with each other, so it beats O(n log n),
 * but it needs one counter for every value between the minimum and the
 * maximum. That is why the value range is capped.
 */
final class CountingSort implements SortingAlgorithm
{
    /** Largest allowed (max - min); beyond this the counters cost too much memory. */
    public const int MAX_VALUE_RANGE = 1_000_000;

    #[Override]
    public function sort(TracedArray $numbers): void
    {
        $size = \count($numbers);
        if ($size < 2) {
            return; // Also avoids reading index 0 of an empty array.
        }

        // Pass 1: count each value while tracking the range.
        $occurrences = [];
        for ($i = 0; $i < $size; $i++) {
            $value = $numbers->inspect($i);
            $occurrences[$value] = ($occurrences[$value] ?? 0) + 1;
        }

        $min = min(array_keys($occurrences));
        $max = max(array_keys($occurrences));
        if ($max - $min > self::MAX_VALUE_RANGE) {
            throw new InvalidArgumentException(
                \sprintf('Counting sort supports a value range of at most %d, got %d.', self::MAX_VALUE_RANGE, $max - $min),
            );
        }

        // Pass 2: walk the values in ascending order and write each one as
        // many times as it was seen. Only values that occurred are visited.
        ksort($occurrences);
        $writeIndex = 0;
        foreach ($occurrences as $value => $count) {
            for ($copy = 0; $copy < $count; $copy++) {
                $numbers->set($writeIndex, $value);
                $numbers->markSorted($writeIndex);
                $writeIndex++;
            }
        }
    }
}
