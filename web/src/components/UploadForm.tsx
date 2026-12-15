import { useState, type FormEvent } from 'react';

interface Props {
  busy: boolean;
  onSubmit: (file: File) => void;
}

export function UploadForm({ busy, onSubmit }: Props) {
  const [file, setFile] = useState<File | null>(null);

  function submit(event: FormEvent) {
    event.preventDefault();
    if (file !== null) {
      onSubmit(file);
    }
  }

  return (
    <form className="upload" onSubmit={submit}>
      <label>
        Enrolment export (CSV)
        <input
          type="file"
          accept=".csv,text/csv"
          onChange={(event) => setFile(event.target.files?.[0] ?? null)}
        />
      </label>
      <button type="submit" disabled={file === null || busy}>
        {busy ? 'Checking…' : 'Preview import'}
      </button>
    </form>
  );
}