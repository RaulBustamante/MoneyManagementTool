import { useState, type ReactNode } from 'react'
import { MoneyRow } from '../components/form'
import { Icon } from '../components/Icon'
import { Money } from '../components/Money'
import { Row, RowText } from '../components/rows'
import { StepsRail } from '../components/StepsRail'
import { api, ApiError } from '../lib/api'
import { dayAndMonth, weekdayName } from '../lib/dates'
import { forgetKept } from '../lib/device'
import { BENEFIT_TYPES, DEBT_TYPES } from '../lib/labels'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import { navigate } from '../lib/router'
import { moneyAccounts } from '../lib/rules'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { whatIsLeft } from '../state/useAction'
import { postponeSnapshot } from './snapshotLater'

const STEPS = [
  { title: 'Tu cobro', lead: 'Cuándo te pagan, cuánto te llega ya con descuentos y a qué cuenta.' },
  { title: 'Tus cuentas', lead: 'Todo donde tienes dinero hoy: bancos, efectivo, vales y ahorro.' },
  { title: 'Lo que debes', lead: 'Cada deuda con su saldo de hoy. De tus tarjetas, también el último estado de cuenta.' },
  { title: 'Lo que vence', lead: 'Renta, servicios, suscripciones, seguros y lo que pagas una vez al año. Al final, lo que te van a pagar.' },
  { title: 'Tu semana esencial', lead: 'Cuánto te cuesta vivir una semana normal. Se aparta antes de decirte cuánto tienes libre.' },
]

/** ONB-01, ONB-02: five short steps over real records, so leaving halfway never loses anything. */
export function Snapshot() {
  const { overview, url, refresh } = useOverview()
  const { toast } = useUi()
  const [step, setStep] = useState(overview.ledger.setup_completed ? 1 : overview.ledger.setup_step)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [budgets, setBudgets] = useState<Record<number, string>>({})

  const saveBudgets = async () => {
    for (const [id, text] of Object.entries(budgets)) {
      await api('PATCH', `${url}/categories/${id}`, { weekly_budget_cents: parseMoney(text) || null })
    }
  }
  const later = () => {
    void saveBudgets().then(refresh).catch(() => null)
    postponeSnapshot()
    navigate('/hoy', { replace: true })
  }
  const go = (next: number) => {
    setStep(next)
    window.scrollTo(0, 0)
    if (next > overview.ledger.setup_step) void api('PATCH', url, { setup_step: next }).then(refresh).catch(() => null)
  }
  const finish = async () => {
    setBusy(true)
    setError(null)
    try {
      await saveBudgets()
      await api('PATCH', url, { setup_completed: true })
      const next = await refresh()
      navigate('/hoy', { replace: true })
      toast(`Tu Foto de hoy está lista. ${whatIsLeft(next).replace('Listo. ', '')}`)
    } catch (failure) {
      setError(failure instanceof ApiError ? failure.message : 'Algo falló. Inténtalo otra vez.')
    } finally {
      setBusy(false)
    }
  }

  if (step === 0) return <Intro onStart={() => go(1)} onLater={later} />

  const { title, lead } = STEPS[step - 1]
  const hasBadBudget = Object.values(budgets).some((text) => text.trim() !== '' && (parseMoney(text) ?? -1) < 0)
  const reached = Math.max(step, overview.ledger.setup_completed ? STEPS.length : overview.ledger.setup_step)
  return (
    <>
      <StepsRail label="Pasos de la Foto de hoy" steps={STEPS.map((item) => item.title)} current={step} reached={reached} onGo={setStep} />
      <div className="screen-head">
        <div className="focus-bar">
          {step > 1
            ? <button className="back" type="button" onClick={() => setStep(step - 1)}><Icon name="chevronLeft" small />Atrás</button>
            : <span />}
          <button className="back" type="button" onClick={later}>Seguir después</button>
        </div>
        <p className="eyebrow-line">Foto de hoy · paso {step} de {STEPS.length}</p>
        <h1 className="screen-title">{title}</h1>
      </div>
      <div className="stepper" aria-hidden="true">{STEPS.map((item, index) => <span key={item.title} className={index < step ? 'is-done' : undefined} />)}</div>
      <p className="screen-lead" style={{ margin: '0 0 16px' }}>{lead}</p>

      {step === 1 && <PayStep />}
      {step === 2 && <AccountsStep />}
      {step === 3 && <DebtsStep />}
      {step === 4 && <DueStep />}
      {step === 5 && <EssentialStep budgets={budgets} onChange={(id, text) => setBudgets({ ...budgets, [id]: text })} />}

      <div className="section">
        {error !== null && <p className="form-error" role="alert">{error}</p>}
        {step < STEPS.length
          ? <button className="btn btn-primary btn-block" type="button" disabled={step === 1 && overview.pay === null} onClick={() => go(step + 1)}>Seguir</button>
          : <button className="btn btn-primary btn-block" type="button" disabled={busy || hasBadBudget} onClick={() => void finish()}>{busy ? 'Guardando…' : 'Ver cuánto tengo libre'}</button>}
      </div>
    </>
  )
}

function Intro({ onStart, onLater }: { onStart: () => void; onLater: () => void }) {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)
  // Four made-up weeks, to see the app in use before writing anything real; they go with one tap.
  const tryExample = async () => {
    setBusy(true)
    setError(null)
    try {
      await api('POST', '/api/example-data')
      await forgetKept()
      window.location.assign('/hoy')
    } catch (failure) {
      setError(failure instanceof ApiError ? failure.message : 'No se pudo cargar el ejemplo. Inténtalo otra vez.')
      setBusy(false)
    }
  }

  return (
    <section className="onboarding">
      <h1 className="screen-title">Empecemos con tu Foto de hoy</h1>
      <p className="screen-lead">Cinco pasos, unos 15 minutos. Ten a la mano tu app del banco y tu último estado de tarjeta.</p>
      <ol className="onboarding-steps">
        {STEPS.map((item) => <li key={item.title}><div><strong>{item.title}</strong><span>{item.lead}</span></div></li>)}
      </ol>
      <button className="btn btn-primary btn-block" type="button" onClick={onStart}>Empezar</button>
      <button className="btn btn-secondary btn-block" type="button" style={{ marginTop: 12 }} disabled={busy} aria-busy={busy} onClick={() => void tryExample()}>{busy ? 'Preparando el ejemplo…' : 'Ver primero con datos de ejemplo'}</button>
      {error !== null && <p className="form-error" role="alert">{error}</p>}
      <p className="fine-print">El ejemplo son cuatro semanas inventadas, ya cerradas. Se borran con un toque cuando quieras empezar con lo tuyo.</p>
      <button className="btn btn-plain btn-block" type="button" onClick={onLater}>Más tarde</button>
    </section>
  )
}

function Add({ children, onClick }: { children: ReactNode; onClick: () => void }) {
  return <button className="btn btn-secondary btn-block" type="button" style={{ marginTop: 12 }} onClick={onClick}>{children}</button>
}

function PayStep() {
  const { overview } = useOverview()
  const { open } = useUi()
  const accounts = moneyAccounts(overview)
  const account = accounts.find((candidate) => candidate.id === overview.pay?.account_id) ?? accounts[0]
  return (
    <ul className="rows">
      <Row onClick={() => open(account === undefined ? { kind: 'account' } : { kind: 'account', account })}>
        <RowText title="La cuenta donde te pagan" sub={account === undefined ? 'Con su saldo de hoy' : account.name} />
        {account === undefined ? <span className="row-action">Agregar</span> : <span className="row-amount"><Money cents={account.balance_cents} currency={account.currency} /></span>}
      </Row>
      {account !== undefined && (
        <Row onClick={() => open({ kind: 'paySchedule' })}>
          <RowText title="Día y monto" sub={overview.pay === null ? 'Lo que te llega a la cuenta' : `Cada ${weekdayName(overview.pay.weekday)}`} />
          {overview.pay === null ? <span className="row-action">Agregar</span> : <span className="row-amount num">{formatMoney(overview.pay.expected_net_cents)}</span>}
        </Row>
      )}
    </ul>
  )
}

function AccountsStep() {
  const { overview } = useOverview()
  const { open } = useUi()
  return (
    <>
      <ul className="rows">
        {moneyAccounts(overview).map((account) => (
          <Row key={account.id} onClick={() => open({ kind: 'account', account })}>
            <RowText title={account.name} sub={account.for_living ? 'Para vivir: cuenta en tu libre' : 'Aparte: no cuenta en tu libre'} />
            <span className="row-amount"><Money cents={account.balance_cents} currency={account.currency} /></span>
          </Row>
        ))}
      </ul>
      <Add onClick={() => open({ kind: 'account' })}>Agregar otra cuenta</Add>
    </>
  )
}

function DebtsStep() {
  const { overview } = useOverview()
  const { open } = useUi()
  return (
    <>
      {overview.debts.length === 0 && <p className="empty">Si no debes nada, sigue adelante.</p>}
      <ul className="rows">
        {overview.debts.map((debt) => {
          const needsStatement = debt.type === 'credit_card' && debt.last_cut_on === null
          return (
            <Row key={debt.id} onClick={() => open(needsStatement ? { kind: 'statement', debt } : { kind: 'debt', debt })}>
              <RowText title={debt.name} sub={needsStatement ? <span className="is-comprometido">Falta su estado de cuenta: tócala para capturarlo</span> : DEBT_TYPES[debt.type]} />
              <span className="row-amount"><Money cents={debt.balance_cents} currency={debt.currency} /></span>
            </Row>
          )
        })}
      </ul>
      <Add onClick={() => open({ kind: 'debt' })}>{overview.debts.length === 0 ? 'Agregar una deuda' : 'Agregar otra deuda'}</Add>
    </>
  )
}

function DueStep() {
  const { overview } = useOverview()
  const { open } = useUi()
  // Of a series, only the next one: the rest follow by themselves.
  const own = overview.agenda.filter((commitment, index, all) => commitment.debt_id === null
    && (commitment.recurrence === null || all.findIndex((other) => other.debt_id === null && other.name === commitment.name) === index))
  return (
    <>
      <ul className="rows">
        {own.map((commitment) => (
          <Row key={commitment.id} onClick={() => open({ kind: 'commitment', commitment })}>
            <RowText title={commitment.name} sub={`Vence el ${dayAndMonth(commitment.due_on)}`} />
            <span className="row-amount"><Money cents={commitment.amount_cents} currency={commitment.currency} tone="comprometido" /></span>
          </Row>
        ))}
        {overview.benefits.map((benefit) => (
          <Row key={`b${benefit.id}`} onClick={() => open({ kind: 'benefit', benefit })}>
            <RowText title={BENEFIT_TYPES[benefit.type]} sub={`Por recibir el ${dayAndMonth(benefit.expected_on)}`} />
            <span className="row-amount"><Money cents={benefit.expected_cents} tone="muted" /></span>
          </Row>
        ))}
      </ul>
      <Add onClick={() => open({ kind: 'commitment' })}>Agregar un pago</Add>
      <Add onClick={() => open({ kind: 'benefit' })}>Agregar una prestación por recibir</Add>
    </>
  )
}

function EssentialStep({ budgets, onChange }: { budgets: Record<number, string>; onChange: (id: number, text: string) => void }) {
  const { overview } = useOverview()
  const { open } = useUi()
  return (
    <>
      <div>
        {overview.categories.filter((category) => category.essential && category.kind === 'expense' && category.system_key === null).map((category) => (
          <MoneyRow key={category.id} label={category.name} hint="a la semana" value={budgets[category.id] ?? moneyInput(category.weekly_budget_cents)} onChange={(text) => onChange(category.id, text)} />
        ))}
      </div>
      <p className="fine-print">No pongas aquí lo que ya agregaste en "Lo que vence" (como la luz): se contaría dos veces.</p>
      <Add onClick={() => open({ kind: 'category' })}>Agregar otra categoría</Add>
    </>
  )
}
