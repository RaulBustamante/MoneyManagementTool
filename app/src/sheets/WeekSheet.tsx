import { StatementLine } from '../components/Figures'
import { Sheet } from '../components/Sheet'
import { WeekView } from '../components/WeekView'
import { dayRange } from '../lib/dates'
import type { ClosedWeek } from '../lib/types'

const FOLLOW_UP = { true: 'Cumplido', false: 'No se cumplió' } as const

/** CIE-05: a closed week as it was on the day of its close. */
export function WeekSheet({ week }: { week: ClosedWeek }) {
  return (
    <Sheet title={`Semana ${week.iso_week}`}>
      <div className="stack">
        <p className="fine-print" style={{ margin: 0 }}>{dayRange(week.from, week.to)}. Así quedó el día de su cierre.</p>
        <WeekView week={week} />
        {week.adjustment !== null && (
          <ul className="statement">
            <StatementLine label={week.adjustment} detail="Lo que decidiste ajustar" value={week.adjustment_met === null ? 'Por revisar' : FOLLOW_UP[`${week.adjustment_met}`]} />
          </ul>
        )}
      </div>
    </Sheet>
  )
}
