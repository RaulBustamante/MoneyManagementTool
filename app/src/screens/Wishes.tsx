import { Columns } from '../components/Columns'
import { RowsLoading } from '../components/Loading'
import { Money } from '../components/Money'
import { Row, RowText } from '../components/rows'
import { ScreenHead, Section } from '../components/ScreenHead'
import { WishRow } from '../components/WishRow'
import { dayAndMonth, dayOfMoment } from '../lib/dates'
import { formatMoney } from '../lib/money'
import type { WishItem } from '../lib/types'
import { DECISIONS, notSpent } from '../lib/wishes'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useRemote } from '../state/useRemote'

/** ALC-03: what is being thought about and what came out of thinking about it. */
export function Wishes() {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { data, failure, reload } = useRemote<{ data: WishItem[] }>(`${url}/wish-items`)
  const decided = data?.data ?? []
  const kept = notSpent(decided)

  return (
    <>
      <ScreenHead title="Lo quiero comprar" back={{ path: '/hoy', label: 'Hoy' }}>
        {kept > 0
          ? <>Pensarlo un día te dejó <strong><Money cents={kept} tone="libre" /></strong> que no gastaste.</>
          : 'Lo que no tenías planeado espera 24 horas. Después decides con la cabeza fría.'}
      </ScreenHead>
      <Columns
        main={(
          <Section title="Por decidir" aside={<button className="link" type="button" onClick={() => open({ kind: 'wish' })}>Agregar</button>}>
            {overview.wishes.length === 0
              ? <p className="empty">Nada por decidir. Cuando algo te tiente, pregúntalo en ¿Me alcanza? o agrégalo aquí.</p>
              : <ul className="rows">{overview.wishes.map((wish) => <WishRow key={wish.id} wish={wish} />)}</ul>}
          </Section>
        )}
        side={(
          <Section title="Ya decidiste">
            {data === null && failure === null && <RowsLoading rows={2} />}
            {failure !== null && <p className="empty">{failure} <button className="link" type="button" onClick={reload}>Intentar otra vez</button></p>}
            {data !== null && decided.length === 0 && <p className="empty">Aquí verás qué compraste, qué apartaste y qué dejaste ir.</p>}
            {decided.length > 0 && (
              <ul className="rows">
                {decided.map((wish) => (
                  <Row key={wish.id}>
                    <RowText title={wish.description} sub={`${wish.decision === null ? 'Decidido' : DECISIONS[wish.decision]} el ${dayAndMonth(wish.decided_at === null ? overview.today : dayOfMoment(wish.decided_at))}`} />
                    <span className="row-amount"><span className="num is-muted">{formatMoney(wish.amount_cents)}</span></span>
                  </Row>
                ))}
              </ul>
            )}
          </Section>
        )}
      />
    </>
  )
}
