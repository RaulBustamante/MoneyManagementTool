import { useState } from 'react'
import { Columns } from '../components/Columns'
import { StatementLine } from '../components/Figures'
import { MoneyRow, NumberRow } from '../components/form'
import { Failure, Loading } from '../components/Loading'
import { Meter } from '../components/Meter'
import { Money } from '../components/Money'
import { Row, RowText } from '../components/rows'
import { ScreenHead, Section } from '../components/ScreenHead'
import { dayAndMonth } from '../lib/dates'
import { formatMoney, parseMoney } from '../lib/money'
import type { Investment, Wealth as WealthBoard } from '../lib/types'
import { LONG_TERM_NAMES, returnText, simulate } from '../lib/wealth'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useRemote } from '../state/useRemote'

/** Fase 3 · Patrimonio: what grows, what it is for, and when the money works for you (INV-01 to INV-07). */
export function Wealth() {
  const { overview, url } = useOverview()
  const { data, failure, reload } = useRemote<{ data: WealthBoard }>(`${url}/wealth`)
  const back = { path: '/plan', label: 'Plan' }
  if (overview.ledger.type !== 'personal') {
    return <><ScreenHead title="Patrimonio" back={back} /><p className="empty">Tu patrimonio vive en tu libro personal. Cámbiate a él desde el menú.</p></>
  }
  if (data === null) return failure === null ? <Loading /> : <Failure message={failure} onRetry={reload} />

  const board = data.data
  const total = board.investments.reduce((sum, item) => sum + item.value_cents, 0)
  const lead = board.investments.length === 0
    ? 'Agrega tu Afore, tu PPR, tu subcuenta del INFONAVIT y tus inversiones para ver cuánto crecen después de la inflación.'
    : <>Tienes <strong><Money cents={total} tone="libre" /></strong> en inversiones, retiro y vivienda.</>

  return (
    <>
      <ScreenHead title="Patrimonio" back={back} guide="patrimonio">{lead}</ScreenHead>
      <Columns
        main={(
          <>
            <Investments items={board.investments} udi={board.udi} />
            <Goals board={board} />
            <Simulator />
          </>
        )}
        side={(
          <>
            <Retirement board={board} />
            <Passive board={board} />
            <Debts board={board} />
          </>
        )}
      />
    </>
  )
}

/** INV-01, INV-02: each long-term account with what it earned before and after inflation. */
function Investments({ items, udi }: { items: Investment[]; udi: WealthBoard['udi'] }) {
  const { open } = useUi()
  const add = <button className="link" type="button" onClick={() => open({ kind: 'account', longTerm: true })}>Agregar</button>
  return (
    <Section title="Inversiones, retiro y vivienda" aside={add}>
      {items.length === 0 && <p className="empty">Todavía no hay cuentas de largo plazo.</p>}
      <ul className="rows">
        {items.map((item) => (
          <Row key={item.id} onClick={() => open({ kind: 'valuation', investment: item })}>
            <RowText
              title={item.name}
              tag={item.deductible ? 'Deducible' : LONG_TERM_NAMES[item.type]}
              sub={item.gain_cents === 0 && item.valued_on === null
                ? 'Toca para poner su valor de hoy'
                : `Rinde ${returnText(item.nominal_percent)}; después de inflación ${returnText(item.real_percent)}`}
            />
            <span className="row-amount"><Money cents={item.value_cents} /></span>
          </Row>
        ))}
      </ul>
      {items.length > 0 && (
        <p className="fine-print">
          Ganancia: lo que vale contra lo que pusiste. Después de inflación: cada peso cuenta con el valor de la UDI del día en que lo pusiste{udi === null ? '' : `; UDI del ${dayAndMonth(udi.on)}: ${udi.value}`}.
        </p>
      )}
    </Section>
  )
}

/** INV-03: what to put in each week to reach each goal on time. */
function Goals({ board }: { board: WealthBoard }) {
  const { open } = useUi()
  const add = <button className="link" type="button" onClick={() => open({ kind: 'wealthGoal' })}>Nueva meta</button>
  return (
    <Section title="Metas de patrimonio" aside={add}>
      {board.goals.length === 0 && <p className="empty">El enganche de tu terreno o tu casa va aquí, con cuánto poner cada semana.</p>}
      <ul className="rows">
        {board.goals.map((goal) => (
          <Row key={goal.id} onClick={() => open({ kind: 'wealthGoal', goal })}>
            <div className="goal">
              <RowText
                title={goal.name}
                sub={goal.reached ? `Lista, en ${goal.account}` : goal.weekly_cents === null ? `En ${goal.account}` : `Pon ${formatMoney(goal.weekly_cents)} a la semana para el ${dayAndMonth(goal.target_on ?? '')}`}
              />
              <Meter value={goal.saved_cents} total={goal.target_cents} label={`Avance de ${goal.name}`} />
            </div>
            <span className="row-amount"><Money cents={goal.saved_cents} /><span className="is-muted"> de {formatMoney(goal.target_cents)}</span></span>
          </Row>
        ))}
      </ul>
    </Section>
  )
}

/** INV-07: deductible contributions of the year against their cap; level 5 asks for three months in a row. */
function Retirement({ board }: { board: WealthBoard }) {
  const { retirement } = board
  return (
    <Section title={`Retiro deducible ${retirement.year}`}>
      <ul className="statement">
        <StatementLine label="Aportaste con deducción" value={formatMoney(retirement.deductible_cents)} />
        <StatementLine label="Tope del año" value={formatMoney(retirement.cap_cents)} detail={`El menor entre el 10 % de tus ingresos (${formatMoney(retirement.income_cents)} en el año) y 5 UMA (${formatMoney(retirement.uma_cap_cents)})`} />
        <StatementLine label="Te queda por deducir" value={formatMoney(retirement.left_cents)} total />
        <StatementLine label="Meses seguidos aportando" value={`${retirement.months} de 3`} />
      </ul>
      <p className="fine-print">Cuenta solo lo que entra a una cuenta de retiro marcada como deducible: un PPR o aportaciones a tu Afore que se quedan hasta los 65. Pide tu constancia y confírmalo con tu contador.</p>
    </Section>
  )
}

/** INV-06: passive income by source against the essential cost; at 100 % is the crossing point. */
function Passive({ board }: { board: WealthBoard }) {
  const { passive } = board
  return (
    <Section title="Ingreso pasivo">
      {passive.crossing_percent !== null && <Meter value={Math.min(passive.crossing_percent, 100)} total={100} label="Punto de cruce" />}
      <ul className="statement">
        {passive.sources.map((source) => <StatementLine key={source.id} label={source.name} value={formatMoney(source.monthly_cents)} />)}
        <StatementLine label="Al mes" value={formatMoney(passive.monthly_cents)} total detail={passive.months === 0 ? 'Aún no hay meses completos' : `Promedio de ${passive.months === 1 ? 'el último mes' : `los últimos ${passive.months} meses`}`} />
        <StatementLine label="Tu gasto esencial al mes" value={formatMoney(passive.essential_monthly_cents)} />
        <StatementLine label="Punto de cruce" value={passive.crossing_percent === null ? 'Sin dato' : `${passive.crossing_percent} %`} />
      </ul>
      {passive.sources.length === 0 && <p className="fine-print">Marca como pasivos tus ingresos que llegan sin trabajarlos, como una renta: en Ajustes, toca la categoría.</p>}
    </Section>
  )
}

/** INV-04: each debt with its review of the four conditions. */
function Debts({ board }: { board: WealthBoard }) {
  const { open } = useUi()
  return (
    <Section title="Deuda positiva">
      {board.debts.length === 0 && <p className="empty">No debes nada. Si algún día pides prestado para comprar un activo, revísalo aquí antes.</p>}
      <ul className="rows">
        {board.debts.map((debt) => (
          <Row key={debt.id} onClick={() => open({ kind: 'debtReview', debt })}>
            <RowText title={debt.name} sub={debt.checked_on === null ? 'Sin revisar: toca para revisarla' : `Revisada el ${dayAndMonth(debt.checked_on)}`} tag={debt.productive ? 'Productiva' : undefined} />
            <span className="row-amount"><Money cents={debt.owed_cents} tone={debt.productive ? undefined : 'faltante'} /></span>
          </Row>
        ))}
      </ul>
      <p className="fine-print">Una deuda es positiva solo si cumple las cuatro condiciones: produce ingreso, rinde más de lo que cuesta, cubre 1.25 veces el pago y aguantas {board.worst_case_months} meses sin ese ingreso.</p>
    </Section>
  )
}

/** INV-05: compound interest, apart from the records and marked as hypothetical. */
function Simulator() {
  const [initial, setInitial] = useState('')
  const [monthly, setMonthly] = useState('')
  const [rate, setRate] = useState('10')
  const [years, setYears] = useState('10')
  const yearsCount = Math.min(Math.max(Math.round(Number(years) || 0), 0), 50)
  const result = simulate(parseMoney(initial) ?? 0, parseMoney(monthly) ?? 0, Number(rate.replace(',', '.')) || 0, yearsCount)

  return (
    <Section title="Simulador de interés compuesto">
      <p className="fine-print">Hipotético: no se guarda ni cuenta en tus números. Ningún rendimiento está garantizado.</p>
      <div>
        <MoneyRow label="Empiezas con" value={initial} onChange={setInitial} />
        <MoneyRow label="Pones cada mes" value={monthly} onChange={setMonthly} />
        <NumberRow label="Rendimiento al año" hint="En %" value={rate} onChange={setRate} decimal />
        <NumberRow label="Años" value={years} onChange={setYears} />
      </div>
      <ul className="statement">
        <StatementLine label="Pusiste" value={formatMoney(result.contributedCents)} />
        <StatementLine label="Ganó por interés" value={formatMoney(result.interestCents)} />
        <StatementLine label={`En ${yearsCount} ${yearsCount === 1 ? 'año' : 'años'} tendrías`} value={formatMoney(result.finalCents)} total />
      </ul>
    </Section>
  )
}
