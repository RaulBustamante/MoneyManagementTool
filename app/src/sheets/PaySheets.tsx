import { useState } from 'react'
import { AmountField, DateRow, Form, MoneyRow, More, SelectRow, Submit } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { addDays, capitalize, dayName, weekdayName } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney, sum } from '../lib/money'
import { moneyAccounts } from '../lib/rules'
import type { Pay } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction, whatIsLeft } from '../state/useAction'

const MAX_DAYS_LATE = 60

/** RN-06, RN-09: the deposit closes one cycle and opens the next; payroll debts go down with it. */
export function PaydaySheet() {
  const { overview } = useOverview()
  return <Sheet title="Registrar mi cobro">{overview.pay !== null && <Deposit pay={overview.pay} />}</Sheet>
}

function Deposit({ pay }: { pay: Pay }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const [amount, setAmount] = useState(moneyInput(pay.expected_net_cents))
  const [date, setDate] = useState(overview.cycle.is_pay_overdue && overview.cycle.next_payday !== null ? overview.cycle.next_payday : overview.today)
  const [deductions, setDeductions] = useState(() => pay.deductions.map((deduction) => ({
    ...deduction, capital: moneyInput(deduction.capital_cents), interest: moneyInput(deduction.interest_cents),
  })))
  const cents = parseMoney(amount) ?? 0
  const account = overview.accounts.find((candidate) => candidate.id === pay.account_id)
  const total = sum(deductions, (item) => (parseMoney(item.capital) ?? 0) + (parseMoney(item.interest) ?? 0))
  const change = (index: number, part: 'capital' | 'interest', text: string) => setDeductions(deductions.map((item, position) => (position === index ? { ...item, [part]: text } : item)))

  return (
    <Form onSubmit={() => void run((uuid) => api('POST', `${url}/pay-deposits`, {
      net_cents: cents, occurred_on: date, client_uuid: uuid,
      deductions: deductions
        .map((item) => ({ scheduled_payment_id: item.scheduled_payment_id, capital_cents: parseMoney(item.capital) ?? 0, interest_cents: parseMoney(item.interest) ?? 0 }))
        .filter((item) => item.capital_cents + item.interest_cents > 0),
    }), (next) => whatIsLeft(next).replace('Listo.', 'Cobro registrado.'))}
    >
      <AmountField value={amount} onChange={setAmount} label="Lo que llegó a tu cuenta, en pesos" autoFocus={false} />
      <div>
        <DateRow label="Cuándo llegó" value={date} onChange={setDate} min={addDays(overview.today, -MAX_DAYS_LATE)} max={overview.today} />
      </div>
      {deductions.length > 0 && (
        <More summary={`Además te descontaron ${formatMoney(total)}`}>
          {deductions.map((item, index) => {
            const name = overview.debts.find((debt) => debt.id === item.debt_id)?.name ?? 'Deuda'
            return (
              <div key={item.scheduled_payment_id}>
                <MoneyRow label={name} hint="a tu saldo" value={item.capital} onChange={(text) => change(index, 'capital', text)} />
                <MoneyRow label="Intereses" hint={name} value={item.interest} onChange={(text) => change(index, 'interest', text)} />
              </div>
            )
          })}
          <p className="fine-print">Ajústalo a lo que dice tu recibo de nómina.</p>
        </More>
      )}
      <p className="fine-print">Entra a {account?.name ?? 'tu cuenta'} y empieza un ciclo nuevo hasta el {dayName(pay.following_payday)}.</p>
      <Submit busy={busy} error={error} disabled={cents <= 0}>Registrar{cents > 0 && ` ${formatMoney(cents)}`}</Submit>
    </Form>
  )
}

export function PayScheduleSheet() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview).filter((account) => account.for_living && account.currency === 'MXN')
  const [weekday, setWeekday] = useState(overview.pay?.weekday ?? 5)
  const [amount, setAmount] = useState(moneyInput(overview.pay?.expected_net_cents))
  const [accountId, setAccountId] = useState<number | null>(overview.pay?.account_id ?? accounts[0]?.id ?? null)
  const cents = parseMoney(amount) ?? 0

  return (
    <Sheet title="Tu cobro">
      <Form onSubmit={() => void run(() => api('PUT', `${url}/pay-schedule`, { weekday, expected_net_cents: cents, account_id: accountId }), () => 'Listo. Ya sé cuándo cobras.')}>
        <AmountField value={amount} onChange={setAmount} label="Cuánto te llega cada semana, en pesos" />
        <div>
          <SelectRow label="Te pagan cada" value={weekday} options={[1, 2, 3, 4, 5, 6, 7].map((value) => ({ value, label: capitalize(weekdayName(value)) }))} onChange={setWeekday} />
          <SelectRow label="Te llega a" value={accountId} options={accounts.map((account) => ({ value: account.id, label: account.name }))} onChange={setAccountId} />
        </div>
        <p className="fine-print">Escribe lo que te llega a la cuenta, ya con descuentos. Si cambia cada semana, pon lo normal: al cobrar registras lo real.</p>
        <Submit busy={busy} error={error} disabled={cents <= 0 || accountId === null}>Guardar</Submit>
      </Form>
    </Sheet>
  )
}

/** RN-09: holidays and late payrolls move one payday, not the schedule. */
export function MovePaydaySheet() {
  const { overview, url } = useOverview()
  const { close } = useUi()
  const { run, busy, error } = useAction()
  const from = overview.cycle.next_payday
  const [to, setTo] = useState(from ?? overview.today)
  if (from === null) return null

  return (
    <Sheet title="Mover mi siguiente cobro">
      <Form onSubmit={() => (to === from ? close() : void run(() => api('POST', `${url}/pay-schedule/move`, { from, to }), () => `Listo. Tu siguiente cobro es el ${dayName(to)}.`))}>
        <p className="screen-lead">Solo cambia este cobro, el del {dayName(from)}. Los demás siguen igual.</p>
        <div><DateRow label="Te pagan el" value={to} onChange={setTo} min={overview.today} max={addDays(from, 14)} /></div>
        <Submit busy={busy} error={error} disabled={to === ''}>Mover</Submit>
      </Form>
    </Sheet>
  )
}
