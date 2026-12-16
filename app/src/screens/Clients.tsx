import { Columns } from '../components/Columns'
import { StatementLine } from '../components/Figures'
import { Failure, Loading } from '../components/Loading'
import { Money } from '../components/Money'
import { Row, RowText } from '../components/rows'
import { ScreenHead, Section } from '../components/ScreenHead'
import { dayAndMonth } from '../lib/dates'
import { formatMoney } from '../lib/money'
import { monthShort } from '../lib/statements'
import type { ClientBoard } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useRemote } from '../state/useRemote'

/** NEG-04: who pays the business every month and how that recurring revenue moves. */
export function Clients() {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { data, failure, reload } = useRemote<{ data: ClientBoard }>(`${url}/clients`)
  if (overview.ledger.type === 'personal') {
    return <><ScreenHead title="Clientes" back={{ path: '/plan', label: 'Plan' }} /><p className="empty">Los clientes viven en el libro de tu negocio. Cámbiate a él desde el menú.</p></>
  }
  if (data === null) return failure === null ? <Loading /> : <Failure message={failure} onRetry={reload} />

  const board = data.data
  const add = <button className="link" type="button" onClick={() => open({ kind: 'client' })}>Agregar</button>
  const lead = board.clients.length === 0
    ? 'Agrega a quien te paga cada mes y verás tu ingreso recurrente: lo que entra sin tener que vender otra vez.'
    : <>Tu ingreso recurrente es de <strong><Money cents={board.mrr_cents} tone="libre" /></strong> al mes, sin IVA, con {board.active === 1 ? '1 cliente' : `${board.active} clientes`}.</>

  return (
    <>
      <ScreenHead title="Clientes" back={{ path: '/plan', label: 'Plan' }} guide="negocio">{lead}</ScreenHead>
      <Columns
        main={(
          <Section title="Tus clientes" aside={add}>
            {board.clients.length === 0 && <p className="empty">Todavía no hay clientes.</p>}
            <ul className="rows">
              {board.clients.map((client) => (
                <Row key={client.id} onClick={() => open({ kind: 'client', client })}>
                  <RowText
                    title={client.name}
                    sub={client.active ? `Desde el ${dayAndMonth(client.started_on)}` : client.ended_on === null ? `Empieza el ${dayAndMonth(client.started_on)}` : `Se fue el ${dayAndMonth(client.ended_on)}`}
                  />
                  <span className="row-amount">{client.monthly_cents === null ? <span className="is-muted">Sin suscripción</span> : <Money cents={client.monthly_cents} tone={client.active ? undefined : 'muted'} />}</span>
                </Row>
              ))}
            </ul>
          </Section>
        )}
        side={(
          <>
            <Section title="Este mes">
              <ul className="statement">
                <StatementLine label="Ingreso recurrente" value={formatMoney(board.mrr_cents)} total />
                <StatementLine label="Nuevo" value={`+${formatMoney(board.new_cents)}`} />
                <StatementLine label="Se fue" value={board.lost_cents === 0 ? formatMoney(0) : `−${formatMoney(board.lost_cents)}`} />
                <StatementLine label="Cobrado en el mes" value={formatMoney(board.billed_cents)} detail="Todas tus ventas sin IVA, recurrentes o no" />
              </ul>
            </Section>
            <Section title="Cómo ha ido">
              <ul className="statement">
                {[...board.history].reverse().map((month) => <StatementLine key={month.month} label={monthShort(month.month)} value={formatMoney(month.mrr_cents)} />)}
              </ul>
            </Section>
          </>
        )}
      />
    </>
  )
}
