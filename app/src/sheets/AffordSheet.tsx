import { useState } from 'react'
import { AmountField, Chips, Form, SelectRow, TextRow } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { dayName } from '../lib/dates'
import { formatMoney, parseMoney } from '../lib/money'
import { knownFree } from '../lib/pending'
import { canAfford, expenseCategories, plannedByDefault, spendingAccounts } from '../lib/rules'
import type { Category, Free } from '../lib/types'
import { THINK_IT_OVER } from '../lib/wishes'
import { useOverview } from '../state/ledger'
import { useAction, whatIsLeft } from '../state/useAction'

/** ALC-01, ALC-02: the answer before buying, with data already on the phone. */
export function AffordSheet() {
  const { overview } = useOverview()
  const free = knownFree(overview)
  return <Sheet title="¿Me alcanza?">{free === null ? <p className="empty">Tu libre está por actualizar. En cuanto haya conexión te digo si te alcanza.</p> : <Afford free={free} />}</Sheet>
}

function Afford({ free }: { free: Free }) {
  const { overview, url, recordExpense } = useOverview()
  const { run, busy, error } = useAction()
  const categories = expenseCategories(overview).filter((category) => !category.essential)
  const accounts = spendingAccounts(overview).filter((account) => account.currency === 'MXN' && (account.for_living || account.type === 'credit_card'))
  const envelopes = overview.envelopes.filter((envelope) => envelope.currency === 'MXN')
  const [amount, setAmount] = useState('')
  const [categoryId, setCategoryId] = useState<number | null>(categories[0]?.id ?? null)
  const [chosenAccount, setChosenAccount] = useState<number | null>(null)
  const [envelopeId, setEnvelopeId] = useState<number | null>((envelopes.find((envelope) => envelope.type === 'debt_extra') ?? envelopes[0])?.id ?? null)

  const [isThinking, setThinking] = useState(false)
  const [name, setName] = useState('')

  const category = categories.find((candidate) => candidate.id === categoryId) ?? null
  const account = accounts.find((candidate) => candidate.id === (chosenAccount ?? category?.last_account_id)) ?? accounts[0] ?? null
  const envelope = envelopes.find((candidate) => candidate.id === envelopeId) ?? null
  const cents = Math.max(parseMoney(amount) ?? 0, 0)
  const { freeAfter, capAfter } = canAfford(free, category, account, cents)

  const buy = async () => {
    if (account === null || category === null) return
    await run((uuid) => recordExpense({
      account_id: account.id, category_id: category.id, amount_cents: cents, occurred_on: overview.today, planned: plannedByDefault(category, cents), note: null, client_uuid: uuid,
    }), (next) => whatIsLeft(next).replace('Listo.', 'Registrado.'))
  }

  // ALC-02: only money that is really free can be set aside.
  const aside = Math.min(cents, Math.max(free.free_cents, 0))
  const setAside = () => run((key) => api('POST', `${url}/envelopes/${envelopeId}/reserve`, { amount_cents: aside }, key), (next) => (
    aside < cents
      ? `Solo tenías ${formatMoney(aside)} libres: eso apartaste. Lo demás no era dinero ahorrado.`
      : `Apartaste ${formatMoney(aside)} en "${envelope?.name}". ${whatIsLeft(next).replace('Listo. ', '')}`
  ))

  // ALC-02: the pause needs to know what it is about, so the list makes sense tomorrow.
  const think = () => run((key) => api('POST', `${url}/wish-items`, { description: name.trim(), amount_cents: cents, category_id: categoryId }, key), () => THINK_IT_OVER)
  if (isThinking) {
    return (
      <Form onSubmit={() => void (name.trim() !== '' && think())}>
        <p className="screen-lead" style={{ marginTop: 0 }}>Mañana a esta hora decides si todavía quieres gastar <strong className="num">{formatMoney(cents)}</strong>. Mientras, no cambia nada.</p>
        <div><TextRow label="Qué es" value={name} onChange={setName} placeholder="Tenis, audífonos, un curso" maxLength={80} /></div>
        <div className="submit choice-list">
          {error !== null && <p className="form-error" role="alert">{error}</p>}
          <button className="btn btn-primary btn-block" type="submit" disabled={busy || name.trim() === ''}>Pensarlo 24 horas</button>
          <button className="btn btn-plain btn-block" type="button" disabled={busy} onClick={() => setThinking(false)}>Atrás</button>
        </div>
      </Form>
    )
  }

  return (
    <Form onSubmit={() => void (cents > 0 && freeAfter >= 0 && buy())}>
      <AmountField value={amount} onChange={setAmount} label="Cuánto cuesta, en pesos" />
      <Chips label="Para qué es" value={categoryId} options={categories.map((item) => ({ value: item.id, label: item.name }))} onChange={setCategoryId} />
      <Verdict cents={cents} free={free.free_cents} freeAfter={freeAfter} capAfter={capAfter} category={category} until={overview.cycle.next_payday === null ? '' : dayName(overview.cycle.next_payday)} />
      <div>
        {accounts.length > 1 && <SelectRow label="Pagaría con" value={account?.id ?? null} options={accounts.map((item) => ({ value: item.id, label: item.type === 'credit_card' ? `${item.name} (crédito)` : item.name }))} onChange={setChosenAccount} />}
        {envelopes.length > 1 && <SelectRow label="Si no, apartarlo en" value={envelopeId} options={envelopes.map((item) => ({ value: item.id, label: item.name }))} onChange={setEnvelopeId} />}
      </div>
      <div className="submit choice-list">
        {error !== null && <p className="form-error" role="alert">{error}</p>}
        <button className="btn btn-primary btn-block" type="submit" disabled={busy || cents === 0 || freeAfter < 0 || account === null || category === null}>Lo compro</button>
        <button className="btn btn-secondary btn-block" type="button" disabled={busy || cents === 0} onClick={() => setThinking(true)}>Lo pienso 24 horas</button>
        <button className="btn btn-secondary btn-block" type="button" disabled={busy || aside === 0 || envelope === null} onClick={() => void setAside()}>
          {envelope === null || envelope.type === 'debt_extra' ? 'Mejor lo aparto para mi deuda' : `Mejor lo aparto en "${envelope.name}"`}
        </button>
      </div>
    </Form>
  )
}

function Verdict({ cents, free, freeAfter, capAfter, category, until }: { cents: number; free: number; freeAfter: number; capAfter: number | null; category: Category | null; until: string }) {
  if (cents === 0) {
    return (
      <div className={free < 0 ? 'verdict is-short' : 'verdict'}>
        <p>Escribe cuánto cuesta y te digo cómo quedas.</p>
        <span className="verdict-amount num">{formatMoney(Math.abs(free))}</span>
        <p>{free < 0 ? `te faltan hoy para llegar al ${until}` : `libres hoy hasta el ${until}`}</p>
      </div>
    )
  }
  if (freeAfter < 0) {
    return (
      <div className="verdict is-short" aria-live="polite">
        <p>Te faltarían</p><span className="verdict-amount num">{formatMoney(-freeAfter)}</span>
        <p>para llegar al {until}. Hoy no te alcanza sin tocar un pago o un apartado.</p>
      </div>
    )
  }
  return (
    <div className="verdict" aria-live="polite">
      <p>Te quedarían</p><span className="verdict-amount num">{formatMoney(freeAfter)}</span><p>libres hasta el {until}</p>
      {capAfter !== null && category !== null && (
        <p className="verdict-sub">
          {capAfter >= 0
            ? <>y <strong className="num">{formatMoney(capAfter)}</strong> para {category.name.toLowerCase()} esta semana</>
            : <>pero tu tope de {category.name.toLowerCase()} se pasaría <strong className="num is-faltante">{formatMoney(-capAfter)}</strong></>}
        </p>
      )}
    </div>
  )
}
