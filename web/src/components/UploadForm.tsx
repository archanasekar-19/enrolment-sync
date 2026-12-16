import { useRef, useState, type DragEvent, type FormEvent } from 'react';
import { formatBytes } from '../rows';

interface Props {
  busy: boolean;
  onSubmit: (file: File) => void;
}

export function UploadForm({ busy, onSubmit }: Props) {
  const [file, setFile] = useState<File | null>(null);
  const [dragging, setDragging] = useState(false);
  const input = useRef<HTMLInputElement>(null);

  function submit(event: FormEvent) {
    event.preventDefault();
    if (file !== null) {
      onSubmit(file);
    }
  }

  function drop(event: DragEvent) {
    event.preventDefault();
    setDragging(false);
    const dropped = event.dataTransfer.files[0];
    if (dropped !== undefined) {
      setFile(dropped);
    }
  }

  return (
    <form className="upload" onSubmit={submit}>
      <div
        className={`dropzone${dragging ? ' dragging' : ''}${file !== null ? ' chosen' : ''}`}
        onDragOver={(event) => {
          event.preventDefault();
          setDragging(true);
        }}
        onDragLeave={() => setDragging(false)}
        onDrop={drop}
      >
        <svg className="dropzone-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" />
          <path d="M14 3v5h5M12 18v-6M9.5 14.5 12 12l2.5 2.5" />
        </svg>
        {file === null ? (
          <>
            <p className="dropzone-title">Drop the CSV export here</p>
            <p className="dropzone-hint">or</p>
          </>
        ) : (
          <>
            <p className="dropzone-title">{file.name}</p>
            <p className="dropzone-hint">{formatBytes(file.size)}</p>
          </>
        )}
        <button type="button" onClick={() => input.current?.click()}>
          {file === null ? 'Choose a file' : 'Choose a different file'}
        </button>
        <input
          ref={input}
          className="visually-hidden"
          type="file"
          accept=".csv,text/csv"
          aria-label="Enrolment export CSV"
          onChange={(event) => setFile(event.target.files?.[0] ?? null)}
        />
      </div>

      <button type="submit" className="primary" disabled={file === null || busy}>
        {busy ? 'Checking the file…' : 'Check what will change'}
      </button>
    </form>
  );
}
