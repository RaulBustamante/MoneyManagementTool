import type { ReactNode } from 'react'
import { api } from '../../lib/api'
import { dayName } from '../../lib/dates'
import { formatMoney } from '../../lib/money'
import { suggestMove } from '../../lib/rules'
import { useOverview } from '../../state/ledger'
import { useUi } from '../../state/ui'
import { useAction } from '../../state/useAction'

/** MOT-03: one concrete move for the shortfall, done with one tap. */
export function SuggestedMove() {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const move = suggestMove(overview)
  const short = -(overview.free?.free_cents ?? 0)
  const stillShort = (cents: number, covers: boolean) => (covers ? '' : ` Aún te faltarían ${formatMoney(short - cents)}.`)

  let text: ReactNode
  let action: { label: string; run: () => void } | null = null

  if (move.kind === 'release') {
    const isDebt = move.envelope.type === 'debt_extra'
    text = `usa ${formatMoney(move.cents)} de tu apartado ${isDebt ? 'para deuda. El abono extra puede esperar una semana; un pago atrasado no.' : `"${move.envelope.name}". Puede esperar una semana; un pago atrasado no.`}${stillShort(move.cents, move.covers)}`
    action = {
      label: `Usar ${formatMoney(move.cents)} del apartado`,
      run: () => void run((key) => api('POST', `${url}/envelopes/${move.envelope.id}/release`, { amount_cents: move.cents }, key)),
    }
  } else if (move.kind === 'reserve') {
    const to = overview.accounts.find((account) => account.id === overview.pay?.account_id) ?? overview.accounts.find((account) => account.for_living)
    text = `pasa ${formatMoney(move.cents)} de ${move.account.name}${to === undefined ? '' : ` a ${to.name}`}. Para esto es una reserva; la repones con tu siguiente cobro.${stillShort(move.cents, move.covers)}`
    if (to !== undefined) {
      action = {
        label: `Pasar ${formatMoney(move.cents)}`,
        run: () => void run((uuid) => api('POST', `${url}/transfers`, { from_account_id: move.account.id, to_account_id: to.id, amount_cents: move.cents, client_uuid: uuid })),
      }
    }
  } else if (move.kind === 'postpone') {
    const { commitment } = move
    text = `pide otra fecha para ${commitment.name ?? 'tu pago'} (${formatMoney(commitment.remaining_cents, commitment.currency)}) antes del ${dayName(commitment.due_on)}. Avisar a tiempo casi siempre evita el recargo.`
    if (commitment.debt_id === null) action = { label: 'Cambiar su fecha', run: () => open({ kind: 'commitment', commitment }) }
  } else {
    text = 'revisa si falta registrar un ingreso o confirmar el saldo de una cuenta.'
  }

  return (
    <div className="note note-short">
      <p><strong>Jugada sugerida:</strong> {text}</p>
      {error !== null && <p className="form-error" role="alert">{error}</p>}
      {action !== null && <button className="btn btn-secondary btn-block" type="button" disabled={busy} onClick={action.run}>{busy ? 'Un momento…' : action.label}</button>}
    </div>
  )
}
