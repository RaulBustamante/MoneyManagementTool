import { Columns } from '../components/Columns'
import { StatementLine } from '../components/Figures'
import { RowsLoading } from '../components/Loading'
import { Meter } from '../components/Meter'
import { Money } from '../components/Money'
import { ScreenHead, Section } from '../components/ScreenHead'
import { CommitmentRow, MovementRow, Row, RowText } from '../components/rows'
import { capitalize, dayAndMonth, longDate, monthAndYear } from '../lib/dates'
import { DEBT_TYPES, RECURRENCES } from '../lib/labels'
import { formatMoney } from '../lib/money'
import { paidPercent } from '../lib/rules'
import type { Debt, DebtDetail } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useRemote } from '../state/useRemote'

const BACK = { path: '/compromisos', label: 'Compromisos' }

export function DebtScreen({ id }: { id: number }) {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const debt = overview.debts.find((candidate) => candidate.id === id)
  const { data, failure, reload } = useRemote<{ data: DebtDetail }>(`${url}/debts/${id}`)

  if (debt === undefined) return <ScreenHead back={BACK} title="Esta deuda ya no está">Se archivó o es de tu otro libro.</ScreenHead>

  const paid = paidPercent(debt)
  const detail = data?.data ?? null
  const eyebrow = [DEBT_TYPES[debt.type], debt.creditor, debt.cat === null ? null : `CAT ${debt.cat} %`].filter(Boolean).join(' · ')
  const account = { id: debt.account_id, name: debt.name, currency: debt.currency, balance_cents: debt.balance_cents }

  const main = (
    <>
      <ScreenHead back={BACK} title={debt.name} eyebrow={eyebrow}>
        {debt.balance_cents > 0 ? <>Debes <strong><Money cents={debt.balance_cents} currency={debt.currency} /></strong>{debt.balance_is_estimate && ' (estimado)'}.</> : 'No debes nada aquí.'}
        {paid !== null && paid > 0 && ` Llevas ${paid} % pagado.`}
      </ScreenHead>
      {paid !== null && <Meter value={paid} total={100} label="Pagado" />}

      {debt.payroll_deducted
        ? <p className="fine-print">Como se descuenta de tu nómina, no cuenta en "por pagar": tu cobro ya llega sin ese dinero. Al registrar cada cobro, la app baja el saldo.</p>
        : debt.balance_cents > 0 && <div className="section section-small"><button className="btn btn-primary btn-block" type="button" onClick={() => open({ kind: 'debtPayment', debtId: debt.id })}>Abonar a {debt.name}</button></div>}

      {detail === null && failure === null && <RowsLoading />}
      {detail === null && failure !== null && <p className="empty">{failure} <button className="link" type="button" onClick={reload}>Intentar otra vez</button></p>}
      {detail !== null && (debt.type === 'credit_card' ? <CardStatement debt={debt} detail={detail} /> : <LoanTerms debt={debt} detail={detail} />)}
      <NextPayments debt={debt} />
    </>
  )
  const side = (
    <>

      {detail !== null && detail.installment_plans.length > 0 && (
        <Section title="Meses sin intereses">
          <ul className="rows">
            {detail.installment_plans.map((plan) => (
              <Row key={plan.id}>
                <RowText title={plan.description ?? 'Compra a meses'} sub={`${plan.billed_count} de ${plan.months} · terminas en ${monthAndYear(plan.ends_on)}`} />
                <span className="row-amount"><Money cents={plan.monthly_cents} currency={debt.currency} /> al mes</span>
              </Row>
            ))}
          </ul>
        </Section>
      )}

      {detail !== null && detail.movements.length > 0 && (
        <Section title="Últimos movimientos">
          <ul className="rows">{detail.movements.map((movement) => <MovementRow key={movement.id} movement={movement} onClick={() => open({ kind: 'movement', movement })} />)}</ul>
        </Section>
      )}

      <div className="section choice-list">
        {debt.type === 'credit_card' && <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'statement', debt })}>Capturar estado de cuenta</button>}
        <button className="btn btn-secondary btn-block" type="button" onClick={() => open({ kind: 'reconcile', account, owed: true })}>Ajustar al saldo del banco</button>
        <button className="btn btn-plain btn-block" type="button" onClick={() => open({ kind: 'debt', debt })}>Editar datos</button>
      </div>
    </>
  )

  return <Columns main={main} side={side} />
}

/** COM-02: the statement as the bank prints it, with the plan of the person next to it. */
function CardStatement({ debt, detail }: { debt: Debt; detail: DebtDetail }) {
  const { open } = useUi()
  const last = detail.statements[0]
  if (last === undefined) return <p className="empty">Captura tu último estado de cuenta para saber cuándo y cuánto pagar.</p>

  const money = (cents: number) => <Money cents={cents} currency={debt.currency} />
  const plan = last.planned_payment_cents
  const interest = detail.interest === null ? 0 : detail.interest.interest_cents + detail.interest.vat_cents
  return (
    <Section title="Último estado" aside={<button className="link" type="button" onClick={() => open({ kind: 'statement', debt, statement: last })}>Corregir</button>}>
      <ul className="statement">
        <StatementLine label="Corte" value={dayAndMonth(last.cut_on)} />
        <StatementLine label="Fecha límite" value={<span className="is-comprometido">{longDate(last.due_on)}</span>} />
        <StatementLine label="Saldo al corte" value={money(last.statement_balance_cents)} />
        <StatementLine label="Pago para no generar intereses" value={money(last.no_interest_payment_cents)} />
        {last.minimum_payment_cents !== null && <StatementLine label="Pago mínimo" value={money(last.minimum_payment_cents)} />}
        {plan !== null && <StatementLine label="Tu plan para esta fecha" value={<Money cents={plan} currency={debt.currency} tone="comprometido" />} />}
        {detail.available_cents !== null && <StatementLine label="Crédito disponible" value={money(detail.available_cents)} />}
      </ul>
      {plan !== null && plan < last.no_interest_payment_cents && interest > 0 && (
        <p className="note note-due">Si pagas {formatMoney(plan, debt.currency)}, pagarás cerca de <strong className="num">{formatMoney(interest, debt.currency)}</strong> de intereses con IVA este mes. Pagar {formatMoney(last.no_interest_payment_cents, debt.currency)} te ahorra ese costo.</p>
      )}
    </Section>
  )
}

/** COM-07: the cost is an estimate until the receipt arrives. */
function LoanTerms({ debt, detail }: { debt: Debt; detail: DebtDetail }) {
  const { overview } = useOverview()
  const next = overview.agenda.find((commitment) => commitment.debt_id === debt.id)
  const interest = detail.interest
  if (next === undefined && interest === null && debt.ordinary_rate === null) return null

  return (
    <Section title="Condiciones">
      <ul className="statement">
        {next !== undefined && <StatementLine label="Pago" detail={next.recurrence === null ? undefined : RECURRENCES[next.recurrence]} value={<Money cents={next.amount_cents} currency={next.currency} />} />}
        {debt.ordinary_rate !== null && <StatementLine label="Tasa anual" value={`${debt.ordinary_rate} %`} />}
        {interest !== null && <StatementLine label={`Interés de ${interest.days} días`} detail="Estimado, con IVA" value={<Money cents={interest.interest_cents + interest.vat_cents} currency={debt.currency} />} />}
      </ul>
    </Section>
  )
}

function NextPayments({ debt }: { debt: Debt }) {
  const { overview } = useOverview()
  const { open } = useUi()
  const next = overview.agenda.filter((commitment) => commitment.debt_id === debt.id && !commitment.is_statement).slice(0, 4)
  if (next.length === 0) return null

  return (
    <Section title="Siguientes pagos">
      <ul className="rows">{next.map((commitment) => <CommitmentRow key={commitment.id} commitment={{ ...commitment, name: capitalize(longDate(commitment.due_on, overview.today)) }} today={overview.today} onClick={() => open({ kind: 'commitment', commitment })} />)}</ul>
    </Section>
  )
}
