import { useMemo, useState } from 'react';
import { filterRows, paginate, reasonsIn, type RowFilter } from '../rows';
import type { Reason, RowResult } from '../types';

const PAGE_SIZE = 100;

interface Props {
  rows: RowResult[];
  filter: RowFilter;
  onFilterChange: (filter: RowFilter) => void;
}

export function ResultsTable({ rows, filter, onFilterChange }: Props) {
  const [page, setPage] = useState(1);
  const [lastFilter, setLastFilter] = useState(filter);

  // Back to the first page whenever the filter changes, wherever it was changed from.
  if (lastFilter !== filter) {
    setLastFilter(filter);
    setPage(1);
  }

  const reasons = useMemo(() => reasonsIn(rows), [rows]);
  const filtered = useMemo(() => filterRows(rows, filter), [rows, filter]);
  const current = paginate(filtered, page, PAGE_SIZE);

  return (
    <section className="results">
      <div className="results-head">
        <label className="reason-filter">
          Reason
          <select
            value={filter.reason}
            onChange={(e) => onFilterChange({ ...filter, reason: e.target.value as Reason | 'all' })}
          >
            <option value="all">Any reason</option>
            {reasons.map((reason) => (
              <option key={reason} value={reason}>
                {reason}
              </option>
            ))}
          </select>
        </label>
        <p className="results-count">
          Showing {filtered.length.toLocaleString()} of {rows.length.toLocaleString()} rows
          {(filter.action !== 'all' || filter.reason !== 'all') && (
            <button type="button" className="link" onClick={() => onFilterChange({ action: 'all', reason: 'all' })}>
              Show all
            </button>
          )}
        </p>
      </div>

      <div className="table-scroll">
        <table>
          <thead>
            <tr>
              <th scope="col" className="num">
                Line
              </th>
              <th scope="col">Result</th>
              <th scope="col">Reason</th>
              <th scope="col">Details</th>
            </tr>
          </thead>
          <tbody>
            {current.items.map((row) => (
              <tr key={row.line} className={row.action}>
                <td className="num">{row.line}</td>
                <td className="result">{row.action}</td>
                <td className="reason">{row.reason}</td>
                <td>{row.messages.join('; ')}</td>
              </tr>
            ))}
            {current.items.length === 0 && (
              <tr>
                <td colSpan={4} className="empty">
                  No rows match. Choose another result or reason, or show all rows.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {current.pageCount > 1 && (
        <nav className="pager" aria-label="Pages">
          <button type="button" onClick={() => setPage(current.page - 1)} disabled={current.page === 1}>
            Previous
          </button>
          <span>
            Page {current.page} of {current.pageCount}
          </span>
          <button type="button" onClick={() => setPage(current.page + 1)} disabled={current.page === current.pageCount}>
            Next
          </button>
        </nav>
      )}
    </section>
  );
}