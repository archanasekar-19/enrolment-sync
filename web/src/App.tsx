import { useState } from 'react';
import { apply, preview, rejectsUrl, uploadFile } from './api';
import { CompositionBar } from './components/CompositionBar';
import { ResultsTable } from './components/ResultsTable';
import { Steps } from './components/Steps';
import { UploadForm } from './components/UploadForm';
import { changeCount, rejectedCount, type RowFilter } from './rows';
import type { ImportResult } from './types';

/** The screen moves through these steps; each one carries only what it needs. */
type Step =
  | { name: 'choose' }
  | { name: 'previewed'; id: string; fileName: string; result: ImportResult }
  | { name: 'applied'; id: string; fileName: string; result: ImportResult };

const ALL_ROWS: RowFilter = { action: 'all', reason: 'all' };

export default function App() {
  const [step, setStep] = useState<Step>({ name: 'choose' });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [confirming, setConfirming] = useState(false);
  const [filter, setFilter] = useState<RowFilter>(ALL_ROWS);

  async function run(task: () => Promise<void>) {
    setBusy(true);
    setError(null);
    try {
      await task();
    } catch (e) {
      setError(e instanceof Error ? e.message : 'The request failed. Check that the API is running and try again.');
    } finally {
      setBusy(false);
    }
  }

  const handleUpload = (file: File) =>
    run(async () => {
      const id = await uploadFile(file);
      const result = await preview(id);
      setFilter(ALL_ROWS);
      setStep({ name: 'previewed', id, fileName: file.name, result });
    });

  const handleApply = (id: string, fileName: string) =>
    run(async () => {
      const result = await apply(id);
      setConfirming(false);
      setFilter(ALL_ROWS);
      setStep({ name: 'applied', id, fileName, result });
    });

  function startOver() {
    setConfirming(false);
    setError(null);
    setStep({ name: 'choose' });
  }

  const stepIndex = step.name === 'choose' ? 0 : step.name === 'previewed' ? 1 : 2;

  return (
    <main>
      <header className="masthead">
        <h1>Enrolment Sync</h1>
        <p>Bring the student system's enrolment export into Moodle: check what will change, then apply it.</p>
      </header>

      <Steps current={stepIndex} />

      {error !== null && (
        <p className="error" role="alert">
          {error}
        </p>
      )}

      {step.name === 'choose' && <UploadForm busy={busy} onSubmit={handleUpload} />}

      {step.name !== 'choose' && (
        <>
          <div className="file-bar">
            <h2>{step.fileName}</h2>
            {step.name === 'previewed' ? (
              <p className="status">Checked against the database. Nothing has been saved.</p>
            ) : (
              <p className="status saved" role="status">
                Saved: {step.result.summary.create.toLocaleString()} created,{' '}
                {step.result.summary.update.toLocaleString()} updated.
              </p>
            )}
          </div>

          <CompositionBar
            summary={step.result.summary}
            selected={filter.action}
            onSelect={(action) => setFilter({ ...filter, action })}
          />

          <div className="actions">
            {step.name === 'previewed' && !confirming && (
              <button
                type="button"
                className="primary"
                disabled={busy || changeCount(step.result.summary) === 0}
                onClick={() => setConfirming(true)}
              >
                {changeCount(step.result.summary) === 0
                  ? 'Nothing to apply'
                  : `Apply ${changeCount(step.result.summary).toLocaleString()} changes`}
              </button>
            )}

            {step.name === 'previewed' && confirming && (
              <div className="confirm" role="group" aria-label="Confirm apply">
                <p>
                  Create {step.result.summary.create.toLocaleString()} and update{' '}
                  {step.result.summary.update.toLocaleString()} enrolments.
                  {rejectedCount(step.result.summary) > 0 &&
                    ` ${rejectedCount(step.result.summary).toLocaleString()} rows will be left out.`}
                </p>
                <button
                  type="button"
                  className="primary"
                  disabled={busy}
                  onClick={() => handleApply(step.id, step.fileName)}
                >
                  {busy ? 'Applying…' : 'Apply changes'}
                </button>
                <button type="button" disabled={busy} onClick={() => setConfirming(false)}>
                  Cancel
                </button>
              </div>
            )}

            {rejectedCount(step.result.summary) > 0 && (
              <a className="button" href={rejectsUrl(step.id)} download="rejects.csv">
                Download {rejectedCount(step.result.summary).toLocaleString()} rejected rows
              </a>
            )}

            <button type="button" className="quiet" disabled={busy} onClick={startOver}>
              Check another file
            </button>
          </div>

          <ResultsTable rows={step.result.rows} filter={filter} onFilterChange={setFilter} />
        </>
      )}
    </main>
  );
}