import { useState } from 'react'
import { Icon } from '../components/Icon'
import { StepsRail } from '../components/StepsRail'
import { dayName, dayRange } from '../lib/dates'
import { navigate } from '../lib/router'
import type { WeekReview } from '../lib/types'
import { useOverview } from '../state/ledger'
import { Adjust } from './close/Adjust'
import { Reconcile } from './close/Reconcile'
import { YourWeek } from './close/YourWeek'

const STEPS = ['Concilia tus saldos', 'Tu semana', 'Ajusta una cosa'] as const

const leave = () => navigate('/hoy', { replace: true })

/** CIE-01: first the app and the banks agree, then the week is seen, and one thing changes. */
export function WeekClose() {
  const { overview } = useOverview()
  // The week on screen stays while the figures refresh right after closing it.
  const [week] = useState(overview.closing)
  const [step, setStep] = useState(1)
  const [reached, setReached] = useState(1)
  const [review, setReview] = useState<WeekReview | null>(null)
  const go = (next: number) => {
    setStep(next)
    setReached((furthest) => Math.max(furthest, next))
    window.scrollTo(0, 0)
  }
  if (week === null) return <NothingToClose />

  const title = step === 2 ? `Tu semana ${dayRange(week.from, week.to).toLowerCase()}` : step === 3 ? '¿Qué ajustas esta semana?' : STEPS[0]
  return (
    <>
      <StepsRail label={`Pasos del cierre de la semana ${week.iso_week}`} steps={STEPS} current={step} reached={reached} onGo={go} />
      <div className="screen-head">
        <div className="focus-bar">
          {step > 1
            ? <button className="back" type="button" onClick={() => go(step - 1)}><Icon name="chevronLeft" small />Atrás</button>
            : <span />}
          <button className="back" type="button" onClick={leave}>Seguir después</button>
        </div>
        <p className="eyebrow-line">Cierre de la semana {week.iso_week} · paso {step} de {STEPS.length}</p>
        <h1 className="screen-title">{title}</h1>
      </div>
      <div className="stepper" aria-hidden="true">{STEPS.map((name, index) => <span key={name} className={index < step ? 'is-done' : undefined} />)}</div>
      {step === 1 && <Reconcile onDone={() => go(2)} />}
      {step === 2 && <YourWeek onDone={(seen) => { setReview(seen); go(3) }} />}
      {step === 3 && review !== null && <Adjust week={week} review={review} onDone={leave} />}
    </>
  )
}

function NothingToClose() {
  const { overview } = useOverview()
  const payday = overview.cycle.next_payday
  return (
    <section className="onboarding">
      <h1 className="screen-title">No hay semana por cerrar</h1>
      <p className="screen-lead">
        Cada semana se cierra cuando registras tu siguiente cobro{payday !== null && overview.business === null && `, el ${dayName(payday)}`}. Ahí confirmas tus saldos y ves cómo te fue.
      </p>
      <button className="btn btn-primary btn-block" type="button" style={{ marginTop: 20 }} onClick={leave}>Volver a Hoy</button>
    </section>
  )
}
