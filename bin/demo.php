<?php

/**
 * Command-line demo, the successor of the original 2021 index.php:
 * sorts a random list and then binary-searches it for a random number.
 *
 * Usage: php bin/demo.php [bubble|insertion|selection|counting|quick]
 */

declare(strict_types=1);

use Algorithms\RandomNumbers;
use Algorithms\Searching\BinarySearch;
use Algorithms\Sorting\Algorithm;
use Algorithms\Sorting\Sorter;

require dirname(__DIR__) . '/vendor/autoload.php';

$algorithm = Algorithm::tryFrom($argv[1] ?? 'quick');
if ($algorithm === null) {
    fwrite(STDERR, 'Unknown algorithm. Choose one of: ' . implode(', ', array_column(Algorithm::cases(), 'value')) . PHP_EOL);
    exit(1);
}

$format = static fn (array $numbers): string => '[' . implode(', ', $numbers) . ']';

$numbers = new RandomNumbers()->generate(count: random_int(10, 20), min: -100, max: 100);
$result = new Sorter()->sort($algorithm, $numbers);

echo "Algorithm: {$algorithm->label()}", PHP_EOL;
echo 'Unsorted:  ', $format($result->input), PHP_EOL;
echo 'Sorted:    ', $format($result->sorted), PHP_EOL;
echo "Work:      {$result->comparisons} comparisons, {$result->swaps} swaps, {$result->writes} writes", PHP_EOL;

// Search for a number that is in the list half of the time, so both outcomes show up.
$target = random_int(0, 1) === 1 ? $result->sorted[array_rand($result->sorted)] : random_int(-100, 100);
$search = new BinarySearch()->search($result->sorted, $target);
$steps = $search->comparisons . ($search->comparisons === 1 ? ' step' : ' steps');

echo $search->found()
    ? "Binary search: found $target at index {$search->index} in $steps."
    : "Binary search: $target is not in the list ($steps).",
    PHP_EOL;
