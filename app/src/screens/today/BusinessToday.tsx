import { Columns } from '../../components/Columns'
import { Figures } from '../../components/Figures'
import { Money } from '../../components/Money'
import { Section } from '../../components/ScreenHead'
import { CommitmentRow } from '../../components/rows'
import { capitalize, longDate, monthAndYear } from '../../lib/dates'
import { formatMoney } from '../../lib/money'
import { dueTotal } from '../../lib/rules'
import type { Business, BusinessSplit } from '../../lib/types'
import { useOverview } from '../../state/ledger'
import { useUi } from '../../state/ui'
import { useOpenCommitment } from '../../state/useOpenCommitment'

/** NEG-03: how the owner goes against the share that was decided beforehand. */
function drawText(split: BusinessSplit): string {
  const left = split.draw_cents - split.drawn_cents
  if (split.drawn_cents === 0) return 'Es lo cobrado este mes sin IVA, ya apartado el ISR. Todavía no te retiras nada.'
  return left >= 0
    ? `Este mes ya te retiraste ${formatMoney(split.drawn_cents)}. De tu parte te quedan ${formatMoney(left)}.`
    : `Este mes te retiraste ${formatMoney(split.drawn_cents)}: ${formatMoney(-left)} más de tu parte.`
}

/** LIB-04: what the business has, what is of the tax office and what its owner can take. */
export function BusinessToday({ business }: { business: Business }) {
  const { overview } = useOverview()
  const { open } = useUi()
  const openCommitment = useOpenCommitment()
  const month = overview.today.slice(0, 7)
  const due = overview.agenda.filter((commitment) => commitment.due_on.slice(0, 7) <= month)
  const eyebrow = <><h1 className="visually-hidden">Mi negocio hoy</h1><p className="eyebrow-line">{capitalize(longDate(overview.today))} · libro del negocio</p></>

  if (overview.accounts.length === 0) {
    return (
      <>
        {eyebrow}
        <section className="hero">
          <h2 className="screen-title">Separa el dinero de tu negocio</h2>
          <p className="screen-lead">Agrega la cuenta donde cobras. Aquí verás cuánto tiene el negocio, qué parte es de impuestos y cuánto te puedes retirar sin tocar la operación.</p>
          <div className="actions" style={{ marginTop: 20 }}><button className="btn btn-primary" type="button" onClick={() => open({ kind: 'account' })}>Agregar la cuenta del negocio</button></div>
        </section>
      </>
    )
  }

  const { split } = business
  const vatInFavor = business.vat_due_cents < 0
  const main = (
    <>
      {eyebrow}
      <section className="hero hero-card is-business">
        <p className="hero-line">Mi negocio tiene</p>
        <p className="hero-amount is-neutral num">{formatMoney(business.cash_cents)}</p>
        <p className="hero-line">en caja. <strong className="num is-comprometido">{formatMoney(business.tax_reserve_cents)}</strong> son impuestos apartados.</p>
        <p className="screen-lead">
          {business.available_cents > 0
            ? <>Te puedes retirar <strong className="num is-libre">{formatMoney(business.available_cents)}</strong> sin tocar impuestos ni los pagos del mes.</>
            : 'Hoy no hay retiro: lo que tiene ya está comprometido.'}
        </p>
      </section>
      <div className="actions">
        <button className="btn btn-primary" type="button" onClick={() => open({ kind: 'businessRecord', mode: 'sale' })}>Registrar cobro</button>
        <button className="btn btn-secondary" type="button" disabled={business.available_cents === 0} onClick={() => open({ kind: 'ownerTransfer', mode: 'draw' })}>Retirarme</button>
      </div>

      <Section title={capitalize(monthAndYear(overview.today))}>
        <Figures items={[
          { label: 'Cobrado sin IVA', value: <Money cents={business.month_collected_cents} /> },
          { label: 'Gastos sin IVA', value: <Money cents={business.month_expenses_cents} sign={business.month_expenses_cents > 0 ? '−' : undefined} /> },
          { label: 'Utilidad', value: <Money cents={business.month_profit_cents} tone={business.month_profit_cents < 0 ? 'faltante' : undefined} /> },
        ]} />
      </Section>

      {split.base_cents > 0 && (
        <Section title="Lo cobrado se reparte" aside={<button className="link" type="button" onClick={() => open({ kind: 'businessSplit' })}>Cambiar</button>}>
          <Figures items={[
            { label: `Tu retiro (${split.owner_draw_bp / 100} %)`, value: <Money cents={split.draw_cents} /> },
            { label: `Utilidad del negocio (${split.profit_bp / 100} %)`, value: <Money cents={split.profit_cents} /> },
            { label: 'Operación', value: <Money cents={split.operation_cents} /> },
          ]} />
          <p className="fine-print">{drawText(split)}</p>
        </Section>
      )}
    </>
  )
  const side = (
    <>
      <Section title="Impuestos apartados" aside={business.tax_reserve_cents > 0 && <button className="link" type="button" onClick={() => open({ kind: 'taxes' })}>Registrar pago</button>}>
        <Figures items={[
          { label: vatInFavor ? 'IVA a tu favor' : 'IVA por pagar', value: <Money cents={Math.abs(business.vat_due_cents)} tone={vatInFavor ? undefined : 'comprometido'} /> },
          { label: `ISR estimado (${business.income_tax_bp / 100} %)`, value: <Money cents={business.income_tax_cents} tone="comprometido" /> },
        ]} />
        <p className="fine-print">El IVA que cobras no es ingreso: es del SAT. Esto es una estimación para apartar a tiempo, no tu declaración.</p>
      </Section>

      <Section title="Pagos del mes" aside={due.length > 0 && <Money cents={dueTotal(overview, due)} tone="comprometido" />}>
        {due.length === 0
          ? <p className="empty">Nada por pagar este mes.</p>
          : <ul className="rows">{due.map((commitment) => <CommitmentRow key={commitment.id} commitment={commitment} today={overview.today} onClick={() => openCommitment(commitment)} />)}</ul>}
      </Section>

      <div className="section"><button className="btn btn-plain btn-block" type="button" onClick={() => open({ kind: 'ownerTransfer', mode: 'contribute' })}>Aportar dinero al negocio</button></div>
    </>
  )

  return <Columns main={main} side={side} />
}
