import { useState } from 'react'
import { Columns } from '../components/Columns'
import { Segmented } from '../components/form'
import { Meter } from '../components/Meter'
import { Money } from '../components/Money'
import { ScreenHead, Section } from '../components/ScreenHead'
import { CommitmentRow } from '../components/rows'
import { StatementLine } from '../components/Figures'
import { addDays, dayAndMonth, dayName, dayRange } from '../lib/dates'
import { DEBT_TYPES } from '../lib/labels'
import { navigate } from '../lib/router'
import { useScreenSize } from '../lib/screen'
import { dueTotal, EXPENSIVE_CAT, paidPercent } from '../lib/rules'
import { formatMoney, sum } from '../lib/money'
import type { Commitment, Debt, PaidOffDebt } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useOpenCommitment } from '../state/useOpenCommitment'
import { useRemote } from '../state/useRemote'

/** COM-01, COM-05: what is owed and when it comes due. */
export function Commitments() {
  const { overview } = useOverview()
  const { open } = useUi()
  const [view, setView] = useState<'date' | 'debt'>('date')
  const owed = sum(overview.debts, (debt) => debt.balance_mxn_cents)
  const { next_payday: payday } = overview.cycle
  const due = payday === null ? [] : overview.agenda.filter((commitment) => commitment.due_on <= payday)
  const isWide = useScreenSize() === 'wide'
  const head = (
    <ScreenHead title="Compromisos" guide="deudas">
      {overview.debts.length === 0 ? 'No tienes deudas registradas.' : <>Debes <strong><Money cents={owed} /></strong> en {overview.debts.length === 1 ? '1 deuda' : `${overview.debts.length} deudas`}.</>}
      {payday !== null && <> Hasta el {dayName(payday)} pagas <strong><Money cents={dueTotal(overview, due)} tone="comprometido" /></strong>.</>}
    </ScreenHead>
  )

  // What comes due and what is owed answer each other, so a wide screen shows both at once.
  if (isWide) {
    return (
      <>
        {head}
        <Columns
          main={<Section title="Lo que viene" aside={<button className="link" type="button" onClick={() => open({ kind: 'commitment' })}>Agregar un pago</button>}><Agenda /></Section>}
          side={<><Section title="Tus deudas" aside={<button className="link" type="button" onClick={() => open({ kind: 'debt' })}>Agregar una deuda</button>}><Debts debts={overview.debts} /></Section><PaidOff /></>}
        />
      </>
    )
  }

  return (
    <>
      {head}
      <Segmented label="Vista" value={view} onChange={setView} options={[{ value: 'date', label: 'Por fecha' }, { value: 'debt', label: 'Por deuda' }]} />
      {view === 'date' ? <Agenda /> : <><Debts debts={overview.debts} /><PaidOff /></>}
      <div className="section">
        {view === 'date'
          ? <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'commitment' })}>Agregar un pago</button>
          : <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'debt' })}>Agregar una deuda</button>}
      </div>
    </>
  )
}

function Agenda() {
  const { overview } = useOverview()
  const { agenda, today, cycle, pay } = overview
  if (agenda.length === 0) return <p className="empty">Nada agendado. Agrega lo que pagas cada mes y lo verás venir antes de que venza.</p>

  const first = cycle.next_payday ?? `${today.slice(0, 7)}-31`
  const second = pay?.following_payday ?? null
  // Far away, what repeats every week says nothing new: it is named once instead of filling the screen.
  const later = agenda.filter((c) => c.due_on > (second ?? first))
  const weekly = [...new Map(later.filter((c) => c.recurrence === 'weekly').map((c) => [c.name, c])).values()]
  const groups: [string, Commitment[]][] = [
    [cycle.next_payday === null ? 'Este mes' : `Hasta el ${dayName(first)}`, agenda.filter((c) => c.due_on <= first)],
    [second === null ? '' : dayRange(addDays(first, 1), second), agenda.filter((c) => second !== null && c.due_on > first && c.due_on <= second)],
    ['Más adelante', later.filter((c) => c.recurrence !== 'weekly')],
  ]
  return (
    <>
      {groups.filter(([, items]) => items.length > 0).map(([title, items]) => <Group key={title} title={title} items={items} />)}
      {weekly.length > 0 && <p className="fine-print">Y cada semana: {weekly.map((c) => `${c.name} (${formatMoney(c.amount_cents, c.currency)})`).join(', ')}.</p>}
    </>
  )
}

function Group({ title, items }: { title: string; items: Commitment[] }) {
  const { overview } = useOverview()
  const openCommitment = useOpenCommitment()
  return (
    <Section small title={title} aside={<Money cents={dueTotal(overview, items)} tone="comprometido" />}>
      <ul className="rows">{items.map((item) => <CommitmentRow key={item.id} commitment={item} today={overview.today} onClick={() => openCommitment(item)} />)}</ul>
    </Section>
  )
}

/** COM-09: what each debt already paid off cost over what was borrowed. */
function PaidOff() {
  const { url } = useOverview()
  const { data } = useRemote<{ data: PaidOffDebt[] }>(`${url}/paid-off-debts`)
  const debts = data?.data ?? []
  if (debts.length === 0) return null
  const cost = sum(debts, (debt) => debt.cost_cents)
  return (
    <Section title="Deudas que ya liquidaste" aside={<Money cents={cost} tone="muted" />}>
      <p className="fine-print" style={{ marginTop: 0 }}>Te costaron <strong>{formatMoney(cost)}</strong> en intereses, IVA, comisiones y seguros, además de lo que pediste.</p>
      <ul className="statement">
        {debts.map((debt) => (
          <StatementLine
            key={debt.id} label={debt.name}
            detail={`Pagaste ${formatMoney(debt.paid_cents)} por ${formatMoney(debt.original_cents)}${debt.from === null ? '' : `, del ${dayAndMonth(debt.from)}`} al ${dayAndMonth(debt.paid_off_on)}`}
            value={debt.cost_percent === null ? formatMoney(debt.cost_cents) : `${formatMoney(debt.cost_cents)} (${debt.cost_percent} %)`}
          />
        ))}
      </ul>
    </Section>
  )
}

function Debts({ debts }: { debts: Debt[] }) {
  if (debts.length === 0) return <p className="empty">Sin deudas. Si debes algo, agrégalo: verlo completo es el primer paso para bajarlo.</p>
  return (
    <ul className="rows debts">
      {debts.map((debt) => {
        const paid = paidPercent(debt)
        const detail = [debt.cat === null ? DEBT_TYPES[debt.type] : `CAT ${debt.cat} %`, paid === null ? null : `llevas ${paid} % pagado`].filter(Boolean).join(' · ')
        return (
          <li key={debt.id}>
            <button className="row row-debt" type="button" onClick={() => navigate(`/deudas/${debt.id}`)}>
              <span className="row-line">
                <span className="row-title">{debt.name}{(debt.cat ?? 0) > EXPENSIVE_CAT && <> <span className="tag tag-faltante">cara</span></>}{debt.payroll_deducted && <> <span className="tag">por nómina</span></>}</span>
                <span className="row-amount"><Money cents={debt.balance_cents} currency={debt.currency} /></span>
              </span>
              <span className="row-sub">{detail}</span>
              {paid !== null && <Meter value={paid} total={100} label={`Pagado de ${debt.name}`} />}
            </button>
          </li>
        )
      })}
    </ul>
  )
}
