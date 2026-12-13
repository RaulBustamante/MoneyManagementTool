import { useState, type ReactNode } from 'react'
import { Figures } from '../components/Figures'
import { Form, MoneyRow, Submit, TextRow } from '../components/form'
import { Icon } from '../components/Icon'
import { RowsLoading } from '../components/Loading'
import { Money } from '../components/Money'
import { StepsRail } from '../components/StepsRail'
import { api } from '../lib/api'
import { bankRows, lateChanges } from '../lib/close'
import { dayName, dayRange } from '../lib/dates'
import { formatMoney, moneyInput } from '../lib/money'
import { navigate } from '../lib/router'
import type { EndedWeek, WeekReview } from '../lib/types'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'
import { useRemote } from '../state/useRemote'

const STEPS = ['Concilia tus saldos', 'Tu semana'] as const

const leave = () => navigate('/hoy', { replace: true })

/** CIE-01: first the app and the banks agree, then the week is seen and keeps its figures. */
export function WeekClose() {
  const { overview } = useOverview()
  // The week on screen stays while the figures refresh right after closing it.
  const [week] = useState(overview.closing)
  const [step, setStep] = useState(1)
  const go = (next: number) => {
    setStep(next)
    window.scrollTo(0, 0)
  }
  if (week === null) return <NothingToClose />

  return (
    <>
      <StepsRail label={`Pasos del cierre de la semana ${week.iso_week}`} steps={STEPS} current={step} reached={step} onGo={go} />
      <div className="screen-head">
        <div className="focus-bar">
          {step > 1
            ? <button className="back" type="button" onClick={() => go(step - 1)}><Icon name="chevronLeft" small />Atrás</button>
            : <span />}
          <button className="back" type="button" onClick={leave}>Seguir después</button>
        </div>
        <p className="eyebrow-line">Cierre de la semana {week.iso_week} · paso {step} de {STEPS.length}</p>
        <h1 className="screen-title">{step === 1 ? STEPS[0] : `Tu semana ${dayRange(week.from, week.to).toLowerCase()}`}</h1>
      </div>
      <div className="stepper" aria-hidden="true">{STEPS.map((title, index) => <span key={title} className={index < step ? 'is-done' : undefined} />)}</div>
      {step === 1 ? <Reconcile onDone={() => go(2)} /> : <Review week={week} />}
    </>
  )
}

/** CIE-04: nothing is closed over balances that the banks do not confirm. */
function Reconcile({ onDone }: { onDone: () => void }) {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const [typed, setTyped] = useState<Record<number, string>>({})
  const [reasons, setReasons] = useState<Record<number, string>>({})
  const rows = bankRows(overview.accounts, typed)
  const off = rows.filter((row) => row.difference !== 0).length

  const confirm = async () => {
    const ok = await run(async () => {
      // One by one, and safe to repeat: an account that was already adjusted has no difference left.
      for (const { account, cents } of rows) {
        await api('POST', `${url}/accounts/${account.id}/reconcile`, {
          balance_cents: cents, reason: (reasons[account.id] ?? '').trim() || null, client_uuid: crypto.randomUUID(),
        })
      }
    }, () => (off === 0 ? 'Tus saldos coinciden.' : off === 1 ? 'Ajuste registrado.' : 'Ajustes registrados.'))
    if (ok) onDone()
  }

  return (
    <>
      <p className="screen-lead" style={{ margin: '0 0 16px' }}>Abre la app de tu banco y escribe lo que dice hoy. Si es lo mismo, deja el saldo como está.</p>
      <Form onSubmit={() => void confirm()}>
        <ul className="bank-rows">
          {rows.map(({ account, difference }) => (
            <li key={account.id}>
              <MoneyRow
                label={account.name} hint={`La app dice ${formatMoney(account.balance_cents, account.currency)}`}
                value={typed[account.id] ?? moneyInput(account.balance_cents)}
                onChange={(text) => setTyped({ ...typed, [account.id]: text })}
              />
              {difference !== 0 && (
                <div className="bank-difference">
                  <p><Money cents={Math.abs(difference)} currency={account.currency} sign={difference < 0 ? '−' : '+'} tone={difference < 0 ? 'faltante' : 'libre'} /> contra lo que dice la app</p>
                  <TextRow label="Motivo" value={reasons[account.id] ?? ''} onChange={(text) => setReasons({ ...reasons, [account.id]: text })} placeholder="Comisión, propina, no sé" maxLength={140} />
                </div>
              )}
            </li>
          ))}
        </ul>
        {off > 0 && (
          <div className="note note-due">
            <p>¿Se te pasó registrar algo? Anótalo y la diferencia se acomoda sola. Si no sabes qué fue, se guarda como ajuste con su motivo.</p>
            <button className="btn btn-secondary" type="button" onClick={() => open({ kind: 'record' })}>Registrar lo que faltó</button>
          </div>
        )}
        <Submit busy={busy} error={error} disabled={rows.some((row) => row.cents === null)}>
          {off === 0 ? 'Todo coincide, seguir' : off === 1 ? 'Registrar el ajuste y seguir' : 'Registrar los ajustes y seguir'}
        </Submit>
      </Form>
    </>
  )
}

/** CIE-02, CIE-05: the figures of the week, seen once more before they are kept as they are. */
function Review({ week }: { week: EndedWeek }) {
  const { url } = useOverview()
  const { run, busy, error } = useAction()
  const { data, failure, reload } = useRemote<{ data: WeekReview | null }>(`${url}/cycle-closes/pending`)
  const review = data?.data ?? null
  const close = async () => {
    if (await run((key) => api('POST', `${url}/cycle-closes`, { from: week.from }, key), () => `Semana ${week.iso_week} cerrada.`)) leave()
  }

  if (review === null) {
    return failure === null
      ? <RowsLoading rows={4} />
      : <p className="empty">{failure} <button className="link" type="button" onClick={reload}>Intentar otra vez</button></p>
  }

  return (
    <>
      <Figures items={figuresOf(review)} />
      <Notes review={review} />
      <Form onSubmit={() => void close()}>
        <p className="fine-print">Al cerrar, estas cifras ya no cambian. Si después corriges algo de esta semana, el cambio aparece en el siguiente cierre.</p>
        <Submit busy={busy} error={error}>Cerrar la semana {week.iso_week}</Submit>
      </Form>
    </>
  )
}

function figuresOf(review: WeekReview): { label: string; value: ReactNode }[] {
  const left = review.leftover_cents
  return [
    { label: 'Gastaste', value: <Money cents={review.spent_cents} /> },
    { label: 'Sin planear', value: <Money cents={review.unplanned_cents} /> },
    { label: 'Abonaste a deuda', value: <Money cents={review.debt_paid_cents} /> },
    ...(left === null ? [] : [{ label: left < 0 ? 'Te faltó' : 'Te sobró', value: <Money cents={Math.abs(left)} tone={left < 0 ? 'faltante' : 'libre'} /> }]),
  ]
}

/** Only what helps to read the figures of this week. */
function Notes({ review }: { review: WeekReview }) {
  const late = lateChanges(review.late)
  return (
    <>
      {review.leftover_cents !== null && <p className="fine-print">{review.leftover_cents < 0 ? 'Lo que te faltó' : 'Lo que te sobró'} es tu libre justo antes de registrar tu cobro.</p>}
      {review.is_first && <p className="fine-print">Es tu primera semana: cuenta desde el día en que empezaste a registrar.</p>}
      {review.bank_difference_cents > 0 && <p className="fine-print">La app y tus bancos no coincidían por <strong className="num">{formatMoney(review.bank_difference_cents)}</strong>. Ya quedó como ajuste.</p>}
      {late !== null && <p className="fine-print">Corregiste semanas ya cerradas: {late}. Sus cifras se quedan como estaban.</p>}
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
