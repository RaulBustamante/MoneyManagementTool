import type { ReactNode } from 'react'
import { answers } from '../lib/close'
import type { ClosedWeek, WeekReview } from '../lib/types'
import { Figures } from './Figures'
import { Money } from './Money'
import { Pareto } from './Pareto'

type Week = WeekReview | ClosedWeek

/** A week before or after its close reads the same: its figures, what was not planned and three questions. */
export function WeekView({ week }: { week: Week }) {
  return (
    <>
      <Figures items={figuresOf(week)} />
      <Pareto items={week.pareto} />
      {week.questions !== null && (
        <section className="section">
          <div className="section-head"><h2 className="section-title">Tres preguntas, ya contestadas</h2></div>
          <ul className="checks">
            {answers(week.questions).map((answer) => (
              <li className="check" key={answer.question}>
                <span className={answer.ok === null ? 'check-mark' : answer.ok ? 'check-mark is-yes' : 'check-mark is-no'}>{answer.ok === null ? '·' : answer.ok ? 'Sí' : 'No'}</span>
                <p><strong>{answer.question}</strong><span>{answer.detail}</span></p>
              </li>
            ))}
          </ul>
        </section>
      )}
    </>
  )
}

function figuresOf(week: Week): { label: string; value: ReactNode }[] {
  const left = week.leftover_cents
  return [
    { label: 'Gastaste', value: <Money cents={week.spent_cents} /> },
    { label: 'Sin planear', value: <Money cents={week.unplanned_cents} /> },
    { label: 'Abonaste a deuda', value: <Money cents={week.debt_paid_cents} /> },
    ...(left === null ? [] : [{ label: left < 0 ? 'Te faltó' : 'Te sobró', value: <Money cents={Math.abs(left)} tone={left < 0 ? 'faltante' : 'libre'} /> }]),
  ]
}
