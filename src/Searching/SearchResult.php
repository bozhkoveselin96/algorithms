<?php

declare(strict_types=1);

namespace Algorithms\Searching;

use Algorithms\Tracing\Step;

final readonly class SearchResult
{
    /**
     * @param list<int>  $numbers
     * @param list<Step> $steps
     */
    public function __construct(
        public array $numbers,
        public int $target,
        public ?int $index,
        public array $steps,
        public int $comparisons,
    ) {
    }

    public function found(): bool
    {
        return $this->index !== null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'numbers' => $this->numbers,
            'target' => $this->target,
            'index' => $this->index,
            'found' => $this->found(),
            'steps' => $this->steps,
            'stats' => ['comparisons' => $this->comparisons, 'steps' => \count($this->steps)],
        ];
    }
}
