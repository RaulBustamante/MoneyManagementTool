import type { ReactNode } from 'react'
import { committedCents, DESTINATIONS } from '../lib/allocation'
import { dayName } from '../lib/dates'
import type { Account, Allocation, AllocationLine } from '../lib/types'
import { StatementLine } from './Figures'
import { Money } from './Money'
import { Section } from './ScreenHead'

/** RN-14: the pay in two layers, first what is committed and then the rest. It adds up to the pay. */
export function AllocationView({ allocation, until, reserve, aside }: { allocation: Allocation; until: string; reserve: Account | undefined; aside?: ReactNode }) {
  const committed: [string, number][] = [
    ['Pagos que vencen', allocation.due_payments_cents],
    ['Esencial de la semana', allocation.essential_pending_cents],
    ['Tarjetas', allocation.card_reserve_cents],
  ]

  return (
    <div className="allocation">
      <Section small title={`1. Lo obligado hasta el ${dayName(until)}`} aside={<Money cents={committedCents(allocation)} tone="comprometido" />}>
        <ul className="statement">
          {committed.filter(([, cents]) => cents > 0).map(([label, cents]) => <StatementLine key={label} label={label} value={<Money cents={cents} />} />)}
          {committedCents(allocation) === 0 && <StatementLine label="Nada por pagar" value={<Money cents={0} tone="muted" />} />}
        </ul>
      </Section>
      {allocation.rest_cents !== null && allocation.rest_cents > 0 && (
        <Section small title="2. Lo demás, con tus reglas" aside={aside}>
          <ul className="statement">
            {allocation.lines.map((line) => <StatementLine key={line.to} label={DESTINATIONS[line.to].name} detail={`${line.bp / 100} % · ${detailOf(line, reserve, allocation.allocated)}`} value={<Money cents={line.cents} />} />)}
            <StatementLine total label="Sin destino" value={<Money cents={0} tone="libre" />} />
          </ul>
        </Section>
      )}
    </div>
  )
}

function detailOf(line: AllocationLine, reserve: Account | undefined, allocated: boolean): string {
  if (line.to !== 'reserve_transfer') return DESTINATIONS[line.to].detail
  const hasPlace = allocated ? line.account_id !== undefined : reserve !== undefined
  return hasPlace ? `pasa a ${reserve?.name ?? 'tu reserva'}` : 'se queda libre: falta la cuenta de tu colchón'
}
