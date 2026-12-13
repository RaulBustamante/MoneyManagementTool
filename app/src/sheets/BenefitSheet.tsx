import { useState } from 'react'
import { AmountField, DateRow, Form, SelectRow, Submit } from '../components/form'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { addDays } from '../lib/dates'
import { BENEFIT_TYPES, optionsOf } from '../lib/labels'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import { moneyAccounts } from '../lib/rules'
import type { Benefit, BenefitType } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useAction, whatIsLeft } from '../state/useAction'

/** PRE-01, RN-19: a benefit is expected until it arrives; only then it is income. */
export function BenefitSheet({ benefit }: { benefit?: Benefit }) {
  return <Sheet title={benefit === undefined ? 'Prestación por recibir' : BENEFIT_TYPES[benefit.type]}>{benefit === undefined ? <NewBenefit /> : <Receive benefit={benefit} />}</Sheet>
}

function NewBenefit() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [amount, setAmount] = useState('')
  const [type, setType] = useState<BenefitType>('aguinaldo')
  const [date, setDate] = useState('')
  const cents = parseMoney(amount) ?? 0

  return (
    <Form onSubmit={() => void run((key) => api('POST', `${url}/benefits`, { type, expected_cents: cents, expected_on: date }, key), () => 'Listo. No cuenta en tu libre hasta que llegue.')}>
      <AmountField value={amount} onChange={setAmount} label="Cuánto esperas, en pesos" />
      <div>
        <SelectRow<BenefitType> label="Qué es" value={type} options={optionsOf(BENEFIT_TYPES)} onChange={setType} />
        <DateRow label="Lo esperas el" value={date} onChange={setDate} min={addDays(overview.today, -60)} />
      </div>
      <Submit busy={busy} error={error} disabled={cents <= 0 || date === ''}>Agregar</Submit>
    </Form>
  )
}

function Receive({ benefit }: { benefit: Benefit }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview).filter((account) => account.currency === 'MXN')
  const [amount, setAmount] = useState(moneyInput(benefit.expected_cents))
  const [accountId, setAccountId] = useState<number | null>(overview.pay?.account_id ?? accounts[0]?.id ?? null)
  const [date, setDate] = useState(overview.today)
  const cents = parseMoney(amount) ?? 0

  return (
    <Form onSubmit={() => void run((uuid) => api('POST', `${url}/benefits/${benefit.id}/receive`, { account_id: accountId, amount_cents: cents, occurred_on: date, client_uuid: uuid }), (next) => `Recibiste ${formatMoney(cents)}. ${whatIsLeft(next).replace('Listo. ', '')}`)}>
      <p className="screen-lead" style={{ marginTop: 0 }}>¿Ya te llegó? Registra lo que entró a tu cuenta.</p>
      <AmountField value={amount} onChange={setAmount} label="Cuánto llegó, en pesos" autoFocus={false} />
      <div>
        <SelectRow label="Entró a" value={accountId} options={accounts.map((account) => ({ value: account.id, label: account.name }))} onChange={setAccountId} />
        <DateRow label="Cuándo llegó" value={date} onChange={setDate} max={overview.today} min={addDays(overview.today, -60)} />
      </div>
      <Submit busy={busy} error={error} disabled={cents <= 0 || accountId === null}>Ya lo recibí</Submit>
      <Remove label="Quitar de lo que espero" confirm="Sí, quitarla" busy={busy} onConfirm={() => void run(() => api('DELETE', `${url}/benefits/${benefit.id}`), () => 'Listo. Ya no la espero.')} />
    </Form>
  )
}
