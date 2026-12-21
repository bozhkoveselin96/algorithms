<?php

declare(strict_types=1);

namespace Algorithms\Sorting;

use Algorithms\Sorting\Algorithms\BubbleSort;
use Algorithms\Sorting\Algorithms\CountingSort;
use Algorithms\Sorting\Algorithms\InsertionSort;
use Algorithms\Sorting\Algorithms\QuickSort;
use Algorithms\Sorting\Algorithms\SelectionSort;

/**
 * The catalogue of available sorting algorithms.
 *
 * The backing value is the id used by the API and the CLI (`bubble`, `quick`, ...).
 */
enum Algorithm: string
{
    case Bubble = 'bubble';
    case Insertion = 'insertion';
    case Selection = 'selection';
    case Counting = 'counting';
    case Quick = 'quick';

    public function label(): string
    {
        return match ($this) {
            self::Bubble => 'Bubble Sort',
            self::Insertion => 'Insertion Sort',
            self::Selection => 'Selection Sort (double-ended)',
            self::Counting => 'Counting Sort',
            self::Quick => 'Quick Sort',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Bubble => 'Repeatedly swaps neighbours that are out of order. The largest value '
                . 'bubbles to the end on every pass; stops early once a pass makes no swaps.',
            self::Insertion => 'Builds a sorted prefix by sliding each new element left until it fits. '
                . 'Very fast on nearly sorted data.',
            self::Selection => 'Scans the unsorted middle for both the minimum and the maximum, '
                . 'then puts them at the two ends. Few swaps, many comparisons.',
            self::Counting => 'Counts how often each value occurs and writes them back in order. '
                . 'No element-to-element comparisons at all.',
            self::Quick => 'Picks a pivot (median of three), moves smaller values left and larger '
                . 'values right, then sorts both sides recursively.',
        };
    }

    public function complexity(): Complexity
    {
        return match ($this) {
            self::Bubble => new Complexity('O(n)', 'O(n²)', 'O(n²)', 'O(1)'),
            self::Insertion => new Complexity('O(n)', 'O(n²)', 'O(n²)', 'O(1)'),
            self::Selection => new Complexity('O(n²)', 'O(n²)', 'O(n²)', 'O(1)'),
            self::Counting => new Complexity('O(n + k)', 'O(n + k)', 'O(n + k)', 'O(k)'),
            self::Quick => new Complexity('O(n log n)', 'O(n log n)', 'O(n²)', 'O(log n)'),
        };
    }

    public function implementation(): SortingAlgorithm
    {
        return match ($this) {
            self::Bubble => new BubbleSort(),
            self::Insertion => new InsertionSort(),
            self::Selection => new SelectionSort(),
            self::Counting => new CountingSort(),
            self::Quick => new QuickSort(),
        };
    }

    /** @return array{id: string, name: string, description: string, complexity: array<string, string>} */
    public function toArray(): array
    {
        return [
            'id' => $this->value,
            'name' => $this->label(),
            'description' => $this->description(),
            'complexity' => $this->complexity()->toArray(),
        ];
    }
}
