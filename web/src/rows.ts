import type { Action, Reason, RowResult, Summary } from './types';

export interface RowFilter {
  action: Action | 'all';
  reason: Reason | 'all';
}

export function filterRows(rows: RowResult[], filter: RowFilter): RowResult[] {
  return rows.filter(
    (row) =>
      (filter.action === 'all' || row.action === filter.action) &&
      (filter.reason === 'all' || row.reason === filter.reason),
  );
}

/** The reason codes that actually occur, so the filter only offers useful choices. */
export function reasonsIn(rows: RowResult[]): Reason[] {
  return [...new Set(rows.map((row) => row.reason))].sort();
}

/** How many rows applying would write: creates plus updates. */
export function changeCount(summary: Summary): number {
  return summary.create + summary.update;
}

export interface Page<T> {
  items: T[];
  page: number;
  pageCount: number;
}

/** Large files can have 200,000 rows; the table shows one page at a time. */
export function paginate<T>(items: T[], page: number, pageSize: number): Page<T> {
  const pageCount = Math.max(1, Math.ceil(items.length / pageSize));
  const current = Math.min(Math.max(1, page), pageCount);
  const start = (current - 1) * pageSize;

  return { items: items.slice(start, start + pageSize), page: current, pageCount };
}

/** Rows that will not be imported: skipped or in conflict. */
export function rejectedCount(summary: Summary): number {
  return summary.skip + summary.conflict;
}


/** "1.2 MB" style sizes for the chosen file. */
export function formatBytes(bytes: number): string {
  if (bytes < 1024) {
    return `${bytes} B`;
  }
  const units = ['KB', 'MB', 'GB'];
  let value = bytes / 1024;
  let unit = 0;
  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024;
    unit++;
  }

  return `${value.toFixed(1)} ${units[unit]}`;
}