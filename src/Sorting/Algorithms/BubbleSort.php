<?php

declare(strict_types=1);

namespace Algorithms\Sorting\Algorithms;

use Algorithms\Sorting\SortingAlgorithm;
use Algorithms\Tracing\TracedArray;
use Override;

/**
 * Bubble sort: walk the array, swapping neighbours that are out of order.
 *
 * Each pass "bubbles" the largest remaining value to the end, so the part of
 * the array that still needs checking shrinks by one every pass. If a pass
 * makes no swaps, the array is already sorted and we stop early, which makes
 * sorted input O(n).
 */
final class BubbleSort implements SortingAlgorithm
{
    #[Override]
    public function sort(TracedArray $numbers): void
    {
        $lastUnsorted = \count($numbers) - 1;

        while ($lastUnsorted > 0) {
            $swapped = false;

            for ($i = 0; $i < $lastUnsorted; $i++) {
                if ($numbers->compare($i, $i + 1) > 0) {
                    $numbers->swap($i, $i + 1);
                    $swapped = true;
                }
            }

            // The largest value of this pass is now in its final place.
            $numbers->markSorted($lastUnsorted);
            $lastUnsorted--;

            if (!$swapped) {
                return;
            }
        }
    }
}
