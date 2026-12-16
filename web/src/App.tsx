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
    <div className="app">
      <header className="topbar">
        <div className="brand">
          <span className="brand-mark" aria-hidden="true">
            <span />
            <span />
            <span />
          </span>
          <span className="brand-name">Enrolment Sync</span>
        </div>
        <Steps current={stepIndex} />
      </header>

      <main>
        {error !== null && (
          <p className="error" role="alert">
            {error}
          </p>
        )}

        {step.name === 'choose' && (
          <section className="start">
            <h1>Check an enrolment export before it changes anything</h1>
            <p className="lead">
              Upload the CSV from the student system. You will see what happens to every row, and nothing is saved
              until you apply.
            </p>
            <UploadForm busy={busy} onSubmit={handleUpload} />
          </section>
        )}

        {step.name !== 'choose' && (
          <div className="workspace">
            <aside className="panel">
              <div className="file">
                <h1 className="file-name">{step.fileName}</h1>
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
                    <div className="confirm-buttons">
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
                  </div>
                )}

                {step.name === 'previewed' && changeCount(step.result.summary) === 0 && (
                  <p className="note">
                    Everything that can be imported is already in the database. Fix the rejected rows at the
                    source and upload a new export to import them.
                  </p>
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
            </aside>

            <ResultsTable rows={step.result.rows} filter={filter} onFilterChange={setFilter} />
          </div>
        )}
      </main>
    </div>
  );
}
