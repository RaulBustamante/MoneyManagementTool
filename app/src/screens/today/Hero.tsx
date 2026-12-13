import type { ReactNode } from 'react'
import { Icon } from '../../components/Icon'
import { dayName } from '../../lib/dates'
import { formatMoney } from '../../lib/money'
import { useOverview } from '../../state/ledger'
import { useUi } from '../../state/ui'
import { SuggestedMove } from './SuggestedMove'

/** MOT-01: one sentence with the figure inside, in every state the day can have. */
export function Hero() {
  const { overview } = useOverview()
  const { open } = useUi()
  const { free, cycle, pay } = overview

  if (free === null || cycle.next_payday === null) {
    return (
      <Missing title="Todavía no sé cuánto tienes libre" action="Decir cuándo cobro" onAction={() => open({ kind: overview.accounts.length === 0 ? 'account' : 'paySchedule' })}>
        {overview.accounts.length === 0 ? 'Empieza por la cuenta donde te pagan.' : 'Me falta tu día de cobro para calcularlo.'}
      </Missing>
    )
  }
  if (free.missing_rates.length > 0) {
    return (
      <Missing title="Tu libre está por actualizar" action="Poner el tipo de cambio" onAction={() => open({ kind: 'rate' })}>
        Tienes dinero o pagos en {free.missing_rates.join(', ')} y falta el tipo de cambio.
      </Missing>
    )
  }

  const payday = dayName(cycle.next_payday)
  const left = free.free_cents
  if ((cycle.is_payday_today || cycle.is_pay_overdue) && pay !== null) {
    return (
      <section className="hero">
        <p className="hero-line">{cycle.is_payday_today ? 'Hoy cobras' : <>Tu cobro del <strong>{payday}</strong> está sin registrar</>}</p>
        <p className="hero-amount is-neutral num">{formatMoney(pay.expected_net_cents)}</p>
        <p className="hero-line">
          {left >= 0
            ? <>Te quedan <button className="inline-amount is-libre num" type="button" onClick={() => open({ kind: 'breakdown' })}>{formatMoney(left)}</button> del ciclo que termina.</>
            : <>Te faltan <button className="inline-amount is-faltante num" type="button" onClick={() => open({ kind: 'breakdown' })}>{formatMoney(-left)}</button> para cerrar este ciclo.</>}
        </p>
        <div className="actions" style={{ marginTop: 20 }}>
          <button className="btn btn-primary" type="button" onClick={() => open({ kind: 'payday' })}>Registrar mi cobro</button>
        </div>
      </section>
    )
  }

  const isShort = left < 0
  return (
    <section className="hero">
      <p className="hero-line">{isShort ? 'Te faltan' : 'Te quedan'}</p>
      <button
        className={isShort ? 'hero-amount is-short num' : 'hero-amount num'} type="button" onClick={() => open({ kind: 'breakdown' })}
        aria-label={isShort ? `Te faltan ${formatMoney(-left)} para llegar al ${payday}. Ver cómo salió` : `${formatMoney(left)} libres hasta el ${payday}. Ver cómo salió`}
      >
        {formatMoney(Math.abs(left))}
      </button>
      <p className="hero-line">{isShort ? 'para llegar al' : 'libres hasta el'} <strong>{payday}</strong></p>
      <button className="hero-link" type="button" onClick={() => open({ kind: 'breakdown' })}>Cómo salió<Icon name="chevronRight" small /></button>
      {isShort && <SuggestedMove />}
    </section>
  )
}

function Missing({ title, action, onAction, children }: { title: string; action: string; onAction: () => void; children: ReactNode }) {
  return (
    <section className="hero">
      <h2 className="screen-title">{title}</h2>
      <p className="screen-lead">{children}</p>
      <div className="actions" style={{ marginTop: 20 }}>
        <button className="btn btn-primary" type="button" onClick={onAction}>{action}</button>
      </div>
    </section>
  )
}
