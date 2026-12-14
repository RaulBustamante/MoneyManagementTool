import { StatementLine } from '../components/Figures'
import { Remove } from '../components/Remove'
import { Sheet } from '../components/Sheet'
import { longDate } from '../lib/dates'
import { formatMoney } from '../lib/money'
import type { PendingExpense } from '../lib/pending'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'

/** An expense that is still only on this device. */
export function PendingSheet({ item }: { item: PendingExpense }) {
  const { overview, dropPending } = useOverview()
  const { close, toast } = useUi()
  const { body, failure } = item
  const account = overview.accounts.find((candidate) => candidate.id === body.account_id)

  const drop = async () => {
    await dropPending(item.uuid)
    close()
    toast('Listo. Ese gasto ya no se va a guardar.')
  }

  return (
    <Sheet title={overview.categories.find((category) => category.id === body.category_id)?.name ?? 'Gasto'}>
      <div className="stack">
        <p className="sheet-figure num">{formatMoney(body.amount_cents, account?.currency)}</p>
        <p className="note">{failure === null ? 'Está guardado en este equipo y se envía solo al volver la red.' : `No se guardó: ${failure} Quítalo y regístralo otra vez con los datos correctos.`}</p>
        <ul className="statement">
          <StatementLine label="Fecha" value={longDate(body.occurred_on, overview.today)} />
          {account !== undefined && <StatementLine label="Cuenta" value={account.name} />}
          <StatementLine label="Estaba planeado" value={body.planned ? 'Sí' : 'No'} />
          {body.note !== null && <StatementLine label="Nota" value={body.note} />}
        </ul>
        <Remove label="Quitar este gasto" confirm="Sí, quitarlo" busy={false} onConfirm={() => void drop()} />
      </div>
    </Sheet>
  )
}
