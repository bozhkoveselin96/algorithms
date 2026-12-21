<?php

declare(strict_types=1);

namespace Algorithms\Sorting\Algorithms;

use Algorithms\Sorting\SortingAlgorithm;
use Algorithms\Tracing\TracedArray;
use Override;

/**
 * Insertion sort: grow a sorted prefix one element at a time.
 *
 * The next element is moved left until the value before it is not larger.
 * It stops as soon as the element is in place, so nearly sorted input is
 * close to O(n).
 */
final class InsertionSort implements SortingAlgorithm
{
    #[Override]
    public function sort(TracedArray $numbers): void
    {
        $size = \count($numbers);

        for ($next = 1; $next < $size; $next++) {
            for ($position = $next; $position > 0; $position--) {
                if ($numbers->compare($position - 1, $position) <= 0) {
                    break; // Everything to the left is smaller or equal: done.
                }
                $numbers->swap($position - 1, $position);
            }
        }
    }
}
