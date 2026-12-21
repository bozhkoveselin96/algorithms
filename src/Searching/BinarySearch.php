<?php

declare(strict_types=1);

namespace Algorithms\Searching;

use Algorithms\Tracing\TracedArray;
use InvalidArgumentException;

/**
 * Binary search: look at the middle of a sorted range and throw away the half
 * that cannot contain the target. Each step halves the range: O(log n).
 *
 * It is iterative, so it needs no extra stack, and it returns null when the
 * target is missing.
 */
final class BinarySearch
{
    /**
     * @param list<int> $sortedNumbers must be in ascending order
     */
    #[\NoDiscard]
    public function search(array $sortedNumbers, int $target, bool $recordSteps = true): SearchResult
    {
        $sortedNumbers = array_values($sortedNumbers);
        self::assertSorted($sortedNumbers);

        $numbers = new TracedArray($sortedNumbers, $recordSteps);
        $index = $this->findIndex($numbers, $target);

        return new SearchResult($sortedNumbers, $target, $index, $numbers->steps, $numbers->comparisons);
    }

    /** Returns the index of `$target` (any one of them, if repeated) or null. */
    private function findIndex(TracedArray $numbers, int $target): ?int
    {
        $low = 0;
        $high = \count($numbers) - 1;

        while ($low <= $high) {
            $numbers->focus($low, $high);
            $middle = intdiv($low + $high, 2);
            $value = $numbers->inspect($middle);

            if ($value === $target) {
                $numbers->markFound($middle);

                return $middle;
            }

            if ($target < $value) {
                $high = $middle - 1; // Target can only be in the left half.
            } else {
                $low = $middle + 1;  // Target can only be in the right half.
            }
        }

        return null;
    }

    /** @param list<int> $numbers */
    private static function assertSorted(array $numbers): void
    {
        for ($i = 1, $size = \count($numbers); $i < $size; $i++) {
            if ($numbers[$i - 1] > $numbers[$i]) {
                throw new InvalidArgumentException('Binary search needs the numbers in ascending order.');
            }
        }
    }
}
