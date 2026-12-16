import type { Day } from './dates'

/** Shapes of the API answers (api/app/Services/Overview). Amounts are integer cents. */

export type LedgerType = 'personal' | 'business'

export interface Ledger {
  id: number
  type: LedgerType
  name: string
}

export interface Me {
  id: number
  name: string
  email: string
  /** The account shows made-up weeks that can be erased in one go. */
  example_data: boolean
}

export type AccountType = 'debit' | 'cash' | 'savings' | 'investment' | 'retirement' | 'housing' | 'voucher' | 'receivable' | 'credit_card' | 'loan' | 'payable'

export interface Account {
  id: number
  type: AccountType
  name: string
  institution: string | null
  currency: string
  for_living: boolean
  liquid: boolean
  /** INV-07: a PPR or Afore contributions that stay until 65. */
  deductible: boolean
  balance_cents: number
  balance_mxn_cents: number
  updated_on: Day | null
  stale: boolean
}

export interface Category {
  id: number
  kind: 'income' | 'expense'
  name: string
  system_key: string | null
  essential: boolean
  /** NEG-05: a one-off investment of the business, shown apart with its payback. */
  one_off: boolean
  /** INV-06: income that comes without working for it, such as a rent. */
  passive: boolean
  weekly_cap_cents: number | null
  weekly_budget_cents: number | null
  spent_cents: number
  uses: number
  last_account_id: number | null
}

export interface Envelope {
  id: number
  type: 'debt_extra' | 'goal' | 'charity' | 'custom'
  name: string
  currency: string
  balance_cents: number
  target_cents: number | null
  target_on: Day | null
}

export type DebtType = 'credit_card' | 'loan' | 'payroll' | 'savings_bank' | 'fintech' | 'vendor_plan' | 'family' | 'other'

export interface Debt {
  id: number
  account_id: number
  type: DebtType
  name: string
  creditor: string | null
  currency: string
  balance_cents: number
  balance_mxn_cents: number
  original_cents: number | null
  ordinary_rate: number | null
  cat: number | null
  payroll_deducted: boolean
  balance_is_estimate: boolean
  last_cut_on: Day | null
  missing_statement: boolean
}

export type Recurrence = 'weekly' | 'biweekly' | 'monthly' | 'bimonthly' | 'quarterly' | 'yearly'

export interface Commitment {
  id: number
  name: string | null
  debt_id: number | null
  category_id: number | null
  is_statement: boolean
  no_interest_cents: number | null
  due_on: Day
  amount_cents: number
  remaining_cents: number
  currency: string
  essential: boolean
  payroll_deducted: boolean
  overdue: boolean
  recurrence: Recurrence | null
  sequence: number | null
  sequence_total: number | null
}

export type FreeLine =
  | { group: 'living'; account_id: number; currency: string; native_cents: number; cents: number; rate: string | null; rate_on: Day | null }
  | { group: 'due'; scheduled_payment_id: number; due_on: Day; cents: number }
  | { group: 'card'; debt_id: number; pending_statement_cents: number; envelope_pre_cut_cents: number; envelope_post_cut_cents: number; cents: number }
  | { group: 'essential'; category_id: number; budget_cents: number; cents: number }
  | { group: 'envelope'; envelope_id: number; cents: number }

export interface Free {
  free_cents: number
  missing_rates: string[]
  /** Only the app says this: without a network and after payday there is no honest figure (D-08). */
  outdated?: boolean
  living_cents: number
  due_payments_cents: number
  card_reserve_cents: number
  essential_pending_cents: number
  envelopes_cents: number
  lines: FreeLine[]
}

export interface Cycle {
  started_on: Day
  next_payday: Day | null
  is_payday_today: boolean
  is_pay_overdue: boolean
  iso_week: number | null
}

/** The week that the last deposit ended, waiting for its close (CIE-01). */
export interface EndedWeek {
  iso_week: number
  iso_year: number
  from: Day
  to: Day
  is_first: boolean
}

export interface WeekFigures {
  spent_cents: number
  unplanned_cents: number
  debt_paid_cents: number
}

/** Something a week left behind: a payment, a category or a debt, with how much. */
export interface WeekItem {
  id: number
  name: string | null
  cents: number
  currency: string
}

/** One category in what was not planned. Only the week being reviewed brings its notes. */
export interface ParetoItem {
  id: number
  name: string | null
  cents: number
  count: number
  percent: number
  notes?: string[]
}

export interface WeekQuestions {
  paid: { ok: boolean; due: number; items: WeekItem[] }
  /** `ok` is null when there was no cap to respect. */
  caps: { ok: boolean | null; items: WeekItem[] }
  debt: { ok: boolean; items: WeekItem[] }
}

/** The one thing to change, decided when the week before was closed (CIE-06). */
export interface Adjustment {
  iso_week: number
  text: string
}

interface WeekSummary extends EndedWeek, WeekFigures {
  /** What was free when the next pay arrived; null when a rate was missing. */
  leftover_cents: number | null
  bank_difference_cents: number
  pareto: ParetoItem[]
  /** What changed in weeks that were already closed. */
  late: WeekFigures
}

export interface WeekReview extends WeekSummary {
  questions: WeekQuestions
  previous_adjustment: Adjustment | null
}

export interface ClosedWeek extends WeekSummary {
  id: number
  questions: WeekQuestions | null
  adjustment: string | null
  adjustment_met: boolean | null
}

export interface Deduction {
  debt_id: number
  scheduled_payment_id: number
  capital_cents: number
  interest_cents: number
}

export interface Pay {
  weekday: number
  expected_net_cents: number
  account_id: number
  following_payday: Day
  deductions: Deduction[]
}

export type BenefitType = 'aguinaldo' | 'ptu' | 'vacation_premium' | 'savings_fund'

export interface Benefit {
  id: number
  type: BenefitType
  expected_cents: number
  expected_on: Day
}

/** ALC-03: something to buy that was given 24 hours. */
export interface WishItem {
  id: number
  description: string
  amount_cents: number
  currency: string
  category_id: number | null
  /** When the pause ends, as a moment in time. */
  decide_after: string | null
  decision: 'bought' | 'discarded' | 'set_aside' | null
  decided_at: string | null
}

export interface FxQuote {
  currency: string
  rate: string | null
  rate_on: Day | null
  /** 'dof' is the Banxico FIX that arrives by itself (FX-01); 'manual' is the one typed. */
  source: string | null
  stale: boolean
}

export interface Business {
  cash_cents: number
  vat_due_cents: number
  income_tax_cents: number
  tax_reserve_cents: number
  pending_payments_cents: number
  available_cents: number
  income_tax_bp: number
  month_collected_cents: number
  month_expenses_cents: number
  month_profit_cents: number
  split: BusinessSplit
}

/** NEG-03: what was collected this month without taxes, as the owner decided to split it. */
export interface BusinessSplit {
  owner_draw_bp: number
  profit_bp: number
  base_cents: number
  draw_cents: number
  profit_cents: number
  operation_cents: number
  drawn_cents: number
}

/** NIV-03: null while there is nothing to work a figure out with. */
export interface Indicators {
  backup_days: number | null
  reserve_cents: number
  essential_daily_cents: number
  essential_is_estimate: boolean
  interest_cents: number
  unplanned_percent: number | null
  savings_percent: number | null
}

/** NIV-01: worked out by the server; `recover` is a level reached before whose criterion was lost. */
export interface Level {
  current: number
  reached_on: Day | null
  closes: number
  closes_goal: number
  reserve_goal_cents: number | null
  expensive: { cents: number; items: { id: number; cents: number }[]; unknown: number[] }
  recover: number | null
  /** Level 8 and everything it asks for. */
  top: boolean
  /** What levels 5 to 8 ask for; only measured from level 4 on. */
  future: LevelFuture | null
}

export interface LevelFuture {
  retirement_months: number
  /** Null without a business: level 6 does not apply. */
  business_months: number | null
  goal: { name: string; saved_cents: number; target_cents: number } | null
  crossing_percent: number | null
  unproductive: number
}

export type Destination = 'debt_extra' | 'reserve_transfer' | 'weekly_cap' | 'charity' | 'keep_free'

export interface AllocationLine {
  to: Destination
  bp: number
  cents: number
  /** The reserve account it went to, once it was allocated. */
  account_id?: number
}

/** RN-14: the current pay in two layers, as a proposal or as it was allocated. */
export interface Allocation {
  allocated: boolean
  pay_cents: number
  due_payments_cents: number
  card_reserve_cents: number
  essential_pending_cents: number
  leftover_cents: number
  /** Null while an exchange rate is missing. */
  rest_cents: number | null
  lines: AllocationLine[]
}

export interface AllocationRules {
  shares: { to: Destination; bp: number; suggested_bp: number }[]
  reserve_account_id: number | null
  cap_category_id: number | null
  /** Nobody wrote their own yet: they are the ones suggested for the level. */
  is_suggested: boolean
}

export interface Overview {
  today: Day
  ledger: Ledger & { setup_step: number; setup_completed: boolean }
  free: Free | null
  cycle: Cycle
  closing: EndedWeek | null
  adjustment: Adjustment | null
  pay: Pay | null
  accounts: Account[]
  categories: Category[]
  envelopes: Envelope[]
  debts: Debt[]
  agenda: Commitment[]
  benefits: Benefit[]
  wishes: WishItem[]
  fx: FxQuote[]
  spending: { total_cents: number; unplanned_cents: number }
  indicators: Indicators | null
  level: Level | null
  allocation: Allocation | null
  allocation_rules: AllocationRules | null
  baseline: Baseline | null
  business: Business | null
}

/** 4.3: per week, the first closed weeks against the last ones. */
export interface Baseline {
  closed_weeks: number
  weeks: number
  goal_percent: number
  start: { unplanned_cents: number; interest_cents: number } | null
  recent: { unplanned_cents: number; interest_cents: number } | null
  change_percent: number | null
}

export interface Movement {
  id: number
  occurred_on: Day
  type: string
  title: string
  amount_cents: number
  direction: 'in' | 'out' | 'neutral'
  account: { id: number; name: string } | null
  category: { id: number; name: string } | null
  parts: { name: string; cents: number }[]
  original: { cents: number; currency: string; rate: string; rate_on: Day | null; source: string | null } | null
  planned: boolean | null
  note: string | null
  installment_months: number | null
  voided: boolean
  void_reason: string | null
  editable: boolean
  voidable: boolean
}

export interface Statement {
  id: number
  cut_on: Day
  due_on: Day
  statement_balance_cents: number
  minimum_payment_cents: number | null
  no_interest_payment_cents: number
  planned_payment_cents: number | null
  interest_cents: number
  interest_vat_cents: number
  fees_cents: number
  credit_limit_cents: number | null
}

export interface InstallmentPlan {
  id: number
  description: string | null
  monthly_cents: number
  billed_count: number
  months: number
  remaining_cents: number
  ends_on: Day
}

export interface DebtDetail {
  statements: Statement[]
  available_cents: number | null
  installment_plans: InstallmentPlan[]
  interest: { days: number; average_cents: number; interest_cents: number; vat_cents: number } | null
  movements: Movement[]
}

/** NIV-04: the totals of one month of the history. */
export interface MonthSummary {
  month: string
  income_cents: number
  expenses_cents: number
  result_cents: number
  spent_cents: number
  unplanned_cents: number
  unplanned_percent: number | null
  /** Only in the personal ledger. */
  savings_percent: number | null
  interest_cents: number
  debt_cents: number
  net_worth_cents: number
}

export interface StatementItem {
  id: number
  name: string
  cents: number
  one_off: boolean
}

/** EST-01 to EST-03, LIB-05: the numbers of a month (api/app/Services/Statements). */
export interface Statements {
  month: string
  from: Day
  to: Day
  is_current: boolean
  first_month: string | null
  balance: {
    on: Day
    assets: { group: string; cents: number }[]
    liabilities: { group: string; cents: number }[]
    assets_cents: number
    liabilities_cents: number
    net_worth_cents: number
    /** What the business is worth; only in the personal ledger. */
    business_cents: number | null
    total_cents: number
  }
  income_statement: {
    income: StatementItem[]
    expenses: StatementItem[]
    income_cents: number
    expenses_cents: number
    result_cents: number
    spent_cents: number
    unplanned_cents: number
    one_off_cents: number
    operating_cents: number
  }
  cash_flow: { opening_cents: number; lines: { type: string; cents: number }[]; closing_cents: number }
  previous: MonthSummary | null
  history: MonthSummary[]
  /** NEG-05: how much of the one-off investments the business has paid back; only in the business ledger. */
  recovery: { since: string; invested_cents: number; recovered_cents: number; percent: number; months_left: number | null } | null
}

/** NEG-04: a client of the business and its subscription without VAT. */
export interface Client {
  id: number
  name: string
  monthly_cents: number | null
  started_on: Day
  ended_on: Day | null
  active: boolean
}

export interface ClientBoard {
  clients: Client[]
  mrr_cents: number
  active: number
  new_cents: number
  lost_cents: number
  billed_cents: number
  history: { month: string; mrr_cents: number }[]
}

/** INV-01, INV-02: an investment, a retirement or a housing account. */
export interface Investment {
  id: number
  name: string
  type: 'investment' | 'retirement' | 'housing'
  institution: string | null
  deductible: boolean
  value_cents: number
  contributed_cents: number
  gain_cents: number
  nominal_percent: number | null
  real_percent: number | null
  since: Day | null
  valued_on: Day | null
}

export interface WealthGoal {
  id: number
  name: string
  account_id: number
  account: string
  target_cents: number
  target_on: Day | null
  saved_cents: number
  percent: number
  weekly_cents: number | null
  reached: boolean
}

export interface WealthDebt {
  id: number
  name: string
  type: DebtType
  owed_cents: number
  cat: string | null
  productive: boolean
  checked_on: Day | null
}

/** Fase 3 · Patrimonio (INV-01 to INV-07). */
export interface Wealth {
  investments: Investment[]
  retirement: { year: number; deductible_cents: number; income_cents: number; cap_cents: number; uma_cap_cents: number; left_cents: number; months: number }
  goals: WealthGoal[]
  passive: { monthly_cents: number; essential_monthly_cents: number; crossing_percent: number | null; months: number; sources: { id: number; name: string; monthly_cents: number }[] }
  debts: WealthDebt[]
  worst_case_months: number
  udi: { on: Day; value: string } | null
}

/** COM-09: a debt already paid off and closed. */
export interface PaidOffDebt {
  id: number
  name: string
  type: DebtType
  from: Day | null
  paid_off_on: Day
  original_cents: number
  paid_cents: number
  cost_cents: number
  cost_percent: number | null
}
