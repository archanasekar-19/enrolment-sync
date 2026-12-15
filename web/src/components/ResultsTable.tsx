import { useMemo, useState } from 'react';
import { filterRows, paginate, reasonsIn, type RowFilter } from '../rows';
import { ACTIONS, type Action, type Reason, type RowResult } from '../types';

const PAGE_SIZE = 100;

export function ResultsTable({ rows }: { rows: RowResult[] }) {
  const [filter, setFilter] = useState<RowFilter>({ action: 'all', reason: 'all' });
  const [page, setPage] = useState(1);

  const reasons = useMemo(() => reasonsIn(rows), [rows]);
  const filtered = useMemo(() => filterRows(rows, filter), [rows, filter]);
  const current = paginate(filtered, page, PAGE_SIZE);

  function changeFilter(next: Partial<RowFilter>) {
    setFilter({ ...filter, ...next });
    setPage(1);
  }

  return (
    <section>
      <div className="filters">
        <label>
          Action
          <select value={filter.action} onChange={(e) => changeFilter({ action: e.target.value as Action | 'all' })}>
            <option value="all">All</option>
            {ACTIONS.map((action) => (
              <option key={action} value={action}>
                {action}
              </option>
            ))}
          </select>
        </label>
        <label>
          Reason
          <select value={filter.reason} onChange={(e) => changeFilter({ reason: e.target.value as Reason | 'all' })}>
            <option value="all">All</option>
            {reasons.map((reason) => (
              <option key={reason} value={reason}>
                {reason}
              </option>
            ))}
          </select>
        </label>
        <span className="count">
          {filtered.length} of {rows.length} rows
        </span>
      </div>

      <table>
        <thead>
          <tr>
            <th>Line</th>
            <th>Action</th>
            <th>Reason</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          {current.items.map((row) => (
            <tr key={row.line}>
              <td>{row.line}</td>
              <td>
                <span className={`badge ${row.action}`}>{row.action}</span>
              </td>
              <td className="reason">{row.reason}</td>
              <td>{row.messages.join('; ')}</td>
            </tr>
          ))}
          {current.items.length === 0 && (
            <tr>
              <td colSpan={4}>No rows match these filters.</td>
            </tr>
          )}
        </tbody>
      </table>

      {current.pageCount > 1 && (
        <div className="pager">
          <button onClick={() => setPage(current.page - 1)} disabled={current.page === 1}>
            Previous
          </button>
          <span>
            Page {current.page} of {current.pageCount}
          </span>
          <button onClick={() => setPage(current.page + 1)} disabled={current.page === current.pageCount}>
            Next
          </button>
        </div>
      )}
    </section>
  );
}