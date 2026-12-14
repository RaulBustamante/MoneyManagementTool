import { useState } from 'react'
import { AllocateForm } from '../components/AllocateForm'
import { Form, NumberRow, SelectRow, Submit } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { DESTINATIONS, isWaiting, parsePercent, percentsMissing, reserveAccounts } from '../lib/allocation'
import { formatMoney } from '../lib/money'
import { expenseCategories } from '../lib/rules'
import type { AllocationRules, Destination } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** APA-04 outside the close: for whoever only wants to give the pay its destination. */
export function AllocateSheet() {
  const { overview } = useOverview()
  const { allocation } = overview
  return (
    <Sheet title={allocation === null ? 'Reparte tu cobro' : `Cobraste ${formatMoney(allocation.pay_cents)}`}>
      {isWaiting(allocation) ? <AllocateForm allocation={allocation} /> : <p className="empty">Este cobro ya tiene destino.</p>}
    </Sheet>
  )
}

/** RN-14: the percentages of what is left once everything committed is covered. */
export function AllocationRulesSheet() {
  const { overview } = useOverview()
  return <Sheet title="Cómo se reparte tu cobro">{overview.allocation_rules !== null && <Rules rules={overview.allocation_rules} />}</Sheet>
}

function Rules({ rules }: { rules: AllocationRules }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [typed, setTyped] = useState<Record<Destination, string>>(() => Object.fromEntries(rules.shares.map((share) => [share.to, String(share.bp / 100)])) as Record<Destination, string>)
  const [reserveId, setReserveId] = useState(rules.reserve_account_id)
  const [capId, setCapId] = useState(rules.cap_category_id)
  const accounts = reserveAccounts(overview.accounts)
  const categories = expenseCategories(overview).filter((category) => !category.essential)
  const shares = rules.shares.map((share) => ({ ...share, value: parsePercent(typed[share.to]) }))
  const isReadable = shares.every((share) => share.value !== null)
  const missing = isReadable ? percentsMissing(shares.map((share) => share.value ?? 0)) : 'Usa porcentajes enteros, de 0 a 100.'
  const isSuggested = shares.every((share) => share.value === share.suggested_bp)

  return (
    <Form onSubmit={() => void run(() => api('PUT', `${url}/allocation-rules`, {
      shares: Object.fromEntries(shares.map((share) => [share.to, share.value])), reserve_account_id: reserveId, cap_category_id: capId,
    }), () => 'Listo. Así se reparte tu siguiente cobro.')}
    >
      <p className="screen-lead" style={{ marginTop: 0 }}>Primero se cubre lo que vence y lo esencial. Lo que queda de tu cobro se divide en estos porcentajes:</p>
      <div>
        {shares.map((share) => (
          <NumberRow
            key={share.to} label={DESTINATIONS[share.to].name} value={typed[share.to]} onChange={(text) => setTyped({ ...typed, [share.to]: text })}
            hint={share.value === share.suggested_bp ? DESTINATIONS[share.to].detail : `Para tu nivel: ${share.suggested_bp / 100} %`}
          />
        ))}
      </div>
      <p className="effect" aria-live="polite">{missing ?? 'Suman 100 %.'}</p>
      {!isSuggested && <button className="btn btn-plain btn-block" type="button" onClick={() => setTyped(Object.fromEntries(rules.shares.map((share) => [share.to, String(share.suggested_bp / 100)])) as Record<Destination, string>)}>Usar lo sugerido para mi nivel</button>}
      <div>
        {accounts.length > 0 && <SelectRow label="Mi colchón está en" value={reserveId} options={accounts.map((account) => ({ value: account.id, label: account.name }))} onChange={setReserveId} />}
        <SelectRow label="Para ti es el tope de" value={capId} options={categories.map((category) => ({ value: category.id, label: category.name }))} onChange={setCapId} />
      </div>
      <Submit busy={busy} error={error} disabled={missing !== null}>Guardar</Submit>
    </Form>
  )
}

/** NEG-03: how each sale of the business is split once its taxes are out. */
export function BusinessSplitSheet() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const split = overview.business?.split
  const [draw, setDraw] = useState(String((split?.owner_draw_bp ?? 0) / 100))
  const [profit, setProfit] = useState(String((split?.profit_bp ?? 0) / 100))
  const drawBp = parsePercent(draw)
  const profitBp = parsePercent(profit)
  const rest = drawBp === null || profitBp === null ? null : 10000 - drawBp - profitBp
  const isValid = rest !== null && rest >= 0

  return (
    <Sheet title="Cómo se reparte cada cobro">
      <Form onSubmit={() => void run(() => api('PATCH', url, { owner_draw_bp: drawBp, profit_bp: profitBp }), () => 'Listo. Así se reparte cada cobro.')}>
        <p className="screen-lead" style={{ marginTop: 0 }}>Porcentajes de lo que cobras sin IVA, ya apartado el ISR:</p>
        <div>
          <NumberRow label="Tu retiro" hint="lo que te pagas" value={draw} onChange={setDraw} />
          <NumberRow label="Utilidad" hint="se queda en el negocio" value={profit} onChange={setProfit} />
        </div>
        <p className="effect" aria-live="polite">{isValid ? `Para operar queda ${rest / 100} %.` : 'Entre los dos no pueden pasar de 100 %.'}</p>
        <Submit busy={busy} error={error} disabled={!isValid}>Guardar</Submit>
      </Form>
    </Sheet>
  )
}
