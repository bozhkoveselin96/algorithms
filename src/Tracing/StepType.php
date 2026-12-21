<?php

declare(strict_types=1);

namespace Algorithms\Tracing;

/**
 * Every kind of operation an algorithm can perform on the array.
 *
 * The visualizer replays these in order, so each one has a fixed meaning:
 * only `Swap` and `Set` change values; the rest just highlight positions.
 */
enum StepType: string
{
    /** Two positions were compared with each other. */
    case Compare = 'compare';

    /** Two positions exchanged their values. */
    case Swap = 'swap';

    /** A position was overwritten with a new value (`Step::$value`). */
    case Set = 'set';

    /** A single position was read, e.g. counted or checked against a target. */
    case Inspect = 'inspect';

    /** A position was chosen as the quick sort pivot. */
    case Pivot = 'pivot';

    /** The algorithm narrowed its attention to the range [indices[0], indices[1]]. */
    case Focus = 'focus';

    /** These positions now hold their final values. */
    case Sorted = 'sorted';

    /** Binary search found the target at this position. */
    case Found = 'found';
}
