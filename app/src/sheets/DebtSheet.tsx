import { useState } from 'react'
import { AmountField, DateRow, Form, MoneyRow, More, NumberRow, SelectRow, Submit, TextRow, ToggleRow } from '../components/form'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { DEBT_TYPES, optionsOf, RECURRENCES } from '../lib/labels'
import { moneyInput, parseMoney } from '../lib/money'
import { moneyAccounts } from '../lib/rules'
import type { Debt, DebtType, Recurrence } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'

interface PlanDraft {
  id: number
  description: string
  total: string
  months: string
  billed: string
}

const number = (text: string): number | null => (text.trim() === '' || Number.isNaN(Number(text)) ? null : Number(text))

/** COM-01 to COM-04: any debt with what it takes to see it coming. */
export function DebtSheet({ debt }: { debt?: Debt }) {
  return <Sheet title={debt === undefined ? 'Agregar una deuda' : `Editar ${debt.name}`}>{debt === undefined ? <NewDebt /> : <EditDebt debt={debt} />}</Sheet>
}

function NewDebt() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [amount, setAmount] = useState('')
  const [type, setType] = useState<DebtType>('credit_card')
  const [name, setName] = useState('')
  const [creditor, setCreditor] = useState('')
  const [currency, setCurrency] = useState('MXN')
  const [installment, setInstallment] = useState('')
  const [nextDue, setNextDue] = useState('')
  const [recurrence, setRecurrence] = useState<Recurrence>('monthly')
  const [sequence, setSequence] = useState('')
  const [sequenceTotal, setSequenceTotal] = useState('')
  const [original, setOriginal] = useState('')
  const [rate, setRate] = useState('')
  const [cat, setCat] = useState('')
  const [chosenPayroll, setChosenPayroll] = useState<boolean | null>(null)
  const [receivedId, setReceivedId] = useState(0)
  const [plans, setPlans] = useState<PlanDraft[]>([])

  const isCard = type === 'credit_card'
  const isPersonal = overview.ledger.type === 'personal'
  const isPayroll = isPersonal && (chosenPayroll ?? type === 'payroll')
  const cents = parseMoney(amount)
  const installmentCents = parseMoney(installment) ?? 0
  const changePlan = (id: number, change: Partial<PlanDraft>) => setPlans(plans.map((plan) => (plan.id === id ? { ...plan, ...change } : plan)))
  const isIncomplete = cents === null || name.trim() === '' || (installmentCents > 0 && nextDue === '')
    || plans.some((plan) => (parseMoney(plan.total) ?? 0) <= 0 || (number(plan.months) ?? 0) < 2 || number(plan.billed) === null)

  const save = () => run((key) => api('POST', `${url}/debts`, {
    type, name: name.trim(), creditor: creditor.trim() || null, currency, balance_cents: cents,
    original_cents: parseMoney(original) || null, ordinary_rate: number(rate), cat: number(cat),
    ...(isCard
      ? { installment_plans: plans.map((plan) => ({ description: plan.description.trim() || null, total_cents: parseMoney(plan.total), months: number(plan.months), billed: number(plan.billed) })) }
      : {
        payroll_deducted: isPayroll,
        received_into_account_id: receivedId || null,
        ...(installmentCents > 0 ? { installment_cents: installmentCents, next_due_on: nextDue, recurrence, installment_number: number(sequence), installment_total: number(sequenceTotal) } : {}),
      }),
  }, key), () => (isCard ? 'Tarjeta agregada. Falta capturar su último estado de cuenta.' : 'Deuda agregada. Ya la tengo en tu agenda.'))

  return (
    <Form onSubmit={() => void save()}>
      <AmountField value={amount} onChange={setAmount} label="Cuánto debes hoy" currency={currency} />
      <div>
        <SelectRow<DebtType> label="Tipo" value={type} options={optionsOf(DEBT_TYPES).filter((option) => isPersonal || option.value !== 'payroll')} onChange={setType} />
        <TextRow label="Nombre" value={name} onChange={setName} placeholder={isCard ? 'Tarjeta Oro' : 'Préstamo en línea'} />
      </div>

      {!isCard && (
        <div>
          <MoneyRow label="Cada pago es de" value={installment} onChange={setInstallment} placeholder="Opcional" />
          {installmentCents > 0 && (
            <>
              <SelectRow<Recurrence> label="Se paga" value={recurrence} options={optionsOf(RECURRENCES)} onChange={setRecurrence} />
              <DateRow label="El siguiente vence" value={nextDue} onChange={setNextDue} />
              <NumberRow label="Es el pago número" value={sequence} onChange={setSequence} placeholder="Opcional" />
              <NumberRow label="De un total de" value={sequenceTotal} onChange={setSequenceTotal} placeholder="Opcional" />
            </>
          )}
          {isPersonal && <ToggleRow label="Se descuenta de mi nómina" hint="Tu cobro ya llega sin ese dinero" checked={isPayroll} onChange={setChosenPayroll} />}
        </div>
      )}

      {isCard && (
        <More summary={plans.length === 0 ? 'Tengo compras a meses sin intereses' : `Meses sin intereses (${plans.length})`} open={plans.length > 0}>
          {plans.map((plan) => (
            <fieldset className="group" key={plan.id}>
              <legend className="visually-hidden">Compra a meses</legend>
              <TextRow label="Qué es" value={plan.description} onChange={(description) => changePlan(plan.id, { description })} placeholder="Celular" />
              <MoneyRow label="Costó" hint="Precio completo" value={plan.total} onChange={(total) => changePlan(plan.id, { total })} />
              <NumberRow label="A cuántos meses" value={plan.months} onChange={(months) => changePlan(plan.id, { months })} placeholder="12" />
              <NumberRow label="Meses ya cobrados" hint="Los que ya salieron en tus estados" value={plan.billed} onChange={(billed) => changePlan(plan.id, { billed })} placeholder="0" />
              <button className="btn btn-plain btn-block" type="button" onClick={() => setPlans(plans.filter((item) => item.id !== plan.id))}>Quitar esta compra</button>
            </fieldset>
          ))}
          <button className="btn btn-secondary btn-block" type="button" style={{ marginTop: 12 }} onClick={() => setPlans([...plans, { id: Date.now(), description: '', total: '', months: '', billed: '' }])}>Agregar compra a meses</button>
          <p className="fine-print">Ya van dentro de lo que debes hoy. Así solo se aparta la mensualidad, no el total.</p>
        </More>
      )}

      <More summary="Tasa, acreedor y más">
        <NumberRow label="Tasa anual" hint="En %, para estimar intereses" value={rate} onChange={setRate} decimal placeholder="Opcional" />
        <NumberRow label="CAT" hint="En %, viene en tu contrato" value={cat} onChange={setCat} decimal placeholder="Opcional" />
        <TextRow label="Acreedor" value={creditor} onChange={setCreditor} placeholder="Opcional" />
        <SelectRow label="Moneda" value={currency} options={[{ value: 'MXN', label: 'Pesos' }, { value: 'USD', label: 'Dólares' }]} onChange={setCurrency} />
        {!isCard && <MoneyRow label="Empezó en" hint="Para ver cuánto llevas pagado" value={original} onChange={setOriginal} placeholder="Opcional" />}
        {!isCard && (
          <SelectRow
            label="Me acaban de depositar" value={receivedId} onChange={setReceivedId}
            options={[{ value: 0, label: 'No, ya la debía' }, ...moneyAccounts(overview).filter((account) => account.currency === currency).map((account) => ({ value: account.id, label: `Sí, en ${account.name}` }))]}
          />
        )}
      </More>
      <Submit busy={busy} error={error} disabled={isIncomplete}>Agregar deuda</Submit>
    </Form>
  )
}

function EditDebt({ debt }: { debt: Debt }) {
  const { url } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const [name, setName] = useState(debt.name)
  const [creditor, setCreditor] = useState(debt.creditor ?? '')
  const [rate, setRate] = useState(debt.ordinary_rate === null ? '' : String(debt.ordinary_rate))
  const [cat, setCat] = useState(debt.cat === null ? '' : String(debt.cat))
  const [original, setOriginal] = useState(moneyInput(debt.original_cents))
  const account = { id: debt.account_id, name: debt.name, currency: debt.currency, balance_cents: debt.balance_cents }

  return (
    <Form onSubmit={() => void run(() => api('PATCH', `${url}/debts/${debt.id}`, {
      name: name.trim(), creditor: creditor.trim() || null, ordinary_rate: number(rate), cat: number(cat), original_cents: parseMoney(original) || null,
    }))}
    >
      <div>
        <TextRow label="Nombre" value={name} onChange={setName} />
        <TextRow label="Acreedor" value={creditor} onChange={setCreditor} placeholder="Opcional" />
        <NumberRow label="Tasa anual" hint="En %" value={rate} onChange={setRate} decimal placeholder="Opcional" />
        <NumberRow label="CAT" hint="En %" value={cat} onChange={setCat} decimal placeholder="Opcional" />
        <MoneyRow label="Empezó en" hint="Para ver cuánto llevas pagado" value={original} onChange={setOriginal} placeholder="Opcional" />
      </div>
      <Submit busy={busy} error={error} disabled={name.trim() === ''}>Guardar</Submit>
      <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'reconcile', account, owed: true })}>Corregir cuánto debo</button>
      {debt.balance_cents === 0 && <Remove label="Archivar deuda" confirm="Sí, ya la liquidé" busy={busy} onConfirm={() => void run(() => api('PATCH', `${url}/debts/${debt.id}`, { archived: true }), () => `${debt.name} quedó en cero y archivada.`)} />}
    </Form>
  )
}
