import { StatementLine } from '../components/Figures'
import { Section } from '../components/ScreenHead'
import { formatMoney } from '../lib/money'
import type { Indicators as Data } from '../lib/types'

/** NIV-03: four numbers that say whether things are getting better, each one with where it comes from. */
export function Indicators({ data }: { data: Data }) {
  const percent = (value: number | null) => (value === null ? 'Todavía no' : `${value} %`.replace('-', '−'))
  return (
    <Section title="Tus indicadores">
      <ul className="statement">
        <StatementLine
          label="Días de respaldo" value={data.backup_days === null ? 'Todavía no' : data.backup_days === 1 ? '1 día' : `${data.backup_days} días`}
          detail={data.backup_days === null
            ? 'Falta saber cuánto cuesta tu semana esencial'
            : `Tienes ${formatMoney(data.reserve_cents)} aparte y tu día esencial cuesta ${formatMoney(data.essential_daily_cents)}${data.essential_is_estimate ? ', según tu Foto de hoy' : ''}`}
        />
        <StatementLine label="Intereses" value={formatMoney(data.interest_cents)} detail="Lo que te cobraron en los últimos 30 días" />
        <StatementLine label="Gasto sin planear" value={percent(data.unplanned_percent)} detail="De lo que gastaste en tu última semana cerrada" />
        <StatementLine label="Tasa de ahorro" value={percent(data.savings_percent)} detail="Lo que guardaste y abonaste de más a tus deudas, entre lo que te llegó en 4 semanas" />
      </ul>
    </Section>
  )
}
