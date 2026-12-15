import type { ImportResult } from './types';

/** Thrown for any non-2xx answer, carrying the API's own error message. */
export class ApiError extends Error {}

async function send<T>(url: string, init?: RequestInit): Promise<T> {
  const response = await fetch(url, init);
  const body: unknown = await response.json().catch(() => null);

  if (!response.ok) {
    const message =
      typeof body === 'object' && body !== null && 'error' in body && typeof body.error === 'string'
        ? body.error
        : `Request failed (${response.status})`;
    throw new ApiError(message);
  }

  return body as T;
}

export async function uploadFile(file: File): Promise<string> {
  const form = new FormData();
  form.append('file', file);
  const { id } = await send<{ id: string }>('/api/uploads', { method: 'POST', body: form });

  return id;
}

export function preview(id: string): Promise<ImportResult> {
  return send<ImportResult>(`/api/uploads/${id}/preview`);
}

export function apply(id: string): Promise<ImportResult> {
  return send<ImportResult>(`/api/uploads/${id}/apply`, { method: 'POST' });
}

export function rejectsUrl(id: string): string {
  return `/api/uploads/${id}/rejects.csv`;
}