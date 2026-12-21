<?php

declare(strict_types=1);

namespace Algorithms\Sorting\Algorithms;

use Algorithms\Sorting\SortingAlgorithm;
use Algorithms\Tracing\TracedArray;
use Override;

/**
 * Quick sort with Lomuto partitioning and a median-of-three pivot.
 *
 * Pick a pivot, move everything smaller or equal to its left and everything
 * larger to its right, then sort the two sides the same way.
 *
 * Always using the last element as the pivot would turn already-sorted input
 * into the O(n^2) worst case. Taking the median of the first, middle and last
 * elements avoids that for sorted and reversed input.
 */
final class QuickSort implements SortingAlgorithm
{
    #[Override]
    public function sort(TracedArray $numbers): void
    {
        $this->sortRange($numbers, 0, \count($numbers) - 1);
    }

    private function sortRange(TracedArray $numbers, int $from, int $to): void
    {
        if ($from > $to) {
            return;
        }
        if ($from === $to) {
            $numbers->markSorted($from); // A single element is sorted by definition.

            return;
        }

        $numbers->focus($from, $to);
        $pivotIndex = $this->partition($numbers, $from, $to);
        $numbers->markSorted($pivotIndex);

        $this->sortRange($numbers, $from, $pivotIndex - 1);
        $this->sortRange($numbers, $pivotIndex + 1, $to);
    }

    /**
     * Rearranges [$from, $to] around a pivot and returns the pivot's final index.
     */
    private function partition(TracedArray $numbers, int $from, int $to): int
    {
        // Move the median-of-three to the end, where Lomuto expects the pivot.
        $numbers->swap($this->medianOfThree($numbers, $from, $to), $to);
        $numbers->markPivot($to);

        // Everything before `$boundary` is <= pivot.
        $boundary = $from;
        for ($i = $from; $i < $to; $i++) {
            if ($numbers->compare($i, $to) <= 0) {
                $numbers->swap($boundary, $i);
                $boundary++;
            }
        }

        $numbers->swap($boundary, $to);

        return $boundary;
    }

    /** Returns whichever of the first, middle and last index holds the median value. */
    private function medianOfThree(TracedArray $numbers, int $from, int $to): int
    {
        if ($to - $from < 2) {
            return $to; // Two elements: no middle to choose from.
        }
        $middle = intdiv($from + $to, 2);

        $fromVsMiddle = $numbers->compare($from, $middle);
        $middleVsTo = $numbers->compare($middle, $to);
        if (($fromVsMiddle <= 0) === ($middleVsTo <= 0)) {
            return $middle; // from <= middle <= to, or from >= middle >= to.
        }

        // `$middle` is the smallest or the largest; the median is the larger
        // (or smaller) of the two ends accordingly.
        $fromVsTo = $numbers->compare($from, $to);

        return ($fromVsMiddle <= 0) === ($fromVsTo <= 0) ? $to : $from;
    }
}
