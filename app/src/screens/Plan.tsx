import { BudgetLine, CapLine, EnvelopeLine } from '../components/Budget'
import { Columns } from '../components/Columns'
import { Icon } from '../components/Icon'
import { Meter } from '../components/Meter'
import { Money } from '../components/Money'
import { ScreenHead, Section } from '../components/ScreenHead'
import { Row, RowText } from '../components/rows'
import { DESTINATIONS } from '../lib/allocation'
import { dayAndMonth, dayRange } from '../lib/dates'
import { BENEFIT_TYPES } from '../lib/labels'
import { formatMoney, sum } from '../lib/money'
import { navigate } from '../lib/router'
import type { BusinessSplit, Category, ClosedWeek } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useRemote } from '../state/useRemote'
import { Baseline } from './Baseline'
import { Indicators } from './Indicators'
import { Levels } from './Levels'

export function Plan() {
  const { overview } = useOverview()
  return overview.business === null ? <PersonalPlan /> : <BusinessPlan />
}

/** APA-01 to APA-03: what every week has assigned before it starts. */
function PersonalPlan() {
  const { overview } = useOverview()
  const { open } = useUi()
  const expenses = overview.categories.filter((category) => category.kind === 'expense' && category.system_key === null)
  const essential = expenses.filter((category) => category.essential)
  const rest = expenses.filter((category) => !category.essential)
  const weekly = sum(essential, (category) => category.weekly_budget_cents ?? 0)
  const add = (label: string, onClick: () => void) => <button className="link" type="button" onClick={onClick}>{label}</button>

  const main = (
    <>
      <Section title="Esencial de la semana" aside={add('Agregar', () => open({ kind: 'category' }))}>
        {essential.map((category) => <EssentialLine key={category.id} category={category} onClick={() => open({ kind: 'category', category })} />)}
      </Section>
      <Section title="Topes de la semana">
        {rest.map((category) => category.weekly_cap_cents === null
          ? <BudgetLine key={category.id} label={category.name} value={category.spent_cents > 0 ? `Llevas ${formatMoney(category.spent_cents)}, sin tope` : 'Sin tope'} onClick={() => open({ kind: 'category', category })} />
          : <CapLine key={category.id} category={category} onClick={() => open({ kind: 'category', category })} />)}
      </Section>
      {overview.allocation_rules !== null && (
        <Section title="Cada cobro se reparte" aside={add('Cambiar', () => open({ kind: 'allocationRules' }))}>
          <p className="fine-print" style={{ marginTop: 0 }}>Primero lo que vence y lo esencial. Lo que queda, así{overview.allocation_rules.is_suggested && ', sugerido para tu nivel'}:</p>
          {overview.allocation_rules.shares.filter((share) => share.bp > 0).map((share) => (
            <BudgetLine key={share.to} label={DESTINATIONS[share.to].name} value={<><strong className="num">{share.bp / 100} %</strong> {DESTINATIONS[share.to].detail}</>} onClick={() => open({ kind: 'allocationRules' })} />
          ))}
        </Section>
      )}
    </>
  )
  const side = (
    <>
      {overview.indicators !== null && <Indicators data={overview.indicators} />}
      {overview.baseline !== null && <Baseline data={overview.baseline} />}
      <Section title="Apartados" aside={add('Agregar', () => open({ kind: 'envelope' }))}>
        {overview.envelopes.map((envelope) => <EnvelopeLine key={envelope.id} envelope={envelope} onClick={() => open({ kind: 'envelope', envelope })} />)}
      </Section>
      <Section title="Prestaciones por recibir" aside={add('Agregar', () => open({ kind: 'benefit' }))}>
        {overview.benefits.length === 0
          ? <p className="empty">Aguinaldo, utilidades, prima vacacional o fondo de ahorro. Se ven venir, pero no cuentan hasta que llegan.</p>
          : (
            <ul className="rows">
              {overview.benefits.map((benefit) => (
                <Row key={benefit.id} onClick={() => open({ kind: 'benefit', benefit })}>
                  <RowText title={BENEFIT_TYPES[benefit.type]} sub={`Esperado el ${dayAndMonth(benefit.expected_on)}`} />
                  <span className="row-amount"><Money cents={benefit.expected_cents} tone="muted" /></span>
                </Row>
              ))}
            </ul>
          )}
      </Section>
      <Section title="Lo quiero comprar" aside={<button className="link" type="button" onClick={() => navigate('/quiero')}>Ver lista</button>}>
        <p className="empty">
          {overview.wishes.length === 0
            ? 'Lo que no tenías planeado espera 24 horas antes de comprarse.'
            : `Tienes ${overview.wishes.length === 1 ? 'una compra' : `${overview.wishes.length} compras`} por decidir.`}
        </p>
      </Section>
      <ClosedWeeks />
    </>
  )

  return (
    <>
      <ScreenHead title="Tu plan" guide="reparto">
        {weekly > 0 ? <>Tu semana esencial cuesta <strong><Money cents={weekly} /></strong>. Eso se aparta antes de decirte cuánto tienes libre.</> : 'Dile a la app cuánto cuesta tu semana esencial y lo aparta antes de decirte cuánto tienes libre.'}
      </ScreenHead>
      <NumbersLink wealth />
      <Columns main={main} side={side} />
      <Levels />
    </>
  )
}

/** EST-01 to EST-03 live on their own screen, one tap from the plan. */
function NumbersLink({ clients = false, wealth = false }: { clients?: boolean; wealth?: boolean }) {
  return (
    <div className="head-actions">
      <button className="btn btn-secondary" type="button" onClick={() => navigate('/numeros')}><Icon name="chart" small />Ver tus números</button>
      {wealth && <button className="btn btn-secondary" type="button" onClick={() => navigate('/patrimonio')}><Icon name="growth" small />Ver tu patrimonio</button>}
      {clients && <button className="btn btn-secondary" type="button" onClick={() => navigate('/clientes')}><Icon name="people" small />Ver clientes</button>}
    </div>
  )
}

/** CIE-05: each closed week, as it was on the day of its close. */
function ClosedWeeks() {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { data } = useRemote<{ data: ClosedWeek[] }>(`${url}/cycle-closes`)
  const weeks = data?.data ?? []
  const { closing } = overview
  if (weeks.length === 0 && closing === null) return null

  return (
    <Section title="Semanas cerradas" aside={closing === null ? undefined : <button className="link" type="button" onClick={() => navigate('/cierre')}>Cerrar la {closing.iso_week}</button>}>
      {weeks.length === 0
        ? <p className="empty">Tu primera semana está lista para cerrarse.</p>
        : (
          <ul className="rows">
            {weeks.map((week) => (
              <Row key={week.id} onClick={() => open({ kind: 'week', week })}>
                <RowText title={`Semana ${week.iso_week}`} sub={`${dayRange(week.from, week.to)}. Sin planear: ${formatMoney(week.unplanned_cents)}`} />
                <span className="row-amount"><Money cents={week.spent_cents} /></span>
              </Row>
            ))}
          </ul>
        )}
    </Section>
  )
}

function EssentialLine({ category, onClick }: { category: Category; onClick: () => void }) {
  const budget = category.weekly_budget_cents
  return (
    <BudgetLine
      label={category.name} onClick={onClick}
      value={budget === null ? 'Sin monto' : <>Llevas <strong className="num">{formatMoney(category.spent_cents)}</strong> de {formatMoney(budget)}</>}
      meter={budget === null ? undefined : <Meter value={category.spent_cents} total={budget} over={category.spent_cents > budget} label={`Gastado de ${category.name}`} />}
    />
  )
}

function splitShares(split: BusinessSplit): [string, number][] {
  return [['Tu retiro', split.owner_draw_bp], ['Utilidad del negocio', split.profit_bp], ['Operación', 10000 - split.owner_draw_bp - split.profit_bp]]
}

function BusinessPlan() {
  const { overview } = useOverview()
  const { open } = useUi()
  const categories = overview.categories.filter((category) => category.kind === 'expense' && category.system_key === null)
  return (
    <>
      <ScreenHead title="Reglas del negocio" guide="negocio">Primero se apartan los impuestos, luego los pagos del mes; lo que queda es lo que te puedes retirar.</ScreenHead>
      <NumbersLink clients />
      <Columns
        main={(
          <>
            <Section title="Impuestos" aside={<button className="link" type="button" onClick={() => open({ kind: 'incomeTax' })}>Cambiar</button>}>
              <BudgetLine label="ISR que se aparta de cada cobro" value={<strong className="num">{(overview.business?.income_tax_bp ?? 0) / 100} %</strong>} onClick={() => open({ kind: 'incomeTax' })} />
            </Section>
            {overview.business !== null && (
              <Section title="Cada cobro se reparte" aside={<button className="link" type="button" onClick={() => open({ kind: 'businessSplit' })}>Cambiar</button>}>
                <p className="fine-print" style={{ marginTop: 0 }}>Lo cobrado sin IVA, ya apartado el ISR:</p>
                {splitShares(overview.business.split).map(([label, bp]) => <BudgetLine key={label} label={label} value={<strong className="num">{bp / 100} %</strong>} onClick={() => open({ kind: 'businessSplit' })} />)}
              </Section>
            )}
          </>
        )}
        side={(
          <Section title="Categorías de gasto" aside={<button className="link" type="button" onClick={() => open({ kind: 'category' })}>Agregar</button>}>
            {categories.map((category) => <BudgetLine key={category.id} label={category.name} value={category.spent_cents > 0 ? formatMoney(category.spent_cents) : ''} onClick={() => open({ kind: 'category', category })} />)}
          </Section>
        )}
      />
    </>
  )
}
