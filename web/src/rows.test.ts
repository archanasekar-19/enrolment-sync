import { describe, expect, it } from 'vitest';
import type { RowResult } from './types';
import { changeCount, filterRows, formatBytes, paginate, reasonsIn, rejectedCount } from './rows';

const rows: RowResult[] = [
  { line: 1, action: 'create', reason: 'ok', messages: [] },
  { line: 2, action: 'skip', reason: 'invalid_email', messages: ['"x" is not a valid email address'] },
  { line: 3, action: 'skip', reason: 'missing_field', messages: ['last_name is empty'] },
  { line: 4, action: 'conflict', reason: 'role_conflict_in_file', messages: [] },
];
describe('rejectedCount', () => {
  it('counts skips and conflicts only', () => {
    expect(rejectedCount({ create: 3, update: 2, unchanged: 10, skip: 1, conflict: 4 })).toBe(5);
  });
});

describe('formatBytes', () => {
  it('uses the largest sensible unit', () => {
    expect(formatBytes(512)).toBe('512 B');
    expect(formatBytes(2048)).toBe('2.0 KB');
    expect(formatBytes(25 * 1024 * 1024)).toBe('25.0 MB');
  });
});
describe('filterRows', () => {
  it('keeps everything when both filters are "all"', () => {
    expect(filterRows(rows, { action: 'all', reason: 'all' })).toHaveLength(4);
  });

  it('filters by action and reason together', () => {
    expect(filterRows(rows, { action: 'skip', reason: 'all' }).map((r) => r.line)).toEqual([2, 3]);
    expect(filterRows(rows, { action: 'skip', reason: 'missing_field' }).map((r) => r.line)).toEqual([3]);
  });
});

describe('reasonsIn', () => {
  it('lists each reason once, sorted', () => {
    expect(reasonsIn([...rows, rows[1]!])).toEqual(['invalid_email', 'missing_field', 'ok', 'role_conflict_in_file']);
  });
});

describe('changeCount', () => {
  it('counts creates and updates only', () => {
    expect(changeCount({ create: 3, update: 2, unchanged: 10, skip: 1, conflict: 4 })).toBe(5);
  });
});

describe('paginate', () => {
  const numbers = Array.from({ length: 250 }, (_, i) => i + 1);

  it('returns the requested page', () => {
    const page = paginate(numbers, 2, 100);
    expect(page.items[0]).toBe(101);
    expect(page.pageCount).toBe(3);
  });

  it('keeps the page number in range', () => {
    expect(paginate(numbers, 99, 100).page).toBe(3);
    expect(paginate([], 1, 100)).toEqual({ items: [], page: 1, pageCount: 1 });
  });
});