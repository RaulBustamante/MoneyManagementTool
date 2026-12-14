import { formatMoney, sum } from './money'
import type { Account, Allocation, AllocationRules, Destination, Free, Level } from './types'

/** Where each share of the pay goes, in the words of the app (RN-14). */
export const DESTINATIONS: Record<Destination, { name: string; detail: string }> = {
  debt_extra: { name: 'Abono extra a deuda', detail: 'se aparta' },
  reserve_transfer: { name: 'Colchón', detail: 'a tu reserva' },
  weekly_cap: { name: 'Para ti', detail: 'tope de la semana' },
  charity: { name: 'Caridad', detail: 'se aparta' },
  keep_free: { name: 'Imprevistos', detail: 'se queda libre' },
}

/** A cap and what is kept for the unexpected are still free money (RN-11). */
const LEAVES_FREE: readonly Destination[] = ['debt_extra', 'reserve_transfer', 'charity']

/** Accounts where the reserve can live: apart from the ones for living, and usable the same day. */
export function reserveAccounts(accounts: readonly Account[]): Account[] {
  return accounts.filter((account) => !account.for_living && account.liquid && account.currency === 'MXN' && !['credit_card', 'loan', 'payable'].includes(account.type))
}

/** What is free once the allocation is confirmed. Without an account, the share of the reserve stays. */
export function freeAfterAllocation(free: Free, allocation: Allocation, hasReserveAccount: boolean): number {
  return free.free_cents - sum(allocation.lines, (line) => (
    LEAVES_FREE.includes(line.to) && (line.to !== 'reserve_transfer' || hasReserveAccount) ? line.cents : 0
  ))
}

export function committedCents(allocation: Allocation): number {
  return allocation.due_payments_cents + allocation.card_reserve_cents + allocation.essential_pending_cents
}

/** There is money of the pay that still has no destination. */
export function isWaiting(allocation: Allocation | null): allocation is Allocation & { allocated: false } {
  return allocation !== null && !allocation.allocated && allocation.rest_cents !== 0
}

/** What the reserve got from this pay, only when it really had an account to go to. */
export function movedToReserve(allocation: Allocation | null): number {
  if (allocation === null || !allocation.allocated) return 0
  const line = allocation.lines.find((candidate) => candidate.to === 'reserve_transfer')
  return line?.account_id === undefined ? 0 : line.cents
}

/** "40 %" as typed back to basis points; null while it is not a whole percentage. */
export function parsePercent(text: string): number | null {
  const clean = text.replace('%', '').trim()
  return /^\d{1,3}$/.test(clean) && Number(clean) <= 100 ? Number(clean) * 100 : clean === '' ? 0 : null
}

/** How far the percentages are from adding up to 100; null when they do. */
export function percentsMissing(shares: readonly number[]): string | null {
  const left = 100 - sum(shares, (bp) => bp) / 100
  if (left === 0) return null
  return left > 0 ? `Falta repartir ${left} %.` : `Te pasaste ${-left} %.`
}

/**
 * ONB-03: a bonus goes whole to what the level asks for: the reserve or the most expensive debt. A
 * level that was lost goes first (RN-15).
 */
export function benefitDestination(level: Level | null): 'reserve_transfer' | 'debt_extra' {
  return (level?.recover ?? level?.current) === 3 ? 'debt_extra' : 'reserve_transfer'
}

/** "Reparto listo. Hoy pasa $850.03 a Colchón en tu banco." */
export function allocatedText(allocation: Allocation | null, rules: AllocationRules | null, accounts: readonly Account[]): string {
  const cents = movedToReserve(allocation)
  const account = accounts.find((candidate) => candidate.id === rules?.reserve_account_id)
  return cents === 0 || account === undefined ? 'Reparto listo.' : `Reparto listo. Hoy pasa ${formatMoney(cents)} a ${account.name} en tu banco.`
}
