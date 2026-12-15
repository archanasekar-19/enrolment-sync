// Mirrors the PHP API's JSON. The string values are the same codes as in the brief.

export const ACTIONS = ['create', 'update', 'unchanged', 'skip', 'conflict'] as const;
export type Action = (typeof ACTIONS)[number];

export type Reason =
  | 'ok'
  | 'invalid_email'
  | 'missing_field'
  | 'bad_date'
  | 'ends_before_start'
  | 'role_conflict_in_file'
  | 'stale_source'
  | 'duplicate_in_file';

export interface RowResult {
  line: number;
  action: Action;
  reason: Reason;
  messages: string[];
}

export type Summary = Record<Action, number>;

export interface ImportResult {
  rows: RowResult[];
  summary: Summary;
}