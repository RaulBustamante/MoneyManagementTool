import type { ReactNode } from 'react'
import { StatementLine } from '../components/Figures'
import { Money } from '../components/Money'
import { Sheet } from '../components/Sheet'
import { dayAndMonth, dayName } from '../lib/dates'
import { formatMoney, sum } from '../lib/money'
import { navigate } from '../lib/router'
import type { Free, FreeLine } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'

type Line<G extends FreeLine['group']> = Extract<FreeLine, { group: G }>

/** MOT-02: the figure as a bank statement; every line leads to where it comes from. */
export function BreakdownSheet() {
  const { overview } = useOverview()
  const { free } = overview
  if (free === null) return null
  return <Sheet title="Cómo salió"><Breakdown free={free} /></Sheet>
}

function Breakdown({ free }: { free: Free }) {
  const { overview } = useOverview()
  const { close } = useUi()
  const linesOf = <G extends FreeLine['group']>(group: G) => free.lines.filter((line): line is Line<G> => line.group === group && line.cents !== 0)
  const go = (path: string) => () => {
    close()
    navigate(path)
  }
  const nameOf = (items: { id: number; name: string | null }[], id: number) => items.find((item) => item.id === id)?.name ?? ''
  const list = (parts: string[]): ReactNode => (parts.length === 0 ? undefined : parts.join(' · '))
  const minus = (cents: number) => <Money cents={cents} sign={cents > 0 ? '−' : undefined} tone="comprometido" />

  const living = linesOf('living')
  const payday = overview.cycle.next_payday
  const payroll = overview.agenda.filter((commitment) => commitment.payroll_deducted && payday !== null && commitment.due_on <= payday)
  const outside = overview.accounts.filter((account) => !account.for_living && !['credit_card', 'loan', 'payable'].includes(account.type) && account.balance_cents > 0)

  return (
    <>
      <ul className="statement">
        <StatementLine
          label="En cuentas para vivir" onClick={go('/ajustes')} value={<Money cents={free.living_cents} />}
          detail={list(living.map((line) => `${nameOf(overview.accounts, line.account_id)} ${formatMoney(line.native_cents, line.currency)}${line.rate === null || line.currency === 'MXN' ? '' : ` a $${Number(line.rate).toFixed(2)}`}`))}
        />
        <StatementLine
          label={payday === null ? 'Pagos' : `Pagos hasta el ${dayName(payday)}`} onClick={go('/compromisos')} value={minus(free.due_payments_cents)}
          detail={list(linesOf('due').map((line) => `${nameOf(overview.agenda, line.scheduled_payment_id)} ${formatMoney(line.cents)}`)) ?? 'Nada pendiente'}
        />
        {linesOf('card').map((line) => {
          const purchases = line.cents - line.pending_statement_cents
          return (
            <StatementLine
              key={line.debt_id} label={nameOf(overview.debts, line.debt_id)} onClick={go(`/deudas/${line.debt_id}`)} value={minus(line.cents)}
              detail={`Pago del estado ${formatMoney(line.pending_statement_cents)}${purchases > 0 ? ` + compras nuevas ${formatMoney(purchases)}` : ' · sin compras nuevas'}`}
            />
          )
        })}
        <StatementLine
          label="Esencial que falta" onClick={go('/plan')} value={minus(free.essential_pending_cents)}
          detail={list(linesOf('essential').map((line) => `${nameOf(overview.categories, line.category_id)} ${formatMoney(line.cents)}`))}
        />
        <StatementLine
          label="Apartados" onClick={go('/plan')} value={minus(free.envelopes_cents)}
          detail={list(linesOf('envelope').map((line) => `${nameOf(overview.envelopes, line.envelope_id)} ${formatMoney(line.cents)}`))}
        />
        <StatementLine
          total label={payday === null ? 'Libre' : `Libre hasta el ${dayName(payday)}`}
          value={<Money cents={free.free_cents} tone={free.free_cents < 0 ? 'faltante' : 'libre'} />}
        />
      </ul>
      <p className="fine-print">
        {outside.length > 0 && `No cuentan ${outside.map((account) => `${account.name} (${formatMoney(account.balance_cents, account.currency)})`).join(', ')}, porque no son para vivir. `}
        {payroll.length > 0 && `Lo que se descuenta por nómina (${formatMoney(sum(payroll, (commitment) => commitment.remaining_cents))}) ya viene restado de tu cobro. `}
        Una compra con tarjeta cuenta desde el día en que la haces, y su pago no se cuenta otra vez.
        {living.some((line) => line.rate_on !== null && line.currency !== 'MXN') && ` Dólares al tipo de cambio del ${dayAndMonth(living.find((line) => line.rate_on !== null && line.currency !== 'MXN')?.rate_on ?? overview.today)}.`}
      </p>
    </>
  )
}
