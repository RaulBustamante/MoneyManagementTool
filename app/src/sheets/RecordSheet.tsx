import { useState } from 'react'
import { AmountField, Chips, DateRow, Form, More, Segmented, SelectRow, Submit, TextRow } from '../components/form'
import { Sheet } from '../components/Sheet'
import { api } from '../lib/api'
import { addDays } from '../lib/dates'
import { formatMoney, moneyInput, parseMoney } from '../lib/money'
import { knownFree, type ExpenseBody } from '../lib/pending'
import { expenseCategories, expenseEffect, moneyAccounts, plannedByDefault, spendingAccounts } from '../lib/rules'
import type { Account, Commitment, Movement, WishItem } from '../lib/types'
import { isReady } from '../lib/wishes'
import { useOverview } from '../state/ledger'
import { useUi } from '../state/ui'
import { useAction } from '../state/useAction'

type Mode = 'expense' | 'income' | 'transfer'

const INSTALLMENTS = [3, 6, 9, 12, 15, 18, 24]
const MAX_AGE_DAYS = 365

/** MOV-01: an expense in three touches. The same sheet pays a commitment and fixes an expense. */
export function RecordSheet({ payment, movement, wish }: { payment?: Commitment; movement?: Movement; wish?: WishItem }) {
  const [mode, setMode] = useState<Mode>('expense')
  const title = movement !== undefined ? 'Corregir gasto' : payment !== undefined ? `Pagar ${payment.name ?? ''}` : wish !== undefined ? `Comprar ${wish.description}` : 'Registrar'

  return (
    <Sheet title={title}>
      {movement === undefined && payment === undefined && wish === undefined && (
        <Segmented<Mode>
          label="Qué vas a registrar" value={mode} onChange={setMode}
          options={[{ value: 'expense', label: 'Gasto' }, { value: 'income', label: 'Ingreso' }, { value: 'transfer', label: 'Entre cuentas' }]}
        />
      )}
      {mode === 'expense' && <ExpenseForm payment={payment} movement={movement} wish={wish} />}
      {mode === 'income' && <IncomeForm />}
      {mode === 'transfer' && <TransferForm />}
    </Sheet>
  )
}

const accountOptions = (accounts: Account[]) => accounts.map((account) => ({
  value: account.id,
  label: account.type === 'credit_card' ? `${account.name} (crédito)` : `${account.name} · ${formatMoney(account.balance_cents, account.currency)}`,
}))

/** Buying after the 24 hours is a decision, not an impulse (RN-13). */
const hasThoughtItOver = (wish: WishItem | undefined) => wish !== undefined && isReady(wish, Date.now())

function ExpenseForm({ payment, movement, wish }: { payment?: Commitment; movement?: Movement; wish?: WishItem }) {
  const { overview, url, recordExpense } = useOverview()
  const { open } = useUi()
  const { run, busy, error } = useAction()
  const categories = expenseCategories(overview)
  const accounts = spendingAccounts(overview)

  const [amount, setAmount] = useState(moneyInput(movement?.original?.cents ?? movement?.amount_cents ?? payment?.remaining_cents ?? wish?.amount_cents))
  const [categoryId, setCategoryId] = useState<number | null>(movement?.category?.id ?? payment?.category_id ?? wish?.category_id ?? null)
  const [chosenAccount, setChosenAccount] = useState<number | null>(movement?.account?.id ?? null)
  const [chosenPlanned, setChosenPlanned] = useState<boolean | null>(movement?.planned ?? (payment === undefined && !hasThoughtItOver(wish) ? null : true))
  const [date, setDate] = useState(movement?.occurred_on ?? overview.today)
  const [note, setNote] = useState(movement?.note ?? wish?.description ?? '')
  const [months, setMonths] = useState(0)
  const [envelopeId, setEnvelopeId] = useState(0)

  const category = categories.find((candidate) => candidate.id === categoryId) ?? null
  // MOV-02: the account people used last time for that category is almost always the right one.
  const account = accounts.find((candidate) => candidate.id === (chosenAccount ?? category?.last_account_id)) ?? accounts[0] ?? null
  const cents = parseMoney(amount) ?? 0
  const isPlanned = chosenPlanned ?? (category !== null && plannedByDefault(category, cents))
  const asksWhy = overview.business === null && category !== null && payment === undefined && !isPlanned
  const canSplit = account?.type === 'credit_card' && payment === undefined && movement === undefined && envelopeId === 0
  const envelopes = overview.envelopes.filter((envelope) => envelope.balance_cents > 0 && envelope.type !== 'debt_extra')
  const free = knownFree(overview)
  const showsEffect = free !== null && cents > 0 && category !== null && account?.currency === 'MXN' && payment === undefined && movement === undefined && envelopeId === 0
  const freeAfter = free === null ? 0 : free.free_cents + expenseEffect(category, account, cents, canSplit && months > 0)

  if (account === null) {
    return <NeedsAccount />
  }

  const save = () => (categoryId === null ? Promise.resolve(false) : run((uuid) => {
    const body: ExpenseBody = {
      account_id: account.id, category_id: categoryId, amount_cents: cents, occurred_on: date, planned: isPlanned, note: note.trim() || null, client_uuid: uuid,
      ...(canSplit && months > 0 ? { installment_months: months } : {}),
      ...(payment === undefined ? {} : { scheduled_payment_id: payment.id }),
      ...(envelopeId === 0 ? {} : { envelope_id: envelopeId }),
      ...(wish === undefined ? {} : { wish_item_id: wish.id }),
    }
    return movement === undefined ? recordExpense(body) : api('PUT', `${url}/expenses/${movement.id}`, body)
  }))

  return (
    <Form onSubmit={() => void save()}>
      <AmountField value={amount} onChange={setAmount} currency={account?.currency} autoFocus={payment === undefined && wish === undefined} />
      <Chips
        label="Categoría" value={categoryId} options={categories.map((item) => ({ value: item.id, label: item.name }))}
        onChange={(id) => {
          setCategoryId(id)
          if (movement === undefined && payment === undefined && wish === undefined) setChosenPlanned(null)
        }}
      />
      <div>
        <SelectRow label="Desde" value={account?.id ?? null} options={accountOptions(accounts)} onChange={setChosenAccount} />
        {canSplit && <SelectRow label="Cómo lo pagas" value={months} options={[{ value: 0, label: 'De contado' }, ...INSTALLMENTS.map((value) => ({ value, label: `${value} meses sin intereses` }))]} onChange={setMonths} />}
      </div>
      {payment === undefined && (
        <Segmented
          label="¿Lo tenías planeado?" value={isPlanned ? 'yes' : 'no'} onChange={(value) => setChosenPlanned(value === 'yes')}
          options={[{ value: 'yes', label: 'Planeado' }, { value: 'no', label: 'Improvisado' }]}
        />
      )}
      {/* MOV-07: the reason is easy to write right when it happens, and the close reads it on Thursday. */}
      {asksWhy && <div><TextRow label="¿Qué pasó?" value={note} onChange={setNote} placeholder="Salí tarde, opcional" maxLength={140} /></div>}
      <More summary={asksWhy ? 'Fecha y apartado' : 'Fecha, nota y apartado'} open={movement !== undefined}>
        <DateRow label="Fecha" value={date} onChange={setDate} min={addDays(overview.today, -MAX_AGE_DAYS)} max={overview.today} />
        {!asksWhy && <TextRow label="Nota" value={note} onChange={setNote} placeholder="Opcional" maxLength={140} />}
        {movement === undefined && envelopes.length > 0 && (
          <SelectRow label="Sale de" value={envelopeId} options={[{ value: 0, label: 'Mi libre' }, ...envelopes.map((envelope) => ({ value: envelope.id, label: `${envelope.name} (${formatMoney(envelope.balance_cents, envelope.currency)})` }))]} onChange={setEnvelopeId} />
        )}
      </More>
      {showsEffect && (
        <p className="effect" aria-live="polite">
          {freeAfter >= 0 ? 'Te quedarían ' : 'Te faltarían '}<strong className={freeAfter >= 0 ? 'num is-libre' : 'num is-faltante'}>{formatMoney(Math.abs(freeAfter))}</strong>{freeAfter >= 0 && ' libres'}.
        </p>
      )}
      <Submit busy={busy} error={error} disabled={cents <= 0 || categoryId === null}>
        {movement !== undefined ? 'Guardar corrección' : `${payment === undefined ? 'Registrar' : 'Pagar'}${cents > 0 ? ` ${formatMoney(cents, account?.currency)}` : ''}`}
      </Submit>
      {payment !== undefined && <button className="btn btn-plain btn-block" type="button" onClick={() => open({ kind: 'commitment', commitment: payment })}>Cambiar fecha o monto</button>}
    </Form>
  )
}

function IncomeForm() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview)
  const categories = overview.categories.filter((category) => category.kind === 'income' && category.system_key === null)
  const [amount, setAmount] = useState('')
  const [categoryId, setCategoryId] = useState<number | null>(categories[0]?.id ?? null)
  const [accountId, setAccountId] = useState<number | null>(accounts[0]?.id ?? null)
  const [date, setDate] = useState(overview.today)
  const [note, setNote] = useState('')
  const account = accounts.find((candidate) => candidate.id === accountId)
  const cents = parseMoney(amount) ?? 0

  if (accounts.length === 0) return <NeedsAccount />
  return (
    <Form onSubmit={() => void run((uuid) => api('POST', `${url}/incomes`, { account_id: accountId, category_id: categoryId, amount_cents: cents, occurred_on: date, note: note.trim() || null, client_uuid: uuid }))}>
      <AmountField value={amount} onChange={setAmount} currency={account?.currency} />
      <Chips label="De dónde viene" value={categoryId} options={categories.map((category) => ({ value: category.id, label: category.name }))} onChange={setCategoryId} />
      <div>
        <SelectRow label="Entra a" value={accountId} options={accountOptions(accounts)} onChange={setAccountId} />
        <DateRow label="Fecha" value={date} onChange={setDate} min={addDays(overview.today, -MAX_AGE_DAYS)} max={overview.today} />
        <TextRow label="Nota" value={note} onChange={setNote} placeholder="Opcional" maxLength={140} />
      </div>
      <p className="fine-print">Tu cobro de nómina se registra desde Hoy. Un préstamo que recibes no es ingreso: agrégalo en Compromisos.</p>
      <Submit busy={busy} error={error} disabled={cents <= 0 || categoryId === null}>Registrar{cents > 0 && ` ${formatMoney(cents, account?.currency)}`}</Submit>
    </Form>
  )
}

function TransferForm() {
  const { overview, url } = useOverview()
  const { run, busy, error } = useAction()
  const accounts = moneyAccounts(overview)
  const [amount, setAmount] = useState('')
  const [fromId, setFromId] = useState<number | null>(accounts[0]?.id ?? null)
  const from = accounts.find((account) => account.id === fromId)
  const targets = accounts.filter((account) => account.id !== fromId && account.currency === from?.currency)
  const [chosenTo, setChosenTo] = useState<number | null>(null)
  const to = targets.find((account) => account.id === chosenTo) ?? targets[0]
  const [date, setDate] = useState(overview.today)
  const cents = parseMoney(amount) ?? 0

  if (accounts.length === 0) return <NeedsAccount />
  return (
    <Form onSubmit={() => void run((uuid) => api('POST', `${url}/transfers`, { from_account_id: fromId, to_account_id: to?.id, amount_cents: cents, occurred_on: date, client_uuid: uuid }))}>
      <AmountField value={amount} onChange={setAmount} currency={from?.currency} />
      <div>
        <SelectRow label="De" value={fromId} options={accountOptions(accounts)} onChange={setFromId} />
        {to === undefined
          ? <p className="empty">Necesitas otra cuenta en la misma moneda.</p>
          : <SelectRow label="A" value={to.id} options={accountOptions(targets)} onChange={setChosenTo} />}
        <DateRow label="Fecha" value={date} onChange={setDate} min={addDays(overview.today, -MAX_AGE_DAYS)} max={overview.today} />
      </div>
      <p className="fine-print">Mover dinero entre tus cuentas no es gasto ni ingreso.</p>
      <Submit busy={busy} error={error} disabled={cents <= 0 || to === undefined}>Mover{cents > 0 && ` ${formatMoney(cents, from?.currency)}`}</Submit>
    </Form>
  )
}

function NeedsAccount() {
  const { open } = useUi()
  return (
    <div className="stack">
      <p className="empty">Primero agrega la cuenta o el efectivo de donde sale y entra tu dinero.</p>
      <button className="btn btn-primary btn-block" type="button" onClick={() => open({ kind: 'account' })}>Agregar una cuenta</button>
    </div>
  )
}
