import { ACTIONS, type Summary } from '../types';

export function SummaryBar({ summary }: { summary: Summary }) {
  return (
    <ul className="summary">
      {ACTIONS.map((action) => (
        <li key={action} className={`badge ${action}`}>
          {summary[action]} {action}
        </li>
      ))}
    </ul>
  );
}