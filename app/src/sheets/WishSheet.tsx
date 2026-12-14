import { useState } from 'react'
import { AmountField, Chips, Form, SelectRow, Submit, TextRow } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { dayName } from '../lib/dates'
import { formatMoney, parseMoney } from '../lib/money'
import { knownFree } from '../lib/pending'
import { canAfford, expenseCategories } from '../lib/rules'
import type { WishItem } from '../lib/types'
import { isReady, pauseText, THINK_IT_OVER } from '../lib/wishes'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'

/** ALC-03: something to buy, from the moment it tempts until it is decided. */
export function WishSheet({ wish }: { wish?: WishItem }) {
  return <Sheet title={wish?.description ?? 'Lo quiero comprar'}>{wish === undefined ? <NewWish /> : <Decide wish={wish} />}</Sheet>
}

function NewWish() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const categories = expenseCategories(overview).filter((category) => !category.essential)
  const [amount, setAmount] = useState('')
  const [name, setName] = useState('')
  const [categoryId, setCategoryId] = useState<number | null>(categories[0]?.id ?? null)
  const cents = parseMoney(amount) ?? 0

  return (
    <Form onSubmit={() => void run((key) => api('POST', `${url}/wish-items`, { description: name.trim(), amount_cents: cents, category_id: categoryId }, key), () => THINK_IT_OVER)}>
      <AmountField value={amount} onChange={setAmount} label="Cuánto cuesta, en pesos" />
      <div><TextRow label="Qué es" value={name} onChange={setName} placeholder="Tenis, audífonos, un curso" maxLength={80} /></div>
      <Chips label="Para qué es" value={categoryId} options={categories.map((item) => ({ value: item.id, label: item.name }))} onChange={setCategoryId} />
      <Submit busy={busy} error={error} disabled={cents <= 0 || name.trim() === ''}>Pensarlo 24 horas</Submit>
    </Form>
  )
}

function Decide({ wish }: { wish: WishItem }) {
  const { overview, url } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const [now] = useState(() => Date.now())
  const envelopes = overview.envelopes.filter((envelope) => envelope.currency === 'MXN')
  const [envelopeId, setEnvelopeId] = useState<number | null>((envelopes.find((envelope) => envelope.type === 'goal') ?? envelopes[0])?.id ?? null)
  const category = overview.categories.find((candidate) => candidate.id === wish.category_id) ?? null
  const { cycle } = overview
  const free = knownFree(overview)
  const freeAfter = free === null ? null : canAfford(free, category, null, wish.amount_cents).freeAfter
  const envelope = envelopes.find((candidate) => candidate.id === envelopeId)

  const decide = (body: { decision: 'discarded' } | { decision: 'set_aside'; envelope_id: number | null }, done: (moved: number) => string) => {
    let moved = 0
    return run(async (key) => {
      const answer = await api<{ data: { moved_cents?: number } }>('POST', `${url}/wish-items/${wish.id}/decide`, body, key)
      moved = answer.data.moved_cents ?? 0
    }, () => done(moved))
  }

  return (
    <div className="stack">
      <p className="sheet-figure num">{formatMoney(wish.amount_cents)}</p>
      <p className="screen-lead" style={{ marginTop: 0 }}>{pauseText(wish, now)}{!isReady(wish, now) && '.'}</p>
      {freeAfter !== null && cycle.next_payday !== null && (
        <p className="effect">
          {freeAfter >= 0
            ? <>Si lo compras hoy, te quedarían <strong className="num is-libre">{formatMoney(freeAfter)}</strong> libres hasta el {dayName(cycle.next_payday)}.</>
            : <>Si lo compras hoy, te faltarían <strong className="num is-faltante">{formatMoney(-freeAfter)}</strong> para llegar al {dayName(cycle.next_payday)}.</>}
        </p>
      )}
      {envelopes.length > 1 && <div><SelectRow label="Si lo apartas, va en" value={envelopeId} options={envelopes.map((item) => ({ value: item.id, label: item.name }))} onChange={setEnvelopeId} /></div>}
      <div className="submit choice-list">
        {error !== null && <p className="form-error" role="alert">{error}</p>}
        <button className="btn btn-primary btn-block" type="button" disabled={busy} onClick={() => void decide({ decision: 'discarded' }, () => `Listo. Esos ${formatMoney(wish.amount_cents)} se quedan contigo.`)}>Ya no lo quiero</button>
        <button className="btn btn-secondary btn-block" type="button" disabled={busy || freeAfter === null || freeAfter < 0} onClick={() => open({ kind: 'record', wish })}>{isReady(wish, now) ? 'Sí, lo compro' : 'Comprarlo sin esperar'}</button>
        <button className="btn btn-secondary btn-block" type="button" disabled={busy || envelope === undefined || (free?.free_cents ?? 0) <= 0} onClick={() => void decide({ decision: 'set_aside', envelope_id: envelopeId }, (moved) => `Apartaste ${formatMoney(moved)} en "${envelope?.name}".`)}>
          Apartar para comprarlo después
        </button>
      </div>
    </div>
  )
}
