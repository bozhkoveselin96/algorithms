// Turns the step list from PHP into ready-to-draw frames.
//
// Frame 0 is the input; frame k is the picture after step k. Only `swap` and
// `set` steps change values, and they carry everything needed to apply them,
// so the browser never compares numbers itself: it just replays PHP's moves.

import type { Step, StepType } from './types';

export interface Frame {
  values: number[];
  /** Positions already in their final place. */
  sorted: boolean[];
  /** Range the algorithm is working on; everything outside is dimmed. */
  focus: [number, number] | null;
  pivot: number | null;
  found: number | null;
  /** The step that produced this frame (null for the starting frame). */
  step: Step | null;
  /** Running totals up to and including this frame. */
  counts: { comparisons: number; swaps: number; writes: number };
}

export function buildTimeline(input: number[], steps: Step[], startSorted = false): Frame[] {
  let current: Frame = {
    values: [...input],
    sorted: input.map(() => startSorted),
    focus: null,
    pivot: null,
    found: null,
    step: null,
    counts: { comparisons: 0, swaps: 0, writes: 0 },
  };
  const frames: Frame[] = [current];

  for (const step of steps) {
    const next: Frame = { ...current, step, counts: { ...current.counts } };
    const [a = 0, b = 0] = step.indices;

    switch (step.type) {
      case 'compare':
      case 'inspect':
        next.counts.comparisons++;
        break;
      case 'swap':
        next.values = [...current.values];
        [next.values[a], next.values[b]] = [current.values[b]!, current.values[a]!];
        next.counts.swaps++;
        break;
      case 'set':
        next.values = [...current.values];
        next.values[a] = step.value!;
        next.counts.writes++;
        break;
      case 'pivot':
        next.pivot = a;
        break;
      case 'focus':
        next.focus = [a, b];
        next.pivot = null;
        break;
      case 'sorted':
        next.sorted = [...current.sorted];
        for (const index of step.indices) next.sorted[index] = true;
        break;
      case 'found':
        next.found = a;
        break;
    }

    frames.push(next);
    current = next;
  }

  // Once everything is done, drop the leftover focus so the result is clear.
  frames[frames.length - 1] = { ...current, focus: null, pivot: null };
  return frames;
}

/** Plain-English caption for a step, shown under the bars. */
export function describeStep(frame: Frame, previous: Frame | undefined, mode: 'sort' | 'search', target?: number): string {
  const step = frame.step;
  if (step === null) {
    return mode === 'sort' ? 'Ready. Press play to watch PHP sort.' : `Ready to search for ${target}.`;
  }

  const before = previous?.values ?? frame.values;
  const [a = 0, b = 0] = step.indices;
  const v = (i: number) => before[i];

  const captions: Record<StepType, () => string> = {
    compare: () => `Compare ${v(a)} with ${v(b)}`,
    swap: () => `Swap ${v(a)} and ${v(b)}`,
    set: () => `Write ${step.value} at position ${a}`,
    inspect: () => (mode === 'search' ? `Check the middle: ${v(a)} vs target ${target}` : `Count the value ${v(a)}`),
    pivot: () => `Pivot is ${v(a)} (median of three)`,
    focus: () => (mode === 'search' ? `Search positions ${a}–${b}` : `Work on positions ${a}–${b}`),
    sorted: () =>
      step.indices.length === 1 ? `${frame.values[a]} is in its final place` : `${step.indices.length} values are in their final place`,
    found: () => `Found ${target} at index ${a}!`,
  };
  return captions[step.type]();
}

/** Which bars the current step touches and how to colour them. */
export function activeHighlight(frame: Frame): { indices: number[]; kind: StepType } | null {
  const step = frame.step;
  if (step === null || step.type === 'focus' || step.type === 'sorted') return null;
  return { indices: step.indices, kind: step.type };
}
