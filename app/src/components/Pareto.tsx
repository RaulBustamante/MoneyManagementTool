import { paretoHeadline } from '../lib/close'
import { formatMoney } from '../lib/money'
import type { ParetoItem } from '../lib/types'
import { Meter } from './Meter'

/** CIE-03: where the unplanned money went, largest first. One category usually explains most of it. */
export function Pareto({ items }: { items: ParetoItem[] }) {
  if (items.length === 0) return null
  return (
    <section className="section">
      <div className="section-head"><h2 className="section-title">Dónde se fue lo no planeado</h2></div>
      <p className="fine-print" style={{ margin: '0 0 4px' }}>{paretoHeadline(items)}</p>
      <ul className="pareto">
        {items.map((item) => (
          <li className="budget" key={item.id}>
            <span className="budget-line">
              <span className="label">{item.name ?? 'Sin categoría'}</span>
              <span className="value"><strong className="num">{formatMoney(item.cents)}</strong> · {item.percent} %</span>
            </span>
            <Meter value={item.percent} total={100} label={`Parte de ${item.name ?? 'esta categoría'} en lo no planeado`} />
            <span className="pareto-detail">{item.count === 1 ? '1 compra' : `${item.count} compras`}{(item.notes ?? []).map((note) => ` · «${note}»`).join('')}</span>
          </li>
        ))}
      </ul>
    </section>
  )
}
