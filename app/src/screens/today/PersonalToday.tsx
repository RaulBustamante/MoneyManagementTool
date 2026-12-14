import { CapLine, EnvelopeLine } from '../../components/Budget'
import { Columns } from '../../components/Columns'
import { Icon } from '../../components/Icon'
import { LevelPanel } from '../../components/LevelPanel'
import { Money } from '../../components/Money'
import { Section } from '../../components/ScreenHead'
import { CommitmentRow, Row, RowText } from '../../components/rows'
import { WishRow } from '../../components/WishRow'
import { isWaiting } from '../../lib/allocation'
import { capitalize, dayAndMonth, daysBetween, longDate, weekdayName } from '../../lib/dates'
import { BENEFIT_TYPES } from '../../lib/labels'
import { formatMoney } from '../../lib/money'
import { knownFree } from '../../lib/pending'
import { navigate } from '../../lib/router'
import { useScreenSize } from '../../lib/screen'
import { dueTotal } from '../../lib/rules'
import { useOverview } from '../../state/ledger'
import { useUi } from '../../state/ui'
import { useOpenCommitment } from '../../state/useOpenCommitment'
import { Breakdown } from './Breakdown'
import { Hero } from './Hero'

const MAX_WISHES = 3

export function PersonalToday() {
  const { overview } = useOverview()
  const { open } = useUi()
  const { cycle, today } = overview
  const collects = cycle.is_payday_today || cycle.is_pay_overdue
  const hasFigure = knownFree(overview) !== null && cycle.next_payday !== null
  const isWide = useScreenSize() === 'wide'

  const main = (
    <>
      <p className="eyebrow-line">{capitalize(longDate(today))}{cycle.iso_week !== null && ` · semana ${cycle.iso_week}`}</p>
      <Hero />
      {hasFigure && (
        <div className="actions">
          <button className={collects ? 'btn btn-secondary' : 'btn btn-primary'} type="button" onClick={() => open({ kind: 'afford' })}>¿Me alcanza?</button>
          {overview.debts.some((debt) => !debt.payroll_deducted && debt.balance_cents > 0) && (
            <button className="btn btn-secondary" type="button" onClick={() => open({ kind: 'debtPayment' })}>Abonar a deuda</button>
          )}
        </div>
      )}
      {overview.adjustment !== null && overview.closing === null && (
        <p className="note"><strong>Tu ajuste de esta semana:</strong> {overview.adjustment.text}</p>
      )}
      {overview.closing !== null && (
        <section className="section panel">
          <h2 className="panel-title">Cierra tu semana {overview.closing.iso_week}</h2>
          <p className="panel-text">Confirma tus saldos con el banco, reparte tu cobro, mira cómo te fue y elige una cosa que ajustar. Son unos 5 minutos.</p>
          <button className="btn btn-secondary btn-block" type="button" style={{ marginTop: 12 }} onClick={() => navigate('/cierre')}>Hacer el cierre</button>
        </section>
      )}
      {overview.closing === null && !collects && hasFigure && isWaiting(overview.allocation) && (
        <section className="section panel">
          <h2 className="panel-title">Dale destino a tu cobro</h2>
          <p className="panel-text">Cubierto lo que vence y lo esencial, quedan <strong className="num">{formatMoney(overview.allocation.rest_cents ?? 0)}</strong> para repartir con tus reglas.</p>
          <button className="btn btn-secondary btn-block" type="button" style={{ marginTop: 12 }} onClick={() => open({ kind: 'allocate' })}>Repartir mi cobro</button>
        </section>
      )}
      {!overview.ledger.setup_completed && (
        <section className="section panel">
          <h2 className="panel-title">Tu Foto de hoy está a medias</h2>
          <p className="panel-text">Con todas tus cuentas, deudas y pagos, la cifra de arriba es de fiar.</p>
          <button className="btn btn-secondary btn-block" type="button" style={{ marginTop: 12 }} onClick={() => navigate('/foto')}>Seguir con la foto</button>
        </section>
      )}
      <DueUntilPayday />
      {overview.wishes.length > 0 && (
        <Section title="Lo quiero comprar" aside={<button className="link" type="button" onClick={() => navigate('/quiero')}>Ver lista</button>}>
          <ul className="rows">{overview.wishes.slice(0, MAX_WISHES).map((wish) => <WishRow key={wish.id} wish={wish} />)}</ul>
        </Section>
      )}
      <Incoming />
    </>
  )
  const side = (
    <>
      {isWide && hasFigure && overview.free !== null && (
        <section className="panel breakdown">
          <h2 className="panel-title">Cómo salió</h2>
          <Breakdown free={overview.free} />
        </section>
      )}
      {overview.ledger.setup_completed && (
        <LevelPanel><button className="hero-link" type="button" onClick={() => navigate('/plan')}>Ver tu plan<Icon name="chevronRight" small /></button></LevelPanel>
      )}
      <ThisWeek />
      <ToConfirm />
    </>
  )

  return <><h1 className="visually-hidden">Hoy</h1><Columns main={main} side={side} /></>
}

function DueUntilPayday() {
  const { overview } = useOverview()
  const openCommitment = useOpenCommitment()
  const { next_payday: payday } = overview.cycle
  const until = payday ?? overview.today
  const due = overview.agenda.filter((commitment) => commitment.due_on <= until)
  const title = overview.pay === null ? 'Por pagar' : `Hasta el ${weekdayName(overview.pay.weekday)}`

  return (
    <Section title={title} aside={due.length > 0 && <span className="is-comprometido num">{formatMoney(dueTotal(overview, due))} por pagar</span>}>
      {due.length === 0
        ? <p className="empty">Nada por pagar{payday !== null && ' antes de tu siguiente cobro'}.</p>
        : <ul className="rows">{due.map((commitment) => <CommitmentRow key={commitment.id} commitment={commitment} today={overview.today} onClick={() => openCommitment(commitment)} />)}</ul>}
    </Section>
  )
}

/** PRE-01: money that is owed to the person and is never counted before it arrives. */
function Incoming() {
  const { overview } = useOverview()
  const { open } = useUi()
  if (overview.benefits.length === 0) return null

  return (
    <Section title="Por recibir">
      <ul className="rows">
        {overview.benefits.map((benefit) => (
          <Row key={benefit.id} onClick={() => open({ kind: 'benefit', benefit })}>
            <RowText
              title={BENEFIT_TYPES[benefit.type]}
              sub={benefit.expected_on < overview.today ? <span className="is-faltante">Lo esperabas el {dayAndMonth(benefit.expected_on)}</span> : `Esperado el ${dayAndMonth(benefit.expected_on)}; todavía no cuenta en tu libre`}
            />
            <span className="row-amount"><Money cents={benefit.expected_cents} tone="muted" /></span>
          </Row>
        ))}
      </ul>
    </Section>
  )
}

function ThisWeek() {
  const { overview } = useOverview()
  const { open } = useUi()
  const caps = overview.categories.filter((category) => category.weekly_cap_cents !== null)
  const envelopes = overview.envelopes.filter((envelope) => envelope.balance_cents > 0)
  if (caps.length === 0 && envelopes.length === 0) return null

  return (
    <Section title="Esta semana">
      {caps.map((category) => <CapLine key={category.id} category={category} onClick={() => open({ kind: 'category', category })} />)}
      {envelopes.map((envelope) => <EnvelopeLine key={envelope.id} envelope={envelope} onClick={() => open({ kind: 'envelope', envelope })} />)}
    </Section>
  )
}

/** MOT-04: says what the figure could be missing instead of pretending it is exact. */
function ToConfirm() {
  const { overview } = useOverview()
  const { open } = useUi()
  const accounts = overview.accounts.filter((account) => account.stale && (account.for_living || account.liquid))
  const cards = overview.debts.filter((debt) => debt.missing_statement)
  const rates = overview.fx.filter((quote) => quote.stale && quote.rate !== null)
  if (accounts.length + cards.length + rates.length === 0) return null

  return (
    <Section title="Por confirmar">
      <ul className="rows">
        {accounts.map((account) => (
          <Row key={account.id} onClick={() => open({ kind: 'reconcile', account })}>
            <RowText title={account.name} sub={account.updated_on === null ? 'Sin confirmar con tu banco' : `Sin confirmar desde hace ${daysBetween(account.updated_on, overview.today)} días`} />
            <span className="row-amount"><Money cents={account.balance_cents} currency={account.currency} tone="muted" /></span>
          </Row>
        ))}
        {cards.map((debt) => (
          <Row key={`d${debt.id}`} onClick={() => open({ kind: 'statement', debt })}>
            <RowText title={debt.name} sub={debt.last_cut_on === null ? 'Falta su estado de cuenta' : `Su último corte es del ${dayAndMonth(debt.last_cut_on)}`} />
            <span className="row-action">Capturar</span>
          </Row>
        ))}
        {rates.map((quote) => (
          <Row key={quote.currency} onClick={() => open({ kind: 'rate' })}>
            <RowText title="Tipo de cambio del dólar" sub={quote.rate_on === null ? 'Sin fecha' : `Es del ${dayAndMonth(quote.rate_on)}`} />
            <span className="row-action">Actualizar</span>
          </Row>
        ))}
      </ul>
    </Section>
  )
}
