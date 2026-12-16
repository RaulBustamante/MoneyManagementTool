import { describe, expect, it } from 'vitest'
import { account, category, commitment, debt, envelope, overview } from './fixtures'
import { applyExpense, knownFree, moveToDay, withPending, type ExpenseBody, type PendingExpense } from './pending'
import cases from './rule-cases.json'
import type { AccountType, FreeLine, Overview } from './types'

interface RuleCase {
  name: string
  rates?: Record<string, string>
  accounts: Record<string, { type: string; for_living?: boolean; currency?: string; balance_cents?: number; statement?: { cut_on: string; due_on: string; cents: number } }>
  categories: Record<string, { weekly_cap_cents?: number; weekly_budget_cents?: number }>
  envelopes?: Record<string, { balance_cents: number }>
  commitments?: Record<string, { due_on: string; amount_cents: number }>
  expense: { account: string; category: string; amount_cents: number; occurred_on?: string; installment_months?: number; envelope?: string; commitment?: string }
  free: { before: number; after: number }
  spent_after: number
  account_after?: number
  envelope_after?: number
  commitment_after?: number
}

const idOf = (items: object | undefined, key: string) => Object.keys(items ?? {}).indexOf(key) + 1

/** The same situation that the server builds in SharedRulesTest, as its overview would bring it. */
function situation(item: RuleCase): Overview {
  const rateOf = (currency: string) => item.rates?.[currency] ?? null
  const pesos = (cents: number, currency: string) => (currency === 'MXN' ? cents : Math.round(cents * Number(rateOf(currency))))
  const accounts = Object.entries(item.accounts).map(([name, data], index) => account({
    id: index + 1, name, type: data.type as AccountType, for_living: data.for_living ?? false, currency: data.currency ?? 'MXN',
    balance_cents: data.balance_cents ?? data.statement?.cents ?? 0,
  }))
  const cards = accounts.filter((entry) => entry.type === 'credit_card')
    .map((entry) => debt({ id: 100 + entry.id, account_id: entry.id, type: 'credit_card', last_cut_on: item.accounts[entry.name].statement?.cut_on ?? null }))
  const commitments = Object.entries(item.commitments ?? {})
    .map(([name, data], index) => commitment({ id: index + 1, name, due_on: data.due_on, amount_cents: data.amount_cents, remaining_cents: data.amount_cents }))

  const lines: FreeLine[] = []
  for (const { id, currency, balance_cents } of accounts.filter((entry) => entry.for_living)) {
    lines.push({ group: 'living', account_id: id, currency, native_cents: balance_cents, cents: pesos(balance_cents, currency), rate: rateOf(currency), rate_on: null })
  }
  for (const { id, due_on, remaining_cents } of commitments.filter((entry) => entry.due_on <= '2026-12-17')) {
    lines.push({ group: 'due', scheduled_payment_id: id, due_on, cents: remaining_cents })
  }
  for (const card of cards) {
    const cents = accounts.find((owner) => owner.id === card.account_id)?.balance_cents ?? 0
    lines.push({ group: 'card', debt_id: card.id, pending_statement_cents: cents, envelope_pre_cut_cents: 0, envelope_post_cut_cents: 0, cents })
  }
  Object.values(item.categories).forEach(({ weekly_budget_cents: budget }, index) => {
    if (budget !== undefined) lines.push({ group: 'essential', category_id: index + 1, budget_cents: budget, cents: budget })
  })
  Object.values(item.envelopes ?? {}).forEach(({ balance_cents }, index) => lines.push({ group: 'envelope', envelope_id: index + 1, cents: balance_cents }))

  const free = lines.reduce((total, line) => total + (line.group === 'living' ? line.cents : -line.cents), 0)
  const data = overview(free, {
    accounts,
    debts: cards,
    agenda: commitments,
    categories: Object.entries(item.categories).map(([name, entry], index) => category({
      id: index + 1, name, essential: entry.weekly_budget_cents !== undefined, weekly_budget_cents: entry.weekly_budget_cents ?? null, weekly_cap_cents: entry.weekly_cap_cents ?? null,
    })),
    envelopes: Object.entries(item.envelopes ?? {}).map(([name, entry], index) => envelope({ id: index + 1, name, type: 'goal', balance_cents: entry.balance_cents })),
    fx: Object.entries(item.rates ?? {}).map(([currency, rate]) => ({ currency, rate, rate_on: '2026-12-10', source: 'manual', stale: false })),
  })
  data.free!.lines = lines
  return data
}

function bodyOf(item: RuleCase): ExpenseBody {
  const { expense } = item
  return {
    account_id: idOf(item.accounts, expense.account), category_id: idOf(item.categories, expense.category), amount_cents: expense.amount_cents,
    occurred_on: expense.occurred_on ?? '2026-12-14', planned: true, note: null, client_uuid: 'x',
    ...(expense.installment_months === undefined ? {} : { installment_months: expense.installment_months }),
    ...(expense.envelope === undefined ? {} : { envelope_id: idOf(item.envelopes, expense.envelope) }),
    ...(expense.commitment === undefined ? {} : { scheduled_payment_id: idOf(item.commitments, expense.commitment) }),
  }
}

describe('the same rules as the server (TC-031, D-08)', () => {
  it.each(cases as unknown as RuleCase[])('$name', (item) => {
    const before = situation(item)
    expect(before.free?.free_cents).toBe(item.free.before)

    const body = bodyOf(item)
    const after = applyExpense(before, body)
    expect(after.free?.free_cents).toBe(item.free.after)
    expect(after.categories.find((entry) => entry.id === body.category_id)?.spent_cents).toBe(item.spent_after)
    if (item.account_after !== undefined) expect(after.accounts.find((entry) => entry.id === body.account_id)?.balance_cents).toBe(item.account_after)
    if (item.envelope_after !== undefined) expect(after.envelopes[0].balance_cents).toBe(item.envelope_after)
    if (item.commitment_after !== undefined) expect(after.agenda[0]?.remaining_cents ?? 0).toBe(item.commitment_after)

    // "Cómo salió" still adds up.
    const free = after.free!
    expect(free.living_cents - free.due_payments_cents - free.card_reserve_cents - free.essential_pending_cents - free.envelopes_cents)
      .toBe(free.free_cents - item.free.before)
  })
})

describe('reading without a network (OFF-01, OFF-02)', () => {
  const base = overview(160000, { accounts: [account()], categories: [category()], agenda: [commitment({ remaining_cents: 65000 })] })
  base.free!.lines = [{ group: 'living', account_id: 1, currency: 'MXN', native_cents: 160000, cents: 160000, rate: null, rate_on: null }]
  const waiting = (data: Partial<PendingExpense> = {}): PendingExpense => ({
    uuid: 'a', user_id: 1, ledger_id: 1, at: 1, failure: null,
    body: { account_id: 1, category_id: 1, amount_cents: 5500, occurred_on: '2026-12-14', planned: false, note: null, client_uuid: data.uuid ?? 'a' }, ...data,
  })

  it('adds up everything that is waiting, only of this ledger and not what was refused', () => {
    const after = withPending(base, [waiting(), waiting({ uuid: 'b' }), waiting({ uuid: 'c', ledger_id: 2 }), waiting({ uuid: 'd', failure: 'Ese apartado no tiene dinero.' })])
    expect(after.free?.free_cents).toBe(149000)
    expect(after.spending).toEqual({ total_cents: 11000, unplanned_cents: 11000 })
    expect(base.free?.free_cents).toBe(160000)
  })

  it('keeps the figure until payday and says it is out of date after it', () => {
    expect(moveToDay(base, '2026-12-14')).toBe(base)
    const payday = moveToDay(base, '2026-12-17')
    expect(payday.cycle).toMatchObject({ is_payday_today: true, is_pay_overdue: false })
    expect(payday.agenda[0].overdue).toBe(true)
    expect(knownFree(payday)?.free_cents).toBe(160000)

    const late = moveToDay(base, '2026-12-18')
    expect(late.cycle).toMatchObject({ is_payday_today: false, is_pay_overdue: true })
    expect(knownFree(late)).toBeNull()
  })

  it('has no figure while a rate is missing', () => {
    const missing = overview(160000)
    missing.free!.missing_rates = ['USD']
    expect(knownFree(missing)).toBeNull()
    expect(knownFree(overview(160000))?.free_cents).toBe(160000)
  })
})
