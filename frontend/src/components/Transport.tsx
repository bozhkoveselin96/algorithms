interface Props {
  position: number;
  last: number;
  playing: boolean;
  speed: number;
  disabled: boolean;
  onToggle: () => void;
  onSeek: (position: number) => void;
  onSpeed: (stepsPerSecond: number) => void;
}

// The speed slider is logarithmic: 1 to 500 steps per second.
const MIN_SPEED = 1;
const MAX_SPEED = 500;
const toSlider = (speed: number) => Math.log(speed / MIN_SPEED) / Math.log(MAX_SPEED / MIN_SPEED);
const fromSlider = (t: number) => Math.round(MIN_SPEED * (MAX_SPEED / MIN_SPEED) ** t);

/** Play/pause, single steps, scrubbing and speed. */
export function Transport({ position, last, playing, speed, disabled, onToggle, onSeek, onSpeed }: Props) {
  return (
    <div className="transport">
      <div className="buttons">
        <button className="icon" onClick={() => onSeek(0)} disabled={disabled} title="Back to start (Home)">
          ⏮
        </button>
        <button className="icon" onClick={() => onSeek(position - 1)} disabled={disabled} title="Step back (←)">
          ◀
        </button>
        <button className="icon play" onClick={onToggle} disabled={disabled} title="Play / pause (Space)">
          {playing ? '❚❚' : '▶'}
        </button>
        <button className="icon" onClick={() => onSeek(position + 1)} disabled={disabled} title="Step forward (→)">
          ▶❘
        </button>
        <button className="icon" onClick={() => onSeek(last)} disabled={disabled} title="Jump to end (End)">
          ⏭
        </button>
      </div>

      <input
        className="scrubber"
        type="range"
        min={0}
        max={Math.max(last, 0)}
        value={position}
        disabled={disabled}
        onChange={(e) => onSeek(Number(e.target.value))}
        aria-label="Step"
      />
      <span className="counter">
        {position} / {Math.max(last, 0)}
      </span>

      <label className="speed">
        <span>Speed</span>
        <input
          type="range"
          min={0}
          max={1}
          step={0.001}
          value={toSlider(speed)}
          onChange={(e) => onSpeed(fromSlider(Number(e.target.value)))}
          aria-label="Speed"
        />
        <span className="speed-value">{speed}/s</span>
      </label>
    </div>
  );
}
