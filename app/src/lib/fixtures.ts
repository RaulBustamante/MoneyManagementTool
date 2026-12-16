import type { Account, Category, Commitment, Debt, Envelope, Overview } from './types'

/** Synthetic data for the tests (NFR-11): Monday 14-dic-2026, paid on Thursday 17. */

export const category = (data: Partial<Category> = {}): Category => ({
  id: 1, kind: 'expense', name: 'Categoría', system_key: null, essential: false, one_off: false, passive: false, weekly_cap_cents: null,
  weekly_budget_cents: null, spent_cents: 0, uses: 0, last_account_id: null, ...data,
})

export const account = (data: Partial<Account> = {}): Account => ({
  id: 1, type: 'debit', name: 'Banco Norte', institution: null, currency: 'MXN', for_living: true, liquid: true, deductible: false,
  balance_cents: 0, balance_mxn_cents: 0, updated_on: null, stale: false, ...data,
})

export const envelope = (data: Partial<Envelope> = {}): Envelope => ({
  id: 1, type: 'debt_extra', name: 'Abono extra a deuda', currency: 'MXN', balance_cents: 0, target_cents: null, target_on: null, ...data,
})

export const commitment = (data: Partial<Commitment> = {}): Commitment => ({
  id: 1, name: 'Internet', debt_id: null, category_id: null, is_statement: false, no_interest_cents: null, due_on: '2026-12-16',
  amount_cents: 0, remaining_cents: 0, currency: 'MXN', essential: false, payroll_deducted: false, overdue: false,
  recurrence: null, sequence: null, sequence_total: null, ...data,
})

export const debt = (data: Partial<Debt> = {}): Debt => ({
  id: 7, account_id: 9, type: 'loan', name: 'Préstamo de ejemplo', creditor: null, currency: 'MXN', balance_cents: 0, balance_mxn_cents: 0,
  original_cents: null, ordinary_rate: null, cat: null, payroll_deducted: false, balance_is_estimate: false, last_cut_on: null, missing_statement: false, ...data,
})

export function overview(free: number, data: Partial<Overview> = {}): Overview {
  return {
    today: '2026-12-14',
    ledger: { id: 1, type: 'personal', name: 'Personal', setup_step: 5, setup_completed: true },
    free: {
      free_cents: free, missing_rates: [], living_cents: 0, due_payments_cents: 0, card_reserve_cents: 0,
      essential_pending_cents: 0, envelopes_cents: 0, lines: [],
    },
    cycle: { started_on: '2026-12-10', next_payday: '2026-12-17', is_payday_today: false, is_pay_overdue: false, iso_week: 51 },
    closing: null, adjustment: null, pay: null, accounts: [], categories: [], envelopes: [], debts: [], agenda: [], benefits: [], wishes: [], fx: [],
    spending: { total_cents: 0, unplanned_cents: 0 }, indicators: null, level: null, allocation: null, allocation_rules: null, baseline: null, business: null, ...data,
  }
}
