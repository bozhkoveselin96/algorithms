<?php

declare(strict_types=1);

namespace Algorithms;

use Random\Randomizer;

/**
 * Generates random input lists. The visualizer asks the API for these too,
 * so that all the number crunching stays in PHP.
 */
final class RandomNumbers
{
    public function __construct(private readonly Randomizer $randomizer = new Randomizer())
    {
    }

    /** @return list<int> */
    public function generate(int $count, int $min, int $max): array
    {
        $numbers = [];
        for ($i = 0; $i < $count; $i++) {
            $numbers[] = $this->randomizer->getInt($min, $max);
        }

        return $numbers;
    }
}
