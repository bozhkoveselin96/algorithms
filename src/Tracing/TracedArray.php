<?php

declare(strict_types=1);

namespace Algorithms\Tracing;

use Countable;
use OutOfRangeException;
use Override;

/**
 * A list of integers that records every operation performed on it.
 *
 * Algorithms never touch a plain PHP array directly: they compare, swap and
 * write through this class. That keeps the algorithm code readable and lets
 * the same code both sort and produce the step-by-step trace the visualizer
 * replays. Counters for comparisons, swaps and writes come for free.
 */
final class TracedArray implements Countable
{
    /** @var list<Step> */
    public private(set) array $steps = [];

    public private(set) int $comparisons = 0;

    public private(set) int $swaps = 0;

    public private(set) int $writes = 0;

    /** @var list<int> */
    private array $values;

    /** @var array<int, true> positions already reported as sorted */
    private array $sortedPositions = [];

    /**
     * @param list<int> $values
     * @param bool      $recording false to skip building the step list (faster, same result)
     */
    public function __construct(array $values, private readonly bool $recording = true)
    {
        $this->values = array_values($values);
    }

    #[Override]
    public function count(): int
    {
        return \count($this->values);
    }

    /**
     * Reads a value without recording anything. Use it for values the
     * algorithm already "knows", e.g. a pivot it just picked.
     */
    public function get(int $index): int
    {
        $this->assertInRange($index);

        return $this->values[$index];
    }

    /**
     * Compares the values at two positions, spaceship style:
     * negative if the first is smaller, 0 if equal, positive if larger.
     */
    public function compare(int $first, int $second): int
    {
        $this->assertInRange($first, $second);
        $this->comparisons++;
        $this->record(StepType::Compare, [$first, $second]);

        return $this->values[$first] <=> $this->values[$second];
    }

    /**
     * Reads one position and records it as inspected. Comparing the returned
     * value against something outside the array (a search target, a counter)
     * counts as one comparison.
     */
    public function inspect(int $index): int
    {
        $this->assertInRange($index);
        $this->comparisons++;
        $this->record(StepType::Inspect, [$index]);

        return $this->values[$index];
    }

    public function swap(int $first, int $second): void
    {
        $this->assertInRange($first, $second);

        if ($first === $second) {
            return;
        }

        [$this->values[$first], $this->values[$second]] = [$this->values[$second], $this->values[$first]];
        $this->swaps++;
        $this->record(StepType::Swap, [$first, $second]);
    }

    public function set(int $index, int $value): void
    {
        $this->assertInRange($index);
        $this->values[$index] = $value;
        $this->writes++;
        $this->record(StepType::Set, [$index], $value);
    }

    public function markPivot(int $index): void
    {
        $this->assertInRange($index);
        $this->record(StepType::Pivot, [$index]);
    }

    /** Marks the inclusive range the algorithm is currently working on. */
    public function focus(int $from, int $to): void
    {
        $this->assertInRange($from, $to);
        $this->record(StepType::Focus, [$from, $to]);
    }

    public function markSorted(int ...$indices): void
    {
        $this->assertInRange(...$indices);

        $new = array_values(array_filter($indices, fn (int $i): bool => !isset($this->sortedPositions[$i])));
        if ($new === []) {
            return;
        }

        foreach ($new as $index) {
            $this->sortedPositions[$index] = true;
        }
        $this->record(StepType::Sorted, $new);
    }

    /** Marks every position not yet reported as sorted. Call it when an algorithm finishes. */
    public function markRestSorted(): void
    {
        $this->markSorted(...array_keys($this->values));
    }

    public function markFound(int $index): void
    {
        $this->assertInRange($index);
        $this->record(StepType::Found, [$index]);
    }

    /** @return list<int> */
    public function toArray(): array
    {
        return $this->values;
    }

    /** @param list<int> $indices */
    private function record(StepType $type, array $indices, ?int $value = null): void
    {
        if ($this->recording) {
            $this->steps[] = new Step($type, $indices, $value);
        }
    }

    private function assertInRange(int ...$indices): void
    {
        foreach ($indices as $index) {
            if (!array_key_exists($index, $this->values)) {
                throw new OutOfRangeException("Index $index is outside the array (size {$this->count()}).");
            }
        }
    }
}
