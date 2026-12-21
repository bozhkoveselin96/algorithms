import { useCallback, useEffect, useMemo, useState } from 'react';
import { api } from './api';
import { Bars } from './components/Bars';
import { Transport } from './components/Transport';
import { buildTimeline, describeStep, type Frame } from './timeline';
import type { AlgorithmInfo, Limits, SearchResponse, SortResponse } from './types';
import { usePlayback } from './usePlayback';

/**
 * What is on stage:
 *  - idle:   a fresh list waiting to be sorted
 *  - sort:   replaying a sort PHP has already done
 *  - search: replaying a binary search on the sorted list
 */
type Run =
  | { mode: 'idle'; numbers: number[] }
  | { mode: 'sort'; result: SortResponse }
  | { mode: 'search'; result: SearchResponse };

const DEFAULT_COUNT = 24;

export function App() {
  const [algorithms, setAlgorithms] = useState<AlgorithmInfo[]>([]);
  const [limits, setLimits] = useState<Limits | null>(null);
  const [selectedId, setSelectedId] = useState('quick');
  const [count, setCount] = useState(DEFAULT_COUNT);
  const [run, setRun] = useState<Run>({ mode: 'idle', numbers: [] });
  const [speed, setSpeed] = useState(20);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [customInput, setCustomInput] = useState('');
  const [target, setTarget] = useState('');

  const selected = algorithms.find((a) => a.id === selectedId);

  // Wraps every API call: shows a spinner state and surfaces PHP's error messages.
  const call = useCallback(async <T,>(action: () => Promise<T>): Promise<T | undefined> => {
    setBusy(true);
    setError(null);
    try {
      return await action();
    } catch (e) {
      setError(e instanceof Error ? e.message : String(e));
      return undefined;
    } finally {
      setBusy(false);
    }
  }, []);

  const newRandomList = useCallback(
    async (size: number) => {
      const data = await call(() => api.random(size));
      if (data) setRun({ mode: 'idle', numbers: data.numbers });
    },
    [call],
  );

  // Load the catalogue and a first list.
  useEffect(() => {
    void (async () => {
      const data = await call(() => api.algorithms());
      if (!data) return;
      setAlgorithms(data.algorithms);
      setLimits(data.limits);
      await newRandomList(DEFAULT_COUNT);
    })();
  }, [call, newRandomList]);

  const frames: Frame[] = useMemo(() => {
    switch (run.mode) {
      case 'idle':
        return buildTimeline(run.numbers, []);
      case 'sort':
        return buildTimeline(run.result.input, run.result.steps);
      case 'search':
        return buildTimeline(run.result.numbers, run.result.steps, true);
    }
  }, [run]);

  // Results from PHP start playing right away; a fresh list just sits there.
  const playback = usePlayback(frames, speed, run.mode !== 'idle');
  const frame = frames[playback.position]!;
  const currentNumbers = run.mode === 'idle' ? run.numbers : run.mode === 'sort' ? run.result.input : run.result.numbers;
  const finishedSort = run.mode === 'sort' && playback.position === playback.last;
  const sortedNumbers = run.mode === 'sort' ? run.result.sorted : run.mode === 'search' ? run.result.numbers : null;

  // Fixed scale for the whole run, so bars only move when values move.
  const [minValue, maxValue] = useMemo(
    () => [Math.min(0, ...currentNumbers), Math.max(0, ...currentNumbers)],
    [currentNumbers],
  );

  const sort = async () => {
    const numbers = run.mode === 'idle' ? run.numbers : currentNumbers;
    const result = await call(() => api.sort(selectedId, numbers));
    if (result) setRun({ mode: 'sort', result });
  };

  const search = async () => {
    if (!sortedNumbers) return;
    const value = Number.parseInt(target, 10);
    if (Number.isNaN(value)) {
      setError('Type a whole number to search for.');
      return;
    }
    const result = await call(() => api.search(sortedNumbers, value));
    if (result) setRun({ mode: 'search', result });
  };

  const applyCustomInput = () => {
    const numbers = customInput
      .split(/[\s,;]+/)
      .filter(Boolean)
      .map((token) => Number(token));
    if (numbers.some((n) => !Number.isInteger(n))) {
      setError('Use whole numbers separated by commas or spaces.');
      return;
    }
    setError(null);
    setRun({ mode: 'idle', numbers });
  };

  const pickAlgorithm = (id: string) => {
    setSelectedId(id);
    if (run.mode !== 'idle') setRun({ mode: 'idle', numbers: currentNumbers });
  };

  // Keyboard shortcuts: Space, ←, →, Home, End.
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if (e.target instanceof HTMLInputElement && e.target.type !== 'range') return;
      const actions: Record<string, () => void> = {
        ' ': playback.toggle,
        ArrowLeft: () => playback.seek(playback.position - 1),
        ArrowRight: () => playback.seek(playback.position + 1),
        Home: () => playback.seek(0),
        End: () => playback.seek(playback.last),
      };
      const action = actions[e.key];
      if (action) {
        e.preventDefault();
        action();
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [playback]);

  const caption = describeStep(
    frame,
    frames[playback.position - 1],
    run.mode === 'search' ? 'search' : 'sort',
    run.mode === 'search' ? run.result.target : undefined,
  );

  const searchOutcome =
    run.mode === 'search' && playback.position === playback.last
      ? run.result.found
        ? `Found ${run.result.target} at index ${run.result.index} after ${run.result.stats.comparisons} checks.`
        : `${run.result.target} is not in the list (${run.result.stats.comparisons} checks).`
      : null;

  return (
    <div className="app">
      <header className="header">
        <div>
          <h1>
            Algorithms <span className="accent">step by step</span>
          </h1>
          <p className="tagline">
            Every comparison and swap you see was made by <strong>PHP 8.6</strong> on the server. The browser just
            replays the recording.
          </p>
        </div>
        <span className="badge">
          <span className="dot" /> PHP engine
        </span>
      </header>

      {error && (
        <div className="error" role="alert">
          {error}
          <button className="link" onClick={() => setError(null)}>
            dismiss
          </button>
        </div>
      )}

      <main className="layout">
        <section className="card stage-card">
          <div className="stage-head">
            <h2>{run.mode === 'search' ? 'Binary Search' : (selected?.name ?? 'Loading…')}</h2>
            <span className="mode">{run.mode === 'idle' ? 'not sorted yet' : run.mode === 'sort' ? 'sorting' : 'searching'}</span>
          </div>

          <Bars
            frame={frame}
            minValue={minValue}
            maxValue={maxValue}
            searchTarget={run.mode === 'search' ? run.result.target : undefined}
          />

          <p className="caption" aria-live="polite">
            {searchOutcome ?? (finishedSort ? `Sorted in ${frames.length - 1} steps.` : caption)}
          </p>

          <Transport
            position={playback.position}
            last={playback.last}
            playing={playback.playing}
            speed={speed}
            disabled={run.mode === 'idle'}
            onToggle={playback.toggle}
            onSeek={playback.seek}
            onSpeed={setSpeed}
          />

          <dl className="stats">
            <div>
              <dt>Comparisons</dt>
              <dd>{frame.counts.comparisons}</dd>
            </div>
            <div>
              <dt>Swaps</dt>
              <dd>{frame.counts.swaps}</dd>
            </div>
            <div>
              <dt>Writes</dt>
              <dd>{frame.counts.writes}</dd>
            </div>
            <div>
              <dt>Size</dt>
              <dd>{frame.values.length}</dd>
            </div>
          </dl>

          <ul className="legend">
            <li className="compare">compare</li>
            <li className="swap">swap</li>
            <li className="set">write</li>
            <li className="pivot">pivot</li>
            <li className="sorted">final place</li>
            <li className="found">found</li>
          </ul>
        </section>

        <aside className="sidebar">
          <section className="card">
            <h3>1. Pick an algorithm</h3>
            <div className="algorithms">
              {algorithms.map((a) => (
                <button
                  key={a.id}
                  className={`algorithm ${a.id === selectedId ? 'active' : ''}`}
                  onClick={() => pickAlgorithm(a.id)}
                  disabled={busy}
                >
                  <span>{a.name}</span>
                  <small>{a.complexity.average}</small>
                </button>
              ))}
            </div>
            {selected && (
              <>
                <p className="description">{selected.description}</p>
                <table className="complexity">
                  <thead>
                    <tr>
                      <th>Best</th>
                      <th>Average</th>
                      <th>Worst</th>
                      <th>Memory</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>{selected.complexity.best}</td>
                      <td>{selected.complexity.average}</td>
                      <td>{selected.complexity.worst}</td>
                      <td>{selected.complexity.space}</td>
                    </tr>
                  </tbody>
                </table>
              </>
            )}
          </section>

          <section className="card">
            <h3>2. Choose the numbers</h3>
            <label className="slider">
              <span>
                Size <strong>{count}</strong>
              </span>
              <input
                type="range"
                min={limits?.minCount ?? 2}
                max={Math.min(limits?.maxCount ?? 100, 80)}
                value={count}
                onChange={(e) => setCount(Number(e.target.value))}
                onMouseUp={() => void newRandomList(count)}
                onKeyUp={() => void newRandomList(count)}
                onTouchEnd={() => void newRandomList(count)}
              />
            </label>
            <button className="secondary" onClick={() => void newRandomList(count)} disabled={busy}>
              🎲 New random list
            </button>
            <div className="custom">
              <input
                type="text"
                placeholder="…or type your own: 5, 3, -2, 8"
                value={customInput}
                onChange={(e) => setCustomInput(e.target.value)}
                onKeyDown={(e) => e.key === 'Enter' && applyCustomInput()}
              />
              <button className="secondary" onClick={applyCustomInput} disabled={!customInput.trim()}>
                Use
              </button>
            </div>
          </section>

          <section className="card">
            <h3>3. Run it</h3>
            <button className="primary" onClick={() => void sort()} disabled={busy || currentNumbers.length === 0}>
              {busy ? 'Asking PHP…' : `Sort with ${selected?.name.replace(/ \(.*\)/, '') ?? 'PHP'}`}
            </button>

            <div className={`search ${sortedNumbers ? '' : 'locked'}`}>
              <p>Then try binary search on the sorted list:</p>
              <div className="custom">
                <input
                  type="number"
                  placeholder="number to find"
                  value={target}
                  onChange={(e) => setTarget(e.target.value)}
                  onKeyDown={(e) => e.key === 'Enter' && void search()}
                  disabled={!sortedNumbers}
                />
                <button className="secondary" onClick={() => void search()} disabled={busy || !sortedNumbers}>
                  Search
                </button>
              </div>
              {sortedNumbers && (
                <button className="link" onClick={() => setTarget(String(sortedNumbers[Math.floor(Math.random() * sortedNumbers.length)]))}>
                  pick one from the list
                </button>
              )}
            </div>
          </section>
        </aside>
      </main>

      <footer className="footer">
        Started in 2021 as a learning project at IT Talents · revived in 2026 with PHP 8.6, React and Claude
      </footer>
    </div>
  );
}
