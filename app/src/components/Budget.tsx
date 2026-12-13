import type { ReactNode } from 'react'
import { formatMoney } from '../lib/money'
import { capLeft } from '../lib/rules'
import type { Category, Envelope } from '../lib/types'
import { Meter } from './Meter'
import { Money } from './Money'

export function BudgetLine({ label, value, meter, onClick }: { label: string; value: ReactNode; meter?: ReactNode; onClick: () => void }) {
  return (
    <button className="budget" type="button" onClick={onClick}>
      <span className="budget-line"><span className="label">{label}</span><span className="value">{value}</span></span>
      {meter}
    </button>
  )
}

/** APA-02: what is left of the weekly cap, or by how much it was passed. */
export function CapLine({ category, onClick }: { category: Category; onClick: () => void }) {
  const cap = category.weekly_cap_cents ?? 0
  const left = capLeft(category) ?? 0
  return (
    <BudgetLine
      label={category.name} onClick={onClick}
      value={left < 0 ? <strong className="is-faltante num">Te pasaste {formatMoney(-left)}</strong> : <>Te quedan <strong className="num">{formatMoney(left)}</strong> de {formatMoney(cap)}</>}
      meter={<Meter value={category.spent_cents} total={cap} over={left < 0} label={`Gastado de ${category.name}`} />}
    />
  )
}

export function EnvelopeLine({ envelope, onClick }: { envelope: Envelope; onClick: () => void }) {
  return (
    <BudgetLine
      label={envelope.name} onClick={onClick}
      value={<><strong><Money cents={envelope.balance_cents} currency={envelope.currency} tone="comprometido" /></strong>{envelope.target_cents === null ? ' apartados' : ` de ${formatMoney(envelope.target_cents, envelope.currency)}`}</>}
      meter={envelope.target_cents === null ? undefined : <Meter value={envelope.balance_cents} total={envelope.target_cents} label={`Avance de ${envelope.name}`} />}
    />
  )
}
