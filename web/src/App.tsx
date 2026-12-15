import { useState } from 'react';
import { apply, preview, rejectsUrl, uploadFile } from './api';
import { ResultsTable } from './components/ResultsTable';
import { SummaryBar } from './components/SummaryBar';
import { UploadForm } from './components/UploadForm';
import { changeCount } from './rows';
import type { ImportResult } from './types';

/** The screen moves through these steps; each one carries only what it needs. */
type Step =
  | { name: 'choose' }
  | { name: 'previewed'; id: string; fileName: string; result: ImportResult }
  | { name: 'applied'; id: string; fileName: string; result: ImportResult };

export default function App() {
  const [step, setStep] = useState<Step>({ name: 'choose' });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function run(task: () => Promise<void>) {
    setBusy(true);
    setError(null);
    try {
      await task();
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Something went wrong');
    } finally {
      setBusy(false);
    }
  }

  const handleUpload = (file: File) =>
    run(async () => {
      const id = await uploadFile(file);
      setStep({ name: 'previewed', id, fileName: file.name, result: await preview(id) });
    });

  const handleApply = (id: string, fileName: string) =>
    run(async () => {
      setStep({ name: 'applied', id, fileName, result: await apply(id) });
    });

  return (
    <main>
      <h1>Enrolment Sync</h1>
      <p className="lead">Upload a student-system export, check what will change, then apply it.</p>

      {error !== null && (
        <p className="error" role="alert">
          {error}
        </p>
      )}

      {step.name === 'choose' && <UploadForm busy={busy} onSubmit={handleUpload} />}

      {step.name !== 'choose' && (
        <>
          <div className="toolbar">
            <strong>{step.fileName}</strong>
            {step.name === 'previewed' ? (
              <span className="state">Preview — nothing has been saved yet</span>
            ) : (
              <span className="state done">Applied — changes saved</span>
            )}
          </div>

          <SummaryBar summary={step.result.summary} />

          <div className="actions">
            {step.name === 'previewed' && (
              <button
                className="primary"
                disabled={busy || changeCount(step.result.summary) === 0}
                onClick={() => handleApply(step.id, step.fileName)}
              >
                {busy ? 'Applying…' : `Apply ${changeCount(step.result.summary)} changes`}
              </button>
            )}
            {step.result.summary.skip + step.result.summary.conflict > 0 && (
              <a className="button" href={rejectsUrl(step.id)} download="rejects.csv">
                Download rejects.csv
              </a>
            )}
            <button onClick={() => setStep({ name: 'choose' })} disabled={busy}>
              Import another file
            </button>
          </div>

          <ResultsTable rows={step.result.rows} />
        </>
      )}
    </main>
  );
}