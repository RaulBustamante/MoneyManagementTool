import { useState } from 'react'
import { StatementLine } from '../components/Figures'
import { TextRow } from '../components/form'
import { Money } from '../components/Money'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { dayAndMonth, longDate } from '../lib/dates'
import { formatMoney } from '../lib/money'
import type { Movement } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'

/** MOV-04, RN-18: nothing is erased; a mistake is voided with its reason and stays in the history. */
export function MovementSheet({ movement }: { movement: Movement }) {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const [isVoiding, setVoiding] = useState(false)
  const [reason, setReason] = useState('')
  const { original } = movement

  return (
    <Sheet title={movement.title}>
      <div className="stack">
        <p className={movement.voided ? 'sheet-figure num is-voided' : 'sheet-figure num'}>{formatMoney(movement.amount_cents)}</p>
        <ul className="statement">
          <StatementLine label="Fecha" value={longDate(movement.occurred_on, overview.today)} />
          {movement.account !== null && <StatementLine label="Cuenta" value={movement.account.name} />}
          {movement.category !== null && movement.category.name !== movement.title && <StatementLine label="Categoría" value={movement.category.name} />}
          {original !== null && <StatementLine label="En su moneda" detail={original.rate_on === null ? undefined : `A $${Number(original.rate).toFixed(2)}, del ${dayAndMonth(original.rate_on)}`} value={<Money cents={original.cents} currency={original.currency} />} />}
          {movement.parts.map((part) => <StatementLine key={part.name} label={part.name} value={<Money cents={part.cents} />} />)}
          {movement.installment_months !== null && <StatementLine label="A meses" value={`${movement.installment_months} sin intereses`} />}
          {movement.planned !== null && <StatementLine label="Estaba planeado" value={movement.planned ? 'Sí' : 'No'} />}
          {movement.note !== null && <StatementLine label="Nota" value={movement.note} />}
          {movement.voided && <StatementLine label="Anulado" value={movement.void_reason ?? 'Sin motivo'} />}
        </ul>
        {error !== null && <p className="form-error" role="alert">{error}</p>}
        {isVoiding
          ? (
            <>
              <div><TextRow label="Motivo" value={reason} onChange={setReason} placeholder="Opcional" maxLength={140} /></div>
              <button className="btn btn-danger btn-block" type="button" disabled={busy} onClick={() => void run(() => api('POST', `${url}/transactions/${movement.id}/void`, { reason: reason.trim() || null }))}>{busy ? 'Anulando…' : 'Sí, anular'}</button>
            </>
          )
          : (
            <div className="choice-list">
              {movement.editable && overview.business === null && <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'record', movement })}>Corregir</button>}
              {movement.voidable && <button className="btn btn-plain btn-block" type="button" onClick={() => setVoiding(true)}>Anular movimiento</button>}
            </div>
          )}
      </div>
    </Sheet>
  )
}
