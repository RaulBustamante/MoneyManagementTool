import { useState } from 'react'
import { Segmented } from '../components/form'
import { RowsLoading } from '../components/Loading'
import { Money } from '../components/Money'
import { PendingSection } from '../components/PendingSection'
import { ScreenHead } from '../components/ScreenHead'
import { MovementRow } from '../components/rows'
import { api } from '../lib/api'
import { capitalize, longDate } from '../lib/dates'
import { navigate } from '../lib/router'
import type { Movement } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useRemote } from '../state/useRemote'

type Filter = 'all' | 'unplanned' | 'voided'
interface Page {
  data: Movement[]
  next_cursor: string | null
}

const EMPTY: Record<Filter, string> = {
  all: 'Todavía no hay movimientos. Registra el primero con el botón Registrar.',
  unplanned: 'Nada sin planear. Así se ve una semana con plan.',
  voided: 'No has anulado ningún movimiento.',
}

/** MOV-03, MOV-06: everything that moved, by day. */
export function Movements() {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const [filter, setFilter] = useState<Filter>('all')
  const { data: first, failure, reload } = useRemote<Page>(`${url}/transactions?filter=${filter}`)
  const [loaded, setLoaded] = useState<{ after: Page | null; page: Page } | null>(null)
  const [isLoadingMore, setLoadingMore] = useState(false)
  const isPersonal = overview.ledger.type === 'personal'

  // Older pages only make sense after the first page they continue.
  const more = loaded?.after === first ? loaded.page : null
  const movements = [...(first?.data ?? []), ...(more?.data ?? [])]
  const cursor = more === null ? first?.next_cursor ?? null : more.next_cursor
  const loadMore = async () => {
    setLoadingMore(true)
    const page = await api<Page>('GET', `${url}/transactions?filter=${filter}&cursor=${encodeURIComponent(cursor ?? '')}`).catch(() => null)
    if (page !== null) setLoaded({ after: first, page: { data: [...(more?.data ?? []), ...page.data], next_cursor: page.next_cursor } })
    setLoadingMore(false)
  }

  return (
    <>
      <ScreenHead title="Movimientos" guide="registrar">
        {isPersonal && overview.spending.total_cents > 0
          ? <>Esta semana gastaste <strong><Money cents={overview.spending.total_cents} /></strong>; <strong><Money cents={overview.spending.unplanned_cents} /></strong> sin planear.</>
          : 'Todo lo que entró, salió o cambió de cuenta.'}
      </ScreenHead>
      {isPersonal && <div className="head-actions"><button className="btn btn-secondary" type="button" onClick={() => navigate('/importar')}>Importar estado de cuenta</button></div>}
      <Segmented<Filter>
        label="Filtro" value={filter} onChange={setFilter}
        options={[{ value: 'all', label: 'Todo' }, ...(isPersonal ? [{ value: 'unplanned' as const, label: 'Sin planear' }] : []), { value: 'voided', label: 'Anulados' }]}
      />
      {filter === 'all' && <PendingSection />}
      {first === null && failure === null && <RowsLoading rows={5} />}
      {first === null && failure !== null && <p className="empty">{failure} <button className="link" type="button" onClick={reload}>Intentar otra vez</button></p>}
      {first !== null && movements.length === 0 && <p className="empty">{EMPTY[filter]}</p>}
      {byDay(movements).map(([day, items]) => (
        <section className="section section-small movement-day" key={day}>
          <h2 className="eyebrow-line">{capitalize(longDate(day, overview.today))}</h2>
          <ul className="rows">{items.map((movement) => <MovementRow key={movement.id} movement={movement} onClick={() => open({ kind: 'movement', movement })} />)}</ul>
        </section>
      ))}
      {cursor !== null && <div className="section"><button className="btn btn-secondary btn-block" type="button" disabled={isLoadingMore} onClick={() => void loadMore()}>{isLoadingMore ? 'Cargando…' : 'Ver más'}</button></div>}
    </>
  )
}

function byDay(movements: Movement[]): [string, Movement[]][] {
  const days = new Map<string, Movement[]>()
  for (const movement of movements) days.set(movement.occurred_on, [...(days.get(movement.occurred_on) ?? []), movement])
  return [...days]
}
