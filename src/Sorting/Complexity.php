<?php

declare(strict_types=1);

namespace Algorithms\Sorting;

/**
 * Big-O cost of an algorithm, as human-readable strings like "O(n log n)".
 */
final readonly class Complexity
{
    public function __construct(
        public string $best,
        public string $average,
        public string $worst,
        public string $space,
    ) {
    }

    /** @return array{best: string, average: string, worst: string, space: string} */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
