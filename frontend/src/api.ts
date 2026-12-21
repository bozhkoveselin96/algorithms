// Thin client for the PHP API. No sorting or searching happens in the browser.

import type { AlgorithmInfo, Limits, SearchResponse, SortResponse } from './types';

async function request<T>(path: string, body?: unknown): Promise<T> {
  let response: Response;
  try {
    response = await fetch(path, {
      method: body === undefined ? 'GET' : 'POST',
      headers: body === undefined ? undefined : { 'Content-Type': 'application/json' },
      body: body === undefined ? undefined : JSON.stringify(body),
    });
  } catch {
    throw new Error('Cannot reach the PHP server. Is it running on port 8000?');
  }

  const data = (await response.json().catch(() => null)) as (T & { error?: string }) | null;
  if (!response.ok || data === null) {
    throw new Error(data?.error ?? `The PHP server answered with status ${response.status}.`);
  }
  return data;
}

export const api = {
  algorithms: () => request<{ algorithms: AlgorithmInfo[]; limits: Limits }>('/api/algorithms'),
  random: (count: number) => request<{ numbers: number[] }>(`/api/random?count=${count}`),
  sort: (algorithm: string, numbers: number[]) => request<SortResponse>('/api/sort', { algorithm, numbers }),
  search: (numbers: number[], target: number) => request<SearchResponse>('/api/search', { numbers, target }),
};
