import { ACTIONS, type Action, type Summary } from '../types';

const LABELS: Record<Action, string> = {
  create: 'New',
  update: 'Changed',
  unchanged: 'Unchanged',
  skip: 'Skipped',
  conflict: 'Conflict',
};

interface Props {
  summary: Summary;
  selected: Action | 'all';
  onSelect: (action: Action | 'all') => void;
}

/**
 * The whole file at a glance: one bar split in proportion to what will happen to
 * each row. Each part is also a button that filters the table to those rows.
 */
export function CompositionBar({ summary, selected, onSelect }: Props) {
  const total = ACTIONS.reduce((sum, action) => sum + summary[action], 0);
  const present = ACTIONS.filter((action) => summary[action] > 0);

  return (
    <section className="composition" aria-label="What will happen to each row">
      <div className="composition-bar" aria-hidden="true">
        {present.map((action) => (
          <span key={action} className={`segment ${action}`} style={{ flexGrow: summary[action] }} />
        ))}
      </div>

      <div className="composition-keys">
        {ACTIONS.map((action) => (
          <button
            key={action}
            type="button"
            className={`key ${action}`}
            aria-pressed={selected === action}
            disabled={summary[action] === 0}
            onClick={() => onSelect(selected === action ? 'all' : action)}
          >
            <span className="key-count">{summary[action].toLocaleString()}</span>
            <span className="key-label">{LABELS[action]}</span>
          </button>
        ))}
        <span className="composition-total">{total.toLocaleString()} rows</span>
      </div>
    </section>
  );
}