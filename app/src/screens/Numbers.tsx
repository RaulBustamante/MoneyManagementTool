import { useState } from 'react'
import { Columns } from '../components/Columns'
import { StatementLine } from '../components/Figures'
import { Icon } from '../components/Icon'
import { Failure, Loading } from '../components/Loading'
import { ScreenHead, Section } from '../components/ScreenHead'
import { dayAndMonth } from '../lib/dates'
import { formatMoney } from '../lib/money'
import { FLOW_NAMES, GROUP_NAMES, monthName, monthSentence, monthShort, monthTitle, percentText, shiftMonth, versus } from '../lib/statements'
import type { MonthSummary, Statements } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useRemote } from '../state/useRemote'

const signed = (cents: number) => (cents < 0 ? `−${formatMoney(-cents)}` : formatMoney(cents))

/** EST-01 to EST-03, NIV-04, LIB-05: a month as a finance director reads it. */
export function Numbers() {
  const { url } = useOverview()
  const [month, setMonth] = useState<string | null>(null)
  const { data, failure, reload } = useRemote<{ data: Statements }>(`${url}/statements${month === null ? '' : `?month=${month}`}`)
  if (data === null) return failure === null ? <Loading /> : <Failure message={failure} onRetry={reload} />

  const numbers = data.data
  const current = numbers.history.at(-1) ?? null
  const canGoBack = numbers.first_month !== null && numbers.month > numbers.first_month
  return (
    <>
      <ScreenHead title="Tus números" back={{ path: '/plan', label: 'Plan' }} guide="numeros">
        {current === null ? 'Todavía no hay movimientos para sacar tus números.' : monthSentence(current, numbers.previous, numbers.is_current)}
      </ScreenHead>
      <div className="month-nav">
        <button className="btn btn-secondary" type="button" disabled={!canGoBack} onClick={() => setMonth(shiftMonth(numbers.month, -1))}>
          <Icon name="chevronLeft" small />Mes anterior
        </button>
        <strong aria-live="polite">{monthTitle(numbers.month)}</strong>
        <button className="btn btn-secondary" type="button" disabled={numbers.is_current} onClick={() => setMonth(shiftMonth(numbers.month, 1))}>
          Mes siguiente<Icon name="chevronRight" small />
        </button>
      </div>
      <Columns
        main={<><IncomeStatement numbers={numbers} /><CashFlow numbers={numbers} /></>}
        side={<><BalanceSheet numbers={numbers} />{numbers.recovery !== null && <Recovery recovery={numbers.recovery} />}{current !== null && <AgainstBefore current={current} previous={numbers.previous} />}<History months={numbers.history} /></>}
      />
    </>
  )
}

function IncomeStatement({ numbers }: { numbers: Statements }) {
  const { income_statement: statement } = numbers
  return (
    <Section title="Estado de resultados">
      <ul className="statement">
        {statement.income.map((line) => <StatementLine key={line.id} label={line.name} value={formatMoney(line.cents)} />)}
        <StatementLine label="Te entró" value={formatMoney(statement.income_cents)} total />
      </ul>
      <ul className="statement">
        {statement.expenses.filter((line) => !line.one_off).map((line) => <StatementLine key={line.id} label={line.name} value={formatMoney(line.cents)} />)}
        <StatementLine
          label={statement.one_off_cents > 0 ? 'Gastos de operación' : 'Gastaste'} value={formatMoney(statement.expenses_cents - statement.one_off_cents)}
          detail={statement.unplanned_cents > 0 ? `${formatMoney(statement.unplanned_cents)} sin planear` : undefined} total
        />
      </ul>
      {statement.one_off_cents > 0 && (
        <>
          <ul className="statement">
            <StatementLine label={statement.operating_cents >= 0 ? 'Resultado de operación' : 'La operación perdió'} value={formatMoney(Math.abs(statement.operating_cents))} total />
          </ul>
          <ul className="statement">
            {statement.expenses.filter((line) => line.one_off).map((line) => <StatementLine key={line.id} label={line.name} value={formatMoney(line.cents)} />)}
            <StatementLine label="Inversiones únicas" value={formatMoney(statement.one_off_cents)} detail="Se recuperan con lo que deja la operación" total />
          </ul>
        </>
      )}
      <ul className="statement">
        <StatementLine label={statement.result_cents >= 0 ? 'Te quedó' : 'Te faltó'} value={formatMoney(Math.abs(statement.result_cents))} total />
      </ul>
      <p className="fine-print">Las compras a meses cuentan completas el mes en que las hiciste. Lo que pasas a tu ahorro no es gasto.</p>
    </Section>
  )
}

/** NEG-05: one-off investments, paid back by what running the business leaves. */
function Recovery({ recovery }: { recovery: NonNullable<Statements['recovery']> }) {
  const pace = recovery.months_left === 0
    ? 'Ya la recuperaste completa.'
    : recovery.months_left === null
      ? 'Cuando la operación deje ganancia un mes completo, te digo en cuánto tiempo la recuperas.'
      : `Al paso de los últimos meses, te faltan ${recovery.months_left === 1 ? '1 mes' : `${recovery.months_left} meses`}.`
  return (
    <Section title="Recuperación de tus inversiones">
      <ul className="statement">
        <StatementLine label="Invertiste" value={formatMoney(recovery.invested_cents)} detail={`Desde ${monthTitle(recovery.since).toLowerCase()}`} />
        <StatementLine label="Llevas recuperado" value={`${formatMoney(recovery.recovered_cents)} (${recovery.percent} %)`} total />
      </ul>
      <p className="fine-print">{pace}</p>
    </Section>
  )
}

function CashFlow({ numbers }: { numbers: Statements }) {
  const { cash_flow: flow } = numbers
  return (
    <Section title="Flujo de efectivo">
      <ul className="statement">
        <StatementLine label="Al empezar el mes" value={formatMoney(flow.opening_cents)} detail="En tus cuentas para vivir y de ahorro" />
        {flow.lines.map((line) => <StatementLine key={line.type} label={FLOW_NAMES[line.type] ?? line.type} value={signed(line.cents)} />)}
        <StatementLine label={numbers.is_current ? 'Hoy' : 'Al terminar el mes'} value={formatMoney(flow.closing_cents)} total />
      </ul>
    </Section>
  )
}

function BalanceSheet({ numbers }: { numbers: Statements }) {
  const { balance } = numbers
  return (
    <Section title={`Patrimonio al ${dayAndMonth(balance.on)}`}>
      <ul className="statement">
        {balance.assets.map((line) => <StatementLine key={line.group} label={GROUP_NAMES[line.group] ?? line.group} value={formatMoney(line.cents)} />)}
        <StatementLine label="Lo que tienes" value={formatMoney(balance.assets_cents)} total />
      </ul>
      {balance.liabilities.length > 0 && (
        <ul className="statement">
          {balance.liabilities.map((line) => <StatementLine key={line.group} label={GROUP_NAMES[line.group] ?? line.group} value={formatMoney(line.cents)} />)}
          <StatementLine label="Lo que debes" value={formatMoney(balance.liabilities_cents)} total />
        </ul>
      )}
      <ul className="statement">
        <StatementLine label="Patrimonio neto" value={signed(balance.net_worth_cents)} total />
        {balance.business_cents !== null && (
          <>
            <StatementLine label="Tu negocio vale" value={signed(balance.business_cents)} detail="Lo que tiene menos lo que debe, en lugar de lo que le pusiste" />
            <StatementLine label="Patrimonio total" value={signed(balance.total_cents)} total />
          </>
        )}
      </ul>
    </Section>
  )
}

function AgainstBefore({ current, previous }: { current: MonthSummary; previous: MonthSummary | null }) {
  if (previous === null) return null
  const before = (cents: number) => `En ${monthName(previous.month)}: ${formatMoney(cents)}`
  return (
    <Section title="Contra el mes anterior">
      <ul className="statement">
        <StatementLine label="Te entró" value={versus(current.income_cents, previous.income_cents)} detail={before(previous.income_cents)} />
        <StatementLine label="Gastaste" value={versus(current.expenses_cents, previous.expenses_cents)} detail={before(previous.expenses_cents)} />
        <StatementLine label="Sin planear" value={versus(current.unplanned_cents, previous.unplanned_cents)} detail={before(previous.unplanned_cents)} />
        <StatementLine label="Deuda" value={versus(current.debt_cents, previous.debt_cents)} detail={before(previous.debt_cents)} />
        <StatementLine label="Patrimonio neto" value={versus(current.net_worth_cents, previous.net_worth_cents)} detail={before(previous.net_worth_cents)} />
      </ul>
    </Section>
  )
}

/** NIV-04: the indicators of each month, the newest first. */
function History({ months }: { months: MonthSummary[] }) {
  if (months.length === 0) return null
  return (
    <Section title="Tu historia">
      <div className="history-scroll" tabIndex={0} role="region" aria-label="Tu historia por mes">
        <table className="history">
          <thead>
            <tr><th scope="col">Mes</th><th scope="col">Te quedó</th><th scope="col">Sin planear</th><th scope="col">Ahorro</th><th scope="col">Patrimonio</th></tr>
          </thead>
          <tbody>
            {[...months].reverse().map((month) => (
              <tr key={month.month}>
                <th scope="row">{monthShort(month.month)}</th>
                <td>{signed(month.result_cents)}</td>
                <td>{percentText(month.unplanned_percent)}</td>
                <td>{percentText(month.savings_percent)}</td>
                <td>{signed(month.net_worth_cents)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p className="fine-print">Ahorro: lo que guardaste y abonaste de más a tus deudas, entre lo que te entró. Sin planear: de lo que gastaste.</p>
    </Section>
  )
}
