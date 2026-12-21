<?php

declare(strict_types=1);

namespace Algorithms\Sorting;

use Algorithms\Tracing\Step;

/**
 * Everything one sorting run produced: the sorted list, the recorded steps
 * and how much work it took.
 */
final readonly class SortResult
{
    /**
     * @param list<int>  $input
     * @param list<int>  $sorted
     * @param list<Step> $steps
     */
    public function __construct(
        public Algorithm $algorithm,
        public array $input,
        public array $sorted,
        public array $steps,
        public int $comparisons,
        public int $swaps,
        public int $writes,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'algorithm' => $this->algorithm->value,
            'input' => $this->input,
            'sorted' => $this->sorted,
            'steps' => $this->steps,
            'stats' => [
                'comparisons' => $this->comparisons,
                'swaps' => $this->swaps,
                'writes' => $this->writes,
                'steps' => \count($this->steps),
            ],
        ];
    }
}
