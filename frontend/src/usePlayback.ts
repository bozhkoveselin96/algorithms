import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Moves a cursor through the frames of a timeline at `stepsPerSecond`.
 * Fast speeds advance several frames per animation tick.
 */
export function usePlayback(frames: readonly unknown[], stepsPerSecond: number, autoplay: boolean) {
  const [position, setPosition] = useState(0);
  const [playing, setPlaying] = useState(false);
  const last = frames.length - 1;

  // A new timeline starts from the beginning, playing if asked to.
  useEffect(() => {
    setPosition(0);
    setPlaying(autoplay && frames.length > 1);
  }, [frames]); // Deliberately not `autoplay`: only a new timeline resets playback.

  const carry = useRef(0);
  useEffect(() => {
    if (!playing) return;

    let frameId = 0;
    let previousTime = performance.now();
    carry.current = 0;

    const tick = (now: number) => {
      carry.current += ((now - previousTime) / 1000) * stepsPerSecond;
      previousTime = now;

      const advance = Math.floor(carry.current);
      if (advance > 0) {
        carry.current -= advance;
        setPosition((p) => Math.min(p + advance, last));
      }
      frameId = requestAnimationFrame(tick);
    };

    frameId = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(frameId);
  }, [playing, stepsPerSecond, last]);

  // Stop at the end.
  useEffect(() => {
    if (playing && position >= last) setPlaying(false);
  }, [playing, position, last]);

  const play = useCallback(() => {
    if (last <= 0) return;
    if (position >= last) setPosition(0); // Replay from the start.
    setPlaying(true);
  }, [last, position]);

  const toggle = useCallback(() => (playing ? setPlaying(false) : play()), [playing, play]);

  const seek = useCallback(
    (to: number) => {
      setPlaying(false);
      setPosition(Math.max(0, Math.min(to, last)));
    },
    [last],
  );

  return { position: Math.min(position, Math.max(last, 0)), playing, play, toggle, seek, last };
}
