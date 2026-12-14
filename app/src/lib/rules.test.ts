import { describe, expect, it } from 'vitest'
import { canAfford, capLeft, debtPaymentSources, dueTotal, expenseCategories, expenseEffect, paidPercent, plannedByDefault, suggestMove } from './rules'
import type { Account, Category, Commitment, Debt, Envelope, Overview } from './types'

const category = (data: Partial<Category>): Category => ({
  id: 1, kind: 'expense', name: 'Categoría', system_key: null, essential: false, weekly_cap_cents: null,
  weekly_budget_cents: null, spent_cents: 0, uses: 0, last_account_id: null, ...data,
})
const account = (data: Partial<Account>): Account => ({
  id: 1, type: 'debit', name: 'Banco Norte', institution: null, currency: 'MXN', for_living: true, liquid: true,
  balance_cents: 0, balance_mxn_cents: 0, updated_on: null, stale: false, ...data,
})
const envelope = (data: Partial<Envelope>): Envelope => ({
  id: 1, type: 'debt_extra', name: 'Abono extra a deuda', currency: 'MXN', balance_cents: 0, target_cents: null, target_on: null, ...data,
})
const commitment = (data: Partial<Commitment>): Commitment => ({
  id: 1, name: 'Internet', debt_id: null, category_id: null, is_statement: false, no_interest_cents: null, due_on: '2026-12-16',
  amount_cents: 0, remaining_cents: 0, currency: 'MXN', essential: false, payroll_deducted: false, overdue: false,
  recurrence: null, sequence: null, sequence_total: null, ...data,
})
const debt = { id: 7, account_id: 9, type: 'loan' } as Debt

function overview(free: number, data: Partial<Overview> = {}): Overview {
  return {
    today: '2026-12-14',
    ledger: { id: 1, type: 'personal', name: 'Personal', setup_step: 5, setup_completed: true },
    free: {
      free_cents: free, missing_rates: [], living_cents: 0, due_payments_cents: 0, card_reserve_cents: 0,
      essential_pending_cents: 0, envelopes_cents: 0, lines: [],
    },
    cycle: { started_on: '2026-12-10', next_payday: '2026-12-17', is_payday_today: false, is_pay_overdue: false, iso_week: 51 },
    closing: null, adjustment: null, pay: null, accounts: [], categories: [], envelopes: [], debts: [], agenda: [], benefits: [], wishes: [], fx: [],
    spending: { total_cents: 0, unplanned_cents: 0 }, indicators: null, level: null, allocation: null, allocation_rules: null, business: null, ...data,
  }
}

const bank = account({})
const card = account({ id: 2, type: 'credit_card', for_living: false })
const savings = account({ id: 3, type: 'savings', for_living: false, balance_cents: 950000 })

describe('¿Me alcanza? (TC-013, ALC-01)', () => {
  const dinner = category({ weekly_cap_cents: 80000, spent_cents: 30000 })

  it('answers what would be left of the free amount and of the cap', () => {
    expect(canAfford(overview(160000).free!, dinner, bank, 38000)).toEqual({ freeAfter: 122000, capAfter: 12000 })
  })

  it('goes below zero when it is not enough', () => {
    expect(canAfford(overview(160000).free!, dinner, bank, 200000)).toEqual({ freeAfter: -40000, capAfter: -150000 })
  })

  it('answers in far less than 200 ms', () => {
    const start = performance.now()
    for (let i = 0; i < 1000; i++) canAfford(overview(160000).free!, dinner, bank, i)
    expect(performance.now() - start).toBeLessThan(200)
  })
})

describe('effect of an expense on the free amount', () => {
  it('uses the essential money already set aside first (TC-005)', () => {
    const groceries = category({ essential: true, weekly_budget_cents: 90000 })
    expect(expenseEffect(groceries, bank, 64000)).toBe(0)
    expect(expenseEffect({ ...groceries, spent_cents: 64000 }, bank, 40000)).toBe(-14000)
  })

  it('counts a card purchase today and an installment purchase only when it is billed (TC-004, TC-042)', () => {
    expect(expenseEffect(category({}), card, 50000)).toBe(-50000)
    expect(expenseEffect(category({}), card, 780000, true)).toBe(0)
  })

  it('does not touch the free amount when it comes out of the reserve', () => {
    expect(expenseEffect(category({}), savings, 50000)).toBe(0)
  })
})

describe('planned by default (TC-011, RN-13)', () => {
  it('follows essential, then the cap', () => {
    expect(plannedByDefault(category({ essential: true }), 64000)).toBe(true)
    expect(plannedByDefault(category({ weekly_cap_cents: 50000 }), 38000)).toBe(true)
    expect(plannedByDefault(category({ weekly_cap_cents: 50000, spent_cents: 38000 }), 20000)).toBe(false)
    expect(plannedByDefault(category({}), 5500)).toBe(false)
    expect(capLeft(category({}))).toBeNull()
  })
})

describe('where a debt payment comes from (RN-01, COM-06)', () => {
  const data = overview(490000, { agenda: [commitment({ id: 4, debt_id: 7, remaining_cents: 30000 })] })
  data.free!.lines = [{ group: 'due', scheduled_payment_id: 4, due_on: '2026-12-16', cents: 30000 }]

  it('uses what was reserved, then the envelope, then the free amount', () => {
    expect(debtPaymentSources(data, debt, 80000, envelope({ balance_cents: 20000 }))).toEqual({ reserved: 30000, envelope: 20000, free: 30000 })
    expect(debtPaymentSources(data, debt, 80000, null)).toEqual({ reserved: 30000, envelope: 0, free: 50000 })
  })

  it('reads the reserve of a card', () => {
    data.free!.lines.push({ group: 'card', debt_id: 8, pending_statement_cents: 0, envelope_pre_cut_cents: 0, envelope_post_cut_cents: 0, cents: 175000 })
    expect(debtPaymentSources(data, { ...debt, id: 8 }, 125000, null)).toEqual({ reserved: 125000, envelope: 0, free: 0 })
  })
})

describe('suggested move for a shortfall (TC-014, MOT-03)', () => {
  it('takes from the extra payment envelope first', () => {
    const extra = envelope({ balance_cents: 80000 })
    expect(suggestMove(overview(-55000, { envelopes: [extra] }))).toEqual({ kind: 'release', envelope: extra, cents: 55000, covers: true })
  })

  it('prefers an envelope that covers it all', () => {
    const extra = envelope({ balance_cents: 10000 })
    const trip = envelope({ id: 2, type: 'goal', balance_cents: 60000 })
    expect(suggestMove(overview(-55000, { envelopes: [extra, trip] }))).toMatchObject({ kind: 'release', envelope: { id: 2 }, covers: true })
  })

  it('then the reserve, then talking over a payment', () => {
    expect(suggestMove(overview(-55000, { accounts: [bank, savings] }))).toMatchObject({ kind: 'reserve', cents: 55000, covers: true })
    const internet = commitment({ id: 2, remaining_cents: 65000 })
    const rent = commitment({ id: 3, remaining_cents: 400000, essential: true })
    expect(suggestMove(overview(-55000, { agenda: [rent, internet] }))).toEqual({ kind: 'postpone', commitment: internet })
  })

  it('says nothing when nothing is missing', () => {
    expect(suggestMove(overview(0))).toEqual({ kind: 'none' })
  })
})

describe('totals of the agenda', () => {
  it('leaves payroll deductions out and values dollars at the last rate (RN-06, RN-10)', () => {
    const data = overview(0, { fx: [{ currency: 'USD', rate: '18.200000', rate_on: '2026-12-14', stale: false }] })
    expect(dueTotal(data, [
      commitment({ remaining_cents: 65000 }),
      commitment({ id: 2, remaining_cents: 52000, payroll_deducted: true }),
      commitment({ id: 3, remaining_cents: 2000, currency: 'USD' }),
    ])).toBe(101400)
  })

  it('knows how much of a debt is paid only when it knows where it started', () => {
    expect(paidPercent({ ...debt, original_cents: 1440000, balance_cents: 894000 })).toBe(38)
    expect(paidPercent({ ...debt, original_cents: null, balance_cents: 894000 })).toBeNull()
    expect(paidPercent({ ...debt, original_cents: 100, balance_cents: 894000 })).toBe(0)
  })
})

describe('shortcuts (TC-049, MOV-02)', () => {
  it('puts the most used first and leaves the engine categories out', () => {
    const categories = [
      category({ id: 1, name: 'Súper', uses: 2 }), category({ id: 2, name: 'Intereses', system_key: 'interest', uses: 9 }),
      category({ id: 3, name: 'Café', uses: 5 }), category({ id: 4, name: 'Casa' }), category({ id: 5, name: 'Sueldo', kind: 'income' }),
    ]
    expect(expenseCategories(overview(0, { categories })).map((c) => c.name)).toEqual(['Café', 'Súper', 'Casa'])
  })
})
