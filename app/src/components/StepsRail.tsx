/** On the PC the steps stay in view; on the phone the bar at the top is enough. */
export function StepsRail({ label, steps, current, reached, onGo }: {
  label: string
  steps: readonly string[]
  current: number
  reached: number
  onGo: (step: number) => void
}) {
  return (
    <nav className="steps-rail" aria-label={label}>
      <ol>
        {steps.map((title, index) => (
          <li key={title}>
            <button type="button" aria-current={index + 1 === current ? 'step' : undefined} disabled={index + 1 > reached} onClick={() => onGo(index + 1)}>
              <span className="level-index" aria-hidden="true">{index + 1}</span>{title}
            </button>
          </li>
        ))}
      </ol>
    </nav>
  )
}
