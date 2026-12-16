import { sum } from './money'
import type { Account, Category, Commitment, Debt, Envelope, Free, Overview } from './types'

/**
 * The same rules as the engine (RN-01, RN-02, RN-05, RN-13), applied to data already on the phone, so
 * "¿Me alcanza?" answers while the person types (ALC-01, NFR-02). The server stays the authority.
 */

/** Essential money still set aside this cycle for a category. */
export function essentialPending(category: Category): number {
  return Math.max((category.weekly_budget_cents ?? 0) - category.spent_cents, 0)
}

/** What is left of the weekly cap; null when the category has none (RN-11). */
export function capLeft(category: Category): number | null {
  return category.weekly_cap_cents === null ? null : category.weekly_cap_cents - category.spent_cents
}

/** RN-13: essential or inside its cap is planned; anything else is improvised until told otherwise. */
export function plannedByDefault(category: Category, cents: number): boolean {
  if (category.essential) return true
  const left = capLeft(category)
  return left !== null && cents <= left
}

/** Change in the free amount from spending on a category (negative: there is less). */
export function expenseEffect(category: Category | null, account: Account | null, cents: number, installments = false): number {
  const leavesFree = account === null || account.for_living || account.type === 'credit_card'
  const fromReserve = category === null ? 0 : Math.min(cents, essentialPending(category))
  // Installments only weigh when a statement bills them (RN-05).
  return (leavesFree && !installments ? -cents : 0) + fromReserve
}

export interface Verdict {
  freeAfter: number
  capAfter: number | null
}

export function canAfford(free: Free, category: Category | null, account: Account | null, cents: number): Verdict {
  const left = category === null ? null : capLeft(category)
  return {
    freeAfter: free.free_cents + expenseEffect(category, account, cents),
    capAfter: left === null ? null : left - cents,
  }
}

/** What the free amount already keeps for a debt until payday: its commitments or its card reserve. */
export function reservedForDebt(overview: Overview, debt: Debt): number {
  const own = new Set(overview.agenda.filter((c) => c.debt_id === debt.id).map((c) => c.id))
  return sum(overview.free?.lines ?? [], (line) => {
    if (line.group === 'card') return line.debt_id === debt.id ? line.cents : 0
    return line.group === 'due' && own.has(line.scheduled_payment_id) ? line.cents : 0
  })
}

/**
 * Where a debt payment comes from: what was already reserved, then the chosen envelope, then the free
 * amount, so the same peso never counts twice (RN-01).
 */
export function debtPaymentSources(overview: Overview, debt: Debt, cents: number, envelope: Envelope | null): { reserved: number; envelope: number; free: number } {
  const reserved = Math.min(cents, reservedForDebt(overview, debt))
  const fromEnvelope = Math.min(cents - reserved, Math.max(envelope?.balance_cents ?? 0, 0))
  return { reserved, envelope: fromEnvelope, free: cents - reserved - fromEnvelope }
}

export type Suggestion =
  | { kind: 'release'; envelope: Envelope; cents: number; covers: boolean }
  | { kind: 'reserve'; account: Account; cents: number; covers: boolean }
  | { kind: 'postpone'; commitment: Commitment }
  | { kind: 'none' }

/**
 * MOT-03: one concrete move for a shortfall. Extra debt payments and goals can wait a week; then the
 * reserve; then the largest payment that can be talked over.
 */
export function suggestMove(overview: Overview): Suggestion {
  const short = -(overview.free?.free_cents ?? 0)
  if (short <= 0) return { kind: 'none' }

  const order = { debt_extra: 0, goal: 1, custom: 2, charity: 3 }
  const envelopes = overview.envelopes.filter((e) => e.balance_cents > 0 && e.currency === 'MXN')
    .sort((a, b) => Number(b.balance_cents >= short) - Number(a.balance_cents >= short) || order[a.type] - order[b.type])
  if (envelopes.length > 0) {
    const cents = Math.min(short, envelopes[0].balance_cents)
    return { kind: 'release', envelope: envelopes[0], cents, covers: cents >= short }
  }

  const reserve = overview.accounts.filter((a) => !a.for_living && a.liquid && a.currency === 'MXN' && a.balance_cents > 0)
    .sort((a, b) => b.balance_cents - a.balance_cents)[0]
  if (reserve !== undefined) {
    const cents = Math.min(short, reserve.balance_cents)
    return { kind: 'reserve', account: reserve, cents, covers: cents >= short }
  }

  const payday = overview.cycle.next_payday ?? overview.today
  const flexible = overview.agenda.filter((c) => !c.payroll_deducted && c.due_on <= payday && !c.overdue)
    .sort((a, b) => Number(a.essential) - Number(b.essential) || b.remaining_cents - a.remaining_cents)[0]
  return flexible === undefined ? { kind: 'none' } : { kind: 'postpone', commitment: flexible }
}

/** CAT from which a debt counts as expensive (docs/METODO.md, level 3). */
export const EXPENSIVE_CAT = 30

/** Share of a debt already paid; null when nobody said how much it started with. */
export function paidPercent(debt: Debt): number | null {
  if (debt.original_cents === null || debt.original_cents <= 0) return null
  return Math.max(0, Math.min(100, Math.round(((debt.original_cents - debt.balance_cents) / debt.original_cents) * 100)))
}

/** What a group of commitments takes out of the pocket, in MXN: payroll deductions never do (RN-06). */
export function dueTotal(overview: Overview, commitments: Commitment[]): number {
  return sum(commitments, (commitment) => (commitment.payroll_deducted ? 0 : inMxn(overview, commitment.remaining_cents, commitment.currency)))
}

function inMxn(overview: Overview, cents: number, currency: string): number {
  if (currency === 'MXN') return cents
  return Math.round(cents * Number(overview.fx.find((quote) => quote.currency === currency)?.rate ?? 0))
}

/** Categories in the order people use them, with the engine's own ones left out (MOV-02). */
export function expenseCategories(overview: Overview): Category[] {
  return overview.categories.filter((c) => c.kind === 'expense' && c.system_key === null)
    .map((category, position) => ({ category, position }))
    .sort((a, b) => b.category.uses - a.category.uses || a.position - b.position)
    .map(({ category }) => category)
}

/** Accounts an expense can come from: what is for living first, then cards, then the rest with money. */
export function spendingAccounts(overview: Overview): Account[] {
  const rank = (a: Account): number => (a.for_living ? 0 : a.type === 'credit_card' ? 1 : 2)
  return overview.accounts.filter((a) => !['loan', 'payable', 'receivable', 'investment', 'retirement', 'housing'].includes(a.type))
    .sort((a, b) => rank(a) - rank(b) || a.id - b.id)
}

/** Accounts with money of one's own. */
export function moneyAccounts(overview: Overview): Account[] {
  return overview.accounts.filter((a) => !['credit_card', 'loan', 'payable'].includes(a.type))
    .sort((a, b) => Number(b.for_living) - Number(a.for_living) || a.id - b.id)
}
