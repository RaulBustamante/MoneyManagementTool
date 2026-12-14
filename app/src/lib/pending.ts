import type { Day } from './dates'
import { sum } from './money'
import type { Account, Commitment, Free, FreeLine, Overview } from './types'

/**
 * What happens to the figures with an expense that has not reached the server yet (OFF-02). It is the
 * same arithmetic of FreeMoneyCalculator: both sides run rule-cases.json (D-08), and as soon as the
 * server answers, its figure replaces this one.
 */

/** What "Registrar" sends to the server. */
export interface ExpenseBody {
  account_id: number
  category_id: number
  amount_cents: number
  occurred_on: Day
  planned: boolean
  note: string | null
  client_uuid: string
  installment_months?: number
  scheduled_payment_id?: number
  envelope_id?: number
  wish_item_id?: number
}

export interface PendingExpense {
  uuid: string
  user_id: number
  ledger_id: number
  /** When it was recorded, in milliseconds: they are sent in the same order. */
  at: number
  body: ExpenseBody
  /** Why the server did not take it; null while it is only waiting. */
  failure: string | null
  /** The server already has it, but the figures on screen are from before. Never stored. */
  sent?: boolean
}

const toMxn = (cents: number, rate: string | null | undefined) => Math.round(cents * Number(rate ?? 0))

export function applyExpense(overview: Overview, body: ExpenseBody): Overview {
  const account = overview.accounts.find((item) => item.id === body.account_id)
  if (account === undefined) return overview

  const cents = body.amount_cents
  const pesos = account.currency === 'MXN' ? cents : toMxn(cents, overview.fx.find((quote) => quote.currency === account.currency)?.rate)
  const isCard = account.type === 'credit_card'
  const isThisWeek = body.occurred_on >= overview.cycle.started_on
  const share = Math.round(pesos / (body.installment_months ?? 1))
  const envelope = overview.envelopes.find((item) => item.id === body.envelope_id)
  const fromEnvelope = Math.min(pesos, Math.max(envelope?.balance_cents ?? 0, 0))
  const payment = overview.agenda.find((item) => item.id === body.scheduled_payment_id)

  return {
    ...overview,
    free: overview.free === null ? null : freeAfter(overview, overview.free, { body, account, pesos, isThisWeek, fromEnvelope, payment }),
    accounts: overview.accounts.map((item) => (item.id !== account.id ? item : {
      ...item, balance_cents: item.balance_cents + (isCard ? cents : -cents), balance_mxn_cents: item.balance_mxn_cents + (isCard ? pesos : -pesos),
    })),
    debts: overview.debts.map((item) => (item.account_id !== account.id ? item : {
      ...item, balance_cents: item.balance_cents + cents, balance_mxn_cents: item.balance_mxn_cents + pesos,
    })),
    categories: overview.categories.map((item) => (item.id !== body.category_id ? item : {
      ...item, spent_cents: item.spent_cents + (isThisWeek ? pesos : 0), uses: item.uses + 1, last_account_id: account.id,
    })),
    envelopes: overview.envelopes.map((item) => (item !== envelope ? item : { ...item, balance_cents: item.balance_cents - fromEnvelope })),
    agenda: overview.agenda.map((item) => (item !== payment ? item : { ...item, remaining_cents: Math.max(item.remaining_cents - cents, 0) }))
      .filter((item) => item.id !== payment?.id || item.remaining_cents > 0),
    wishes: overview.wishes.filter((item) => item.id !== body.wish_item_id),
    spending: !isThisWeek ? overview.spending : {
      total_cents: overview.spending.total_cents + share, unplanned_cents: overview.spending.unplanned_cents + (body.planned ? 0 : share),
    },
  }
}

interface Effect {
  body: ExpenseBody
  account: Account
  pesos: number
  isThisWeek: boolean
  fromEnvelope: number
  payment: Commitment | undefined
}

function freeAfter(overview: Overview, free: Free, effect: Effect): Free {
  const lines = free.lines.map((line) => lineAfter(overview, line, effect))
  const total = (of: FreeLine[], group: FreeLine['group']) => sum(of, (line) => (line.group === group ? line.cents : 0))
  const change = (group: FreeLine['group']) => total(lines, group) - total(free.lines, group)
  const [living, due, card, essential, envelopes] = [change('living'), change('due'), change('card'), change('essential'), change('envelope')]

  return {
    ...free,
    lines,
    free_cents: free.free_cents + living - due - card - essential - envelopes,
    living_cents: free.living_cents + living,
    due_payments_cents: free.due_payments_cents + due,
    card_reserve_cents: free.card_reserve_cents + card,
    essential_pending_cents: free.essential_pending_cents + essential,
    envelopes_cents: free.envelopes_cents + envelopes,
  }
}

function lineAfter(overview: Overview, line: FreeLine, { body, account, pesos, isThisWeek, fromEnvelope, payment }: Effect): FreeLine {
  switch (line.group) {
    case 'living': {
      if (line.account_id !== account.id) return line
      const native = line.native_cents - body.amount_cents
      return { ...line, native_cents: native, cents: line.currency === 'MXN' ? native : toMxn(native, line.rate) }
    }
    case 'due': {
      if (payment === undefined || line.scheduled_payment_id !== payment.id) return line
      const left = Math.max(payment.remaining_cents - body.amount_cents, 0)
      return { ...line, cents: payment.remaining_cents === 0 ? 0 : Math.round((line.cents * left) / payment.remaining_cents) }
    }
    case 'card': {
      const debt = overview.debts.find((item) => item.account_id === account.id)
      // Bought in installments, it weighs when a statement bills it (RN-05).
      if (account.type !== 'credit_card' || debt?.id !== line.debt_id || body.installment_months !== undefined) return line
      const isBeforeCut = debt.last_cut_on !== null && body.occurred_on <= debt.last_cut_on
      const pre = line.envelope_pre_cut_cents + (isBeforeCut ? pesos : 0)
      const post = line.envelope_post_cut_cents + (isBeforeCut ? 0 : pesos)
      return { ...line, envelope_pre_cut_cents: pre, envelope_post_cut_cents: post, cents: Math.max(line.pending_statement_cents, pre) + post }
    }
    case 'essential':
      return line.category_id !== body.category_id || !isThisWeek ? line : { ...line, cents: Math.max(line.cents - pesos, 0) }
    case 'envelope':
      return line.envelope_id !== body.envelope_id ? line : { ...line, cents: line.cents - fromEnvelope }
  }
}

/**
 * The data of an earlier day, read today without a network. Until payday the free amount is still the
 * same one; after it, what fell due since then is missing, so there is no honest figure (D-08).
 */
export function moveToDay(overview: Overview, today: Day): Overview {
  if (today <= overview.today) return overview
  const payday = overview.cycle.next_payday
  const isPast = payday !== null && payday < today
  return {
    ...overview,
    today,
    cycle: { ...overview.cycle, is_payday_today: payday === today, is_pay_overdue: isPast },
    agenda: overview.agenda.map((item) => ({ ...item, overdue: item.due_on < today })),
    free: overview.free === null ? null : { ...overview.free, outdated: isPast },
  }
}

/** The data of the server with everything that is still waiting to reach it. */
export function withPending(overview: Overview, pending: readonly PendingExpense[]): Overview {
  return pending.filter((item) => item.ledger_id === overview.ledger.id && item.failure === null)
    .reduce((current, item) => applyExpense(current, item.body), overview)
}

/** Null when the figure cannot be trusted: a rate is missing or the data is from before the last payday. */
export function knownFree(overview: Overview): Free | null {
  const { free } = overview
  return free === null || free.missing_rates.length > 0 || free.outdated === true ? null : free
}
