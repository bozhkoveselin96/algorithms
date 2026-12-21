<?php

declare(strict_types=1);

namespace Algorithms\Tests;

use Algorithms\Sorting\Algorithm;
use Algorithms\Sorting\Algorithms\CountingSort;
use Algorithms\Sorting\Sorter;
use Algorithms\Tracing\Step;
use Algorithms\Tracing\StepType;
use Algorithms\Tracing\TracedArray;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SortingTest extends TestCase
{
    /** @return iterable<string, array{Algorithm, list<int>}> */
    public static function cases(): iterable
    {
        $inputs = [
            'empty' => [],
            'single' => [7],
            'two in order' => [1, 2],
            'two reversed' => [2, 1],
            'already sorted' => range(1, 30),
            'reversed' => range(30, 1, -1),
            'all equal' => array_fill(0, 12, 5),
            'duplicates' => [3, 1, 3, 2, 1, 3, 2, 2, 1],
            'negatives' => [0, -5, 12, -100, 7, -5, 99, -1],
            'max at front' => [9, 1, 2, 3, 4],
            'min at back' => [2, 3, 4, 5, 1],
            'random' => self::randomNumbers(200, seed: 2021),
        ];

        foreach (Algorithm::cases() as $algorithm) {
            foreach ($inputs as $name => $numbers) {
                yield "{$algorithm->value}: $name" => [$algorithm, $numbers];
            }
        }
    }

    /** @param list<int> $numbers */
    #[DataProvider('cases')]
    public function testSortsLikePhpSort(Algorithm $algorithm, array $numbers): void
    {
        $expected = $numbers;
        sort($expected);

        $result = new Sorter()->sort($algorithm, $numbers);

        self::assertSame($expected, $result->sorted);
        self::assertSame($numbers, $result->input, 'The input must be returned unchanged.');
    }

    /**
     * The visualizer rebuilds every frame by applying only the Swap and Set
     * steps to the input. If that ever disagrees with the real result, the
     * animation would lie, so this test guards the contract.
     *
     * @param list<int> $numbers
     */
    #[DataProvider('cases')]
    public function testReplayingStepsReproducesTheResult(Algorithm $algorithm, array $numbers): void
    {
        $result = new Sorter()->sort($algorithm, $numbers);

        self::assertSame($result->sorted, self::replay($result->input, $result->steps));
    }

    /** @param list<int> $numbers */
    #[DataProvider('cases')]
    public function testEveryPositionEndsUpMarkedSortedExactlyOnce(Algorithm $algorithm, array $numbers): void
    {
        $result = new Sorter()->sort($algorithm, $numbers);

        $marked = [];
        foreach ($result->steps as $step) {
            if ($step->type === StepType::Sorted) {
                array_push($marked, ...$step->indices);
            }
        }
        sort($marked);

        self::assertSame(array_keys($numbers), $marked);
    }

    /** @param list<int> $numbers */
    #[DataProvider('cases')]
    public function testStatsMatchTheRecordedSteps(Algorithm $algorithm, array $numbers): void
    {
        $result = new Sorter()->sort($algorithm, $numbers);
        $countOf = static fn (StepType ...$types): int => \count(
            array_filter($result->steps, static fn (Step $s): bool => \in_array($s->type, $types, true)),
        );

        self::assertSame($countOf(StepType::Compare, StepType::Inspect), $result->comparisons);
        self::assertSame($countOf(StepType::Swap), $result->swaps);
        self::assertSame($countOf(StepType::Set), $result->writes);
    }

    public function testSortingWithoutRecordingGivesTheSameResult(): void
    {
        $numbers = self::randomNumbers(50, seed: 7);

        foreach (Algorithm::cases() as $algorithm) {
            $result = new Sorter()->sort($algorithm, $numbers, recordSteps: false);

            self::assertSame([], $result->steps);
            self::assertSame(new Sorter()->sort($algorithm, $numbers)->sorted, $result->sorted);
        }
    }

    public function testQuickSortStaysFastOnSortedInput(): void
    {
        // With a last-element pivot this would take ~n²/2 = 1.25 million comparisons.
        $result = new Sorter()->sort(Algorithm::Quick, range(1, 5000), recordSteps: false);

        self::assertLessThan(100_000, $result->comparisons);
    }

    public function testInsertionSortIsLinearOnSortedInput(): void
    {
        $result = new Sorter()->sort(Algorithm::Insertion, range(1, 1000), recordSteps: false);

        self::assertSame(999, $result->comparisons);
    }

    public function testBubbleSortStopsAfterOnePassOnSortedInput(): void
    {
        $result = new Sorter()->sort(Algorithm::Bubble, range(1, 1000), recordSteps: false);

        self::assertSame(999, $result->comparisons);
    }

    public function testCountingSortRejectsHugeValueRanges(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CountingSort()->sort(new TracedArray([0, CountingSort::MAX_VALUE_RANGE + 1]));
    }

    public function testEveryAlgorithmHasCatalogueData(): void
    {
        foreach (Algorithm::cases() as $algorithm) {
            $data = $algorithm->toArray();

            self::assertSame($algorithm->value, $data['id']);
            self::assertNotSame('', $data['name']);
            self::assertNotSame('', $data['description']);
            self::assertCount(4, $data['complexity']);
        }
    }

    /**
     * @param list<int>  $numbers
     * @param list<Step> $steps
     *
     * @return list<int>
     */
    private static function replay(array $numbers, array $steps): array
    {
        foreach ($steps as $step) {
            match ($step->type) {
                StepType::Swap => [$numbers[$step->indices[0]], $numbers[$step->indices[1]]]
                    = [$numbers[$step->indices[1]], $numbers[$step->indices[0]]],
                StepType::Set => $numbers[$step->indices[0]] = $step->value,
                default => null,
            };
        }

        return $numbers;
    }

    /** @return list<int> */
    private static function randomNumbers(int $count, int $seed): array
    {
        $randomizer = new \Random\Randomizer(new \Random\Engine\Mt19937($seed));

        return array_map(static fn (): int => $randomizer->getInt(-500, 500), range(1, $count));
    }
}
