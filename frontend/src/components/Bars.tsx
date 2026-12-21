import type { CSSProperties } from 'react';
import { activeHighlight, type Frame } from '../timeline';

interface Props {
  frame: Frame;
  /** Value range used for scaling, so bars don't jump when values move. */
  minValue: number;
  maxValue: number;
  searchTarget?: number;
}

/**
 * Draws the array as bars around a zero line: positive values grow up,
 * negative values grow down.
 */
export function Bars({ frame, minValue, maxValue, searchTarget }: Props) {
  const top = Math.max(maxValue, 0);
  const bottom = Math.min(minValue, 0);
  const span = top - bottom || 1;
  const zeroLine = (top / span) * 100; // % from the top of the stage

  const highlight = activeHighlight(frame);
  const showLabels = frame.values.length <= 32;

  return (
    <div className="stage" role="img" aria-label={`Array: ${frame.values.join(', ')}`}>
      <div className="zero-line" style={{ top: `${zeroLine}%` }} />
      {frame.values.map((value, index) => {
        const height = (Math.abs(value) / span) * 100;
        const style: CSSProperties =
          value >= 0
            ? { top: `${zeroLine - height}%`, height: `${height}%` }
            : { top: `${zeroLine}%`, height: `${height}%` };

        return (
          <div key={index} className={`slot ${classFor(frame, index, highlight)}`}>
            <div className={`bar ${value < 0 ? 'negative' : ''}`} style={style}>
              {showLabels && <span className="label">{value}</span>}
            </div>
            {searchTarget !== undefined && frame.found === index && <div className="found-ping" />}
          </div>
        );
      })}
    </div>
  );
}

function classFor(frame: Frame, index: number, highlight: ReturnType<typeof activeHighlight>): string {
  const classes: string[] = [];

  if (frame.focus && (index < frame.focus[0] || index > frame.focus[1])) classes.push('dimmed');
  if (frame.sorted[index]) classes.push('is-sorted');
  if (frame.pivot === index) classes.push('is-pivot');
  if (frame.found === index) classes.push('is-found');
  if (highlight?.indices.includes(index)) classes.push(`is-${highlight.kind}`);

  return classes.join(' ');
}
