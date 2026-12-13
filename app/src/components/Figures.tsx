import type { ReactNode } from 'react'

export function Figures({ items }: { items: { label: string; value: ReactNode }[] }) {
  return (
    <dl className="figures">
      {items.map((item) => <div className="figure" key={item.label}><dt>{item.label}</dt><dd>{item.value}</dd></div>)}
    </dl>
  )
}

/** Concept on the left, amount on the right, as in a bank statement. */
export function StatementLine({ label, detail, value, total = false, onClick }: { label: ReactNode; detail?: ReactNode; value: ReactNode; total?: boolean; onClick?: () => void }) {
  const content = (
    <>
      <span>{label}{detail !== undefined && <span className="detail">{detail}</span>}</span>
      <span className="statement-value">{value}</span>
    </>
  )
  return (
    <li className={total ? 'total' : undefined}>
      {onClick === undefined ? content : <button type="button" onClick={onClick}>{content}</button>}
    </li>
  )
}
