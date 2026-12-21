<?php

declare(strict_types=1);

namespace Algorithms\Sorting\Algorithms;

use Algorithms\Sorting\SortingAlgorithm;
use Algorithms\Tracing\TracedArray;
use Override;

/**
 * Double-ended selection sort.
 *
 * Classic selection sort finds the minimum of the unsorted part and moves it
 * to the front. This variant finds the minimum and the maximum in the same
 * scan and places both, so it needs half as many passes.
 */
final class SelectionSort implements SortingAlgorithm
{
    #[Override]
    public function sort(TracedArray $numbers): void
    {
        $left = 0;
        $right = \count($numbers) - 1;

        while ($left < $right) {
            $numbers->focus($left, $right);
            $minIndex = $left;
            $maxIndex = $left;

            for ($i = $left + 1; $i <= $right; $i++) {
                if ($numbers->compare($i, $minIndex) < 0) {
                    $minIndex = $i;
                }
                if ($numbers->compare($i, $maxIndex) > 0) {
                    $maxIndex = $i;
                }
            }

            $numbers->swap($left, $minIndex);

            // The tricky case: if the maximum sat at `$left`, the swap above
            // just moved it to `$minIndex`.
            if ($maxIndex === $left) {
                $maxIndex = $minIndex;
            }
            $numbers->swap($right, $maxIndex);

            $numbers->markSorted($left, $right);
            $left++;
            $right--;
        }
    }
}
