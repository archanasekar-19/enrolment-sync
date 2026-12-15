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
      <p className="note">Nothing is saved until you apply.</p>
    </form>
  );
}