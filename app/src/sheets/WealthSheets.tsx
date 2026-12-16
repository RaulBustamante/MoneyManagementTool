import { useState } from 'react'
import { AmountField, DateRow, Form, MoneyRow, NumberRow, SelectRow, Submit, TextRow } from '../components/form'
import { StatementLine } from '../components/Figures'
import { Money } from '../components/Money'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { addDays } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import type { Investment, WealthDebt, WealthGoal } from '../lib/types'
import { CONDITIONS, debtConditions, WORST_CASE_MONTHS } from '../lib/wealth'
import { useOverview } from '../state/ledger'
import { useAction } from '../state/useAction'

/** INV-01: what an investment, the Afore or the INFONAVIT subaccount is worth today, from its statement. */
export function ValuationSheet({ investment }: { investment: Pick<Investment, 'id' | 'name' | 'value_cents'> }) {
  const { url } = useOverview()
  const { run, busy, error } = useAction()
  const [amount, setAmount] = useState(moneyInput(investment.value_cents))
  const cents = parseMoney(amount)
  const difference = cents === null ? 0 : cents - investment.value_cents

  return (
    <Sheet title={investment.name}>
      <Form onSubmit={() => void run((uuid) => api('POST', `${url}/accounts/${investment.id}/value`, { value_cents: cents, client_uuid: uuid }), () => 'Listo. Valor actualizado.')}>
        <p className="screen-lead">¿Cuánto vale hoy según tu estado de cuenta?</p>
        <AmountField value={amount} onChange={setAmount} label="Valor de hoy" />
        <ul className="statement">
          <StatementLine label="La app dice" value={<Money cents={investment.value_cents} />} />
          <StatementLine
            label={difference < 0 ? 'Perdió' : 'Ganó'}
            detail="Cuenta como rendimiento, no como dinero que pusiste o sacaste"
            value={difference === 0 ? <span className="is-muted">Igual</span> : <Money cents={Math.abs(difference)} sign={difference < 0 ? '−' : '+'} tone={difference < 0 ? 'faltante' : 'libre'} />}
          />
        </ul>
        <Submit busy={busy} error={error} disabled={cents === null || cents < 0}>Guardar el valor</Submit>
      </Form>
    </Sheet>
  )
}

/** INV-03: a lot, a down payment or anything worth having, with where its money is kept. */
export function WealthGoalSheet({ goal }: { goal?: WealthGoal }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const places = overview.accounts.filter((account) => !['credit_card', 'loan', 'payable'].includes(account.type))
  const [name, setName] = useState(goal?.name ?? '')
  const [accountId, setAccountId] = useState<number | null>(goal?.account_id ?? places.find((account) => !account.for_living)?.id ?? places[0]?.id ?? null)
  const [target, setTarget] = useState(moneyInput(goal?.target_cents))
  const [targetOn, setTargetOn] = useState(goal?.target_on ?? '')
  const targetCents = parseMoney(target)
  const body = { name: name.trim(), account_id: accountId, target_cents: targetCents, target_on: targetOn || null }

  return (
    <Sheet title={goal?.name ?? 'Nueva meta de patrimonio'}>
      <Form onSubmit={() => void run((key) => (goal === undefined ? api('POST', `${url}/wealth-goals`, body, key) : api('PATCH', `${url}/wealth-goals/${goal.id}`, body)), () => 'Listo. Meta guardada.')}>
        <div>
          <TextRow label="Qué quieres comprar" value={name} onChange={setName} placeholder="Enganche del terreno" autoFocus={goal === undefined} />
          <MoneyRow label="Cuánto necesitas" value={target} onChange={setTarget} />
          <SelectRow<number> label="Dónde lo guardas" hint="Lo que tenga esa cuenta es lo que llevas" value={accountId ?? 0} options={places.map((account) => ({ value: account.id, label: account.name }))} onChange={setAccountId} />
          <DateRow label="Para cuándo" hint="Opcional: con fecha te dice cuánto poner cada semana" value={targetOn} onChange={setTargetOn} min={addDays(overview.today, 1)} />
        </div>
        <p className="fine-print">Compra solo propiedad privada con escritura: revisa el folio real, pide el certificado de libertad de gravamen y firma ante notario.</p>
        <Submit busy={busy} error={error} disabled={name.trim() === '' || accountId === null || targetCents === null || targetCents <= 0}>Guardar meta</Submit>
        {goal !== undefined && <Remove label="Archivar meta" confirm="Sí, archivarla" busy={busy} onConfirm={() => void run(() => api('PATCH', `${url}/wealth-goals/${goal.id}`, { archived: true }), () => 'Meta archivada.')} />}
      </Form>
    </Sheet>
  )
}

/** INV-04: checks a debt against the four conditions; it is marked productive only if it passes all. */
export function DebtReviewSheet({ debt }: { debt: WealthDebt }) {
  const { url } = useOverview()
  const { run, busy, error } = useAction()
  const [income, setIncome] = useState('')
  const [payment, setPayment] = useState('')
  const [yieldPercent, setYieldPercent] = useState('')
  const [cost, setCost] = useState(debt.cat === null ? '' : String(Number(debt.cat)))
  const [buffer, setBuffer] = useState('')
  const numbers = {
    incomeCents: parseMoney(income) ?? 0,
    paymentCents: parseMoney(payment) ?? 0,
    returnPercent: Number(yieldPercent.replace(',', '.')) || 0,
    costPercent: Number(cost.replace(',', '.')) || 0,
    bufferCents: parseMoney(buffer) ?? 0,
  }
  const checks = debtConditions(numbers)
  const passes = CONDITIONS.every((condition) => checks[condition.key])

  return (
    <Sheet title={debt.name}>
      <Form onSubmit={() => void run(() => api('POST', `${url}/debts/${debt.id}/review`, {
        income_cents: numbers.incomeCents, payment_cents: numbers.paymentCents, return_percent: numbers.returnPercent, cost_percent: numbers.costPercent, buffer_cents: numbers.bufferCents,
      }), () => (passes ? 'Listo. La marcamos como deuda positiva.' : 'Listo. Todavía no es deuda positiva.'))}
      >
        <div>
          <MoneyRow label="Ingreso del activo al mes" hint="Después de impuestos: la renta o lo que factura" value={income} onChange={setIncome} />
          <MoneyRow label="Pago de la deuda al mes" value={payment} onChange={setPayment} />
          <NumberRow label="Rendimiento del activo al año" hint="En %, después de impuestos" value={yieldPercent} onChange={setYieldPercent} placeholder="0" decimal />
          <NumberRow label="Costo total de la deuda al año" hint="El CAT, en %, con comisiones y seguros" value={cost} onChange={setCost} placeholder="0" decimal />
          <MoneyRow label="Guardado aparte para este activo" hint="Sin contar tu reserva del nivel 4" value={buffer} onChange={setBuffer} />
        </div>
        <ul className="conditions">
          {CONDITIONS.map((condition) => (
            <li key={condition.key} className={checks[condition.key] ? 'is-met' : 'is-missing'}>
              <span aria-hidden="true">{checks[condition.key] ? '✓' : '✗'}</span>
              <span>{condition.text}<span className="visually-hidden">{checks[condition.key] ? ': se cumple' : ': no se cumple'}</span></span>
            </li>
          ))}
        </ul>
        {numbers.paymentCents > 0 && <p className="fine-print">Para el peor caso necesitas {formatMoney(numbers.paymentCents * WORST_CASE_MONTHS)} aparte.</p>}
        <Submit busy={busy} error={error} disabled={numbers.paymentCents <= 0}>{passes ? 'Marcar como deuda positiva' : 'Guardar la revisión'}</Submit>
      </Form>
    </Sheet>
  )
}
