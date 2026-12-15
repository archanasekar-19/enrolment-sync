const STEPS = ['Choose a file', 'Check the changes', 'Apply'] as const;

/** Where the person is in the three-step flow. 0, 1 or 2. */
export function Steps({ current }: { current: number }) {
  return (
    <ol className="steps">
      {STEPS.map((label, index) => (
        <li
          key={label}
          className={index < current ? 'done' : index === current ? 'current' : undefined}
          aria-current={index === current ? 'step' : undefined}
        >
          <span className="step-number">{index + 1}</span>
          {label}
        </li>
      ))}
    </ol>
  );
}