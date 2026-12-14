import { useState } from 'react'
import { AmountField, Chips, DateRow, Form, SelectRow, Submit } from '../components/form'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { benefitDestination, reserveAccounts } from '../lib/allocation'
import { addDays } from '../lib/dates'
import { BENEFIT_TYPES, optionsOf } from '../lib/labels'
import { levelName } from '../lib/levels'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import { moneyAccounts } from '../lib/rules'
import type { Benefit, BenefitType, Level } from '../lib/types'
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

type BenefitDestination = 'reserve_transfer' | 'debt_extra' | 'keep_free'

const BENEFIT_DESTINATIONS: Record<BenefitDestination, string> = {
  reserve_transfer: 'Mi colchón', debt_extra: 'Abono extra a deuda', keep_free: 'Dejarlo libre',
}

/** ONB-03: money that comes once goes whole to what the level asks for, not through the weekly rules. */
function destinationText(destination: BenefitDestination, suggested: BenefitDestination, level: Level | null, lacksReserve: boolean, staysIn: string | null): string {
  if (staysIn !== null) return `Se queda en ${staysIn}, fuera de tu libre.`
  if (lacksReserve) return 'Se quedará libre: todavía no tienes una cuenta aparte para tu colchón. Agrégala en Ajustes.'
  if (destination === 'keep_free') return 'Entra completo a tu libre y cuenta para esta semana.'
  if (destination === suggested && level !== null) return `Es lo que más te acerca en tu nivel, ${levelName(level.recover ?? level.current)}.`
  return 'Solo se mueve lo que de verdad te quede libre.'
}

function Receive({ benefit }: { benefit: Benefit }) {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview).filter((account) => account.currency === 'MXN')
  const [amount, setAmount] = useState(moneyInput(benefit.expected_cents))
  const [accountId, setAccountId] = useState<number | null>(overview.pay?.account_id ?? accounts[0]?.id ?? null)
  const [date, setDate] = useState(overview.today)
  const cents = parseMoney(amount) ?? 0
  const suggested = benefitDestination(overview.level)
  const [destination, setDestination] = useState<BenefitDestination>(suggested)
  const reserve = overview.accounts.find((account) => account.id === overview.allocation_rules?.reserve_account_id)
  const lacksReserve = destination === 'reserve_transfer' && reserveAccounts(overview.accounts).length === 0
  // An account apart from the ones for living never feeds the free amount, and the reserve is already there.
  const account = accounts.find((candidate) => candidate.id === accountId)
  const staysIn = account !== undefined && !account.for_living && (destination === 'keep_free' || (destination === 'reserve_transfer' && account.id === reserve?.id)) ? account.name : null
  const order: BenefitDestination[] = suggested === 'debt_extra' ? ['debt_extra', 'reserve_transfer', 'keep_free'] : ['reserve_transfer', 'debt_extra', 'keep_free']

  const receive = () => {
    let moved = 0
    return run(async (uuid) => {
      const answer = await api<{ data: { moved_cents: number } }>('POST', `${url}/benefits/${benefit.id}/receive`, { account_id: accountId, amount_cents: cents, occurred_on: date, destination, client_uuid: uuid })
      moved = answer.data.moved_cents
    }, (next) => [
      `Recibiste ${formatMoney(cents)}.`,
      moved === 0 ? '' : destination === 'debt_extra' ? `Apartaste ${formatMoney(moved)} para tu deuda.` : `Hoy pasa ${formatMoney(moved)} a ${reserve?.name ?? 'tu colchón'} en tu banco.`,
      whatIsLeft(next).replace('Listo.', '').trim(),
    ].filter((part) => part !== '').join(' '))
  }

  return (
    <Form onSubmit={() => void receive()}>
      <p className="screen-lead" style={{ marginTop: 0 }}>¿Ya te llegó? Registra lo que entró a tu cuenta.</p>
      <AmountField value={amount} onChange={setAmount} label="Cuánto llegó, en pesos" autoFocus={false} />
      <div>
        <SelectRow label="Entró a" value={accountId} options={accounts.map((account) => ({ value: account.id, label: account.name }))} onChange={setAccountId} />
        <DateRow label="Cuándo llegó" value={date} onChange={setDate} max={overview.today} min={addDays(overview.today, -60)} />
      </div>
      <div>
        <p className="text-label">¿A dónde va?</p>
        <Chips<BenefitDestination> label="A dónde va" value={destination} onChange={setDestination} options={order.map((value) => ({ value, label: BENEFIT_DESTINATIONS[value] }))} />
        <p className="effect">{destinationText(destination, suggested, overview.level, lacksReserve, staysIn)}</p>
      </div>
      <Submit busy={busy} error={error} disabled={cents <= 0 || accountId === null}>Ya lo recibí</Submit>
      <Remove label="Quitar de lo que espero" confirm="Sí, quitarla" busy={busy} onConfirm={() => void run(() => api('DELETE', `${url}/benefits/${benefit.id}`), () => 'Listo. Ya no la espero.')} />
    </Form>
  )
}
