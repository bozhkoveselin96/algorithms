// Shapes of the JSON the PHP API returns. Keep in sync with src/Http/Api.php.

export type StepType = 'compare' | 'swap' | 'set' | 'inspect' | 'pivot' | 'focus' | 'sorted' | 'found';

export interface Step {
  type: StepType;
  indices: number[];
  value?: number;
}

export interface AlgorithmInfo {
  id: string;
  name: string;
  description: string;
  complexity: { best: string; average: string; worst: string; space: string };
}

export interface Limits {
  minCount: number;
  maxCount: number;
  minValue: number;
  maxValue: number;
}

export interface SortResponse {
  algorithm: string;
  input: number[];
  sorted: number[];
  steps: Step[];
  stats: { comparisons: number; swaps: number; writes: number; steps: number };
}

export interface SearchResponse {
  numbers: number[];
  target: number;
  index: number | null;
  found: boolean;
  steps: Step[];
  stats: { comparisons: number; steps: number };
}
