<?php

declare(strict_types=1);

namespace Algorithms\Tests;

use Algorithms\Searching\BinarySearch;
use Algorithms\Tracing\StepType;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BinarySearchTest extends TestCase
{
    public function testFindsEveryElement(): void
    {
        $numbers = [-40, -3, 0, 2, 9, 15, 27, 31, 88];

        foreach ($numbers as $index => $number) {
            self::assertSame($index, new BinarySearch()->search($numbers, $number)->index);
        }
    }

    public function testReturnsNullForMissingValues(): void
    {
        $numbers = [1, 3, 5, 7];

        foreach ([0, 2, 4, 6, 8] as $missing) {
            $result = new BinarySearch()->search($numbers, $missing);

            self::assertNull($result->index);
            self::assertFalse($result->found());
        }
    }

    public function testHandlesEmptyAndSingleElementLists(): void
    {
        self::assertNull(new BinarySearch()->search([], 5)->index);
        self::assertSame(0, new BinarySearch()->search([5], 5)->index);
        self::assertNull(new BinarySearch()->search([5], 4)->index);
    }

    public function testFindsSomeCopyOfARepeatedValue(): void
    {
        $numbers = [1, 2, 2, 2, 2, 3];
        $index = new BinarySearch()->search($numbers, 2)->index;

        self::assertNotNull($index);
        self::assertSame(2, $numbers[$index]);
    }

    public function testNeedsAtMostLogNComparisons(): void
    {
        $result = new BinarySearch()->search(range(1, 1024), 1);

        self::assertLessThanOrEqual(11, $result->comparisons);
    }

    public function testRecordsTheFoundStepLast(): void
    {
        $steps = new BinarySearch()->search([1, 2, 3, 4, 5], 4)->steps;

        self::assertSame(StepType::Found, end($steps)->type);
        self::assertSame([3], end($steps)->indices);
    }

    public function testRejectsUnsortedInput(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (void) new BinarySearch()->search([3, 1, 2], 1);
    }
}
