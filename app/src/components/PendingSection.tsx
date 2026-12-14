import type { PendingExpense } from '../lib/pending'
import type { Overview } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { Money } from './Money'
import { Row, RowText } from './rows'
import { Section } from './ScreenHead'

/** What was recorded without a network and is not in the list of the server yet. */
export function PendingSection() {
  const { overview, connection } = useOverview()
  const { open } = useUi()
  const items = connection.pending.filter((item) => item.ledger_id === overview.ledger.id)
  if (items.length === 0) return null

  return (
    <Section title="Por enviar">
      <ul className="rows">
        {items.map((item) => (
          <Row key={item.uuid} onClick={() => open({ kind: 'pending', item })}>
            <RowText title={nameOf(overview, item)} sub={item.failure === null ? 'Se envía solo al volver la red' : <span className="is-faltante">No se guardó: {item.failure}</span>} />
            <span className="row-amount"><Money cents={item.body.amount_cents} currency={currencyOf(overview, item)} sign="−" tone={item.failure === null ? undefined : 'muted'} /></span>
          </Row>
        ))}
      </ul>
    </Section>
  )
}

const nameOf = (overview: Overview, { body }: PendingExpense) => overview.categories.find((category) => category.id === body.category_id)?.name ?? 'Gasto'
const currencyOf = (overview: Overview, { body }: PendingExpense) => overview.accounts.find((account) => account.id === body.account_id)?.currency
