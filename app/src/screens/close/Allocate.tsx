import { AllocateForm } from '../../components/AllocateForm'
import { AllocationView } from '../../components/AllocationView'
import { isWaiting } from '../../lib/allocation'
import { useOverview } from '../../state/ledger'
import { useUi } from '../../state/ui'

/** CIE-01, step 2: the pay that just arrived gets its destination before looking back at the week. */
export function Allocate({ onDone }: { onDone: () => void }) {
  const { overview } = useOverview()
  const { open } = useUi()
  const { allocation } = overview

  if (allocation !== null && allocation.rest_cents === null) {
    return (
      <>
        <p className="screen-lead" style={{ margin: '0 0 16px' }}>Tienes dinero o pagos en otra moneda y falta su tipo de cambio. Sin él, la cuenta no saldría bien.</p>
        <div className="submit choice-list">
          <button className="btn btn-primary btn-block" type="button" onClick={() => open({ kind: 'rate' })}>Poner el tipo de cambio</button>
          <button className="btn btn-plain btn-block" type="button" onClick={onDone}>Seguir sin repartir</button>
        </div>
      </>
    )
  }
  if (isWaiting(allocation)) {
    return (
      <>
        <AllocateForm allocation={allocation} onDone={onDone} />
        <button className="btn btn-plain btn-block" type="button" onClick={onDone}>Ahora no, seguir con mi semana</button>
      </>
    )
  }

  const reserve = overview.accounts.find((account) => account.id === overview.allocation_rules?.reserve_account_id)
  return (
    <>
      {allocation !== null && (
        <>
          <p className="screen-lead" style={{ margin: '0 0 16px' }}>
            {allocation.allocated ? 'Ya le diste destino a todo este cobro.' : 'Todo este cobro ya tiene destino: es lo que vence y lo esencial hasta tu siguiente cobro.'}
          </p>
          <AllocationView allocation={allocation} until={overview.cycle.next_payday ?? overview.today} reserve={reserve} />
        </>
      )}
      <div className="submit"><button className="btn btn-primary btn-block" type="button" onClick={onDone}>Seguir</button></div>
    </>
  )
}
