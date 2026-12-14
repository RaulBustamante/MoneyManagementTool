import { api } from '../lib/api'
import { allocatedText, freeAfterAllocation, reserveAccounts } from '../lib/allocation'
import { dayName } from '../lib/dates'
import { formatMoney, sum } from '../lib/money'
import type { Allocation } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'
import { AllocationView } from './AllocationView'
import { Form, Submit } from './form'
import { Money } from './Money'

/** APA-04: confirms where every peso of the pay goes. The same form lives in the close and on its own. */
export function AllocateForm({ allocation, onDone }: { allocation: Allocation; onDone?: () => void }) {
  const { overview, url, refresh } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const { free, allocation_rules: rules } = overview
  const until = overview.cycle.next_payday ?? overview.today
  const reserve = overview.accounts.find((account) => account.id === rules?.reserve_account_id)
  const caps = overview.categories.filter((category) => category.weekly_cap_cents !== null && category.id !== rules?.cap_category_id)
  const lacksReserve = reserveAccounts(overview.accounts).length === 0 && allocation.lines.some((line) => line.to === 'reserve_transfer')

  const confirm = async () => {
    const ok = await run(
      (uuid) => api('POST', `${url}/allocations`, { rest_cents: allocation.rest_cents, client_uuid: uuid }),
      (next) => allocatedText(next.allocation, next.allocation_rules, next.accounts),
    )
    if (ok) onDone?.()
    else void refresh().catch(() => null) // the figures may have moved while this was on screen
  }

  return (
    <Form onSubmit={() => void confirm()}>
      <AllocationView
        allocation={allocation} until={until} reserve={reserve}
        aside={<button className="link" type="button" onClick={() => open({ kind: 'allocationRules' })}>Cambiar reglas</button>}
      />
      {rules?.is_suggested === true && <p className="fine-print">Estos porcentajes son los sugeridos para tu nivel. Cámbialos cuando quieras.</p>}
      {lacksReserve && (
        <div className="note note-due">
          <p>Tu colchón va en una cuenta aparte de la que usas para vivir. Agrégala y esa parte se va para allá.</p>
          <button className="btn btn-secondary" type="button" onClick={() => open({ kind: 'account', reserve: true })}>Agregar la cuenta de mi colchón</button>
        </div>
      )}
      {free !== null && (
        <p className="fine-print">
          Libre hasta el {dayName(until)}: <strong><Money cents={freeAfterAllocation(free, allocation, reserve !== undefined)} tone="libre" /></strong>.
          {allocation.leftover_cents > 0 && <> Incluye los {formatMoney(allocation.leftover_cents)} que te sobraron de la semana pasada.</>}
          {caps.length > 0 && <> De ahí salen también tus otros topes, que suman {formatMoney(sum(caps, (category) => category.weekly_cap_cents ?? 0))}.</>}
        </p>
      )}
      <Submit busy={busy} busyText="Repartiendo…" error={error}>Confirmar reparto</Submit>
    </Form>
  )
}
