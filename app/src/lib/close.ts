import { formatMoney, parseMoney } from './money'
import type { Account, WeekFigures } from './types'

export interface BankRow {
  account: Account
  /** What the bank says, or null while it is not an amount yet. */
  cents: number | null
  /** Bank minus app: negative when the bank has less. */
  difference: number
}

/** The balances to confirm before a week is closed (CIE-04): the same accounts the server asks for. */
export function bankRows(accounts: readonly Account[], typed: Readonly<Record<number, string>>): BankRow[] {
  return accounts.filter((account) => account.for_living || account.liquid).map((account) => {
    const text = typed[account.id]
    const cents = text === undefined ? account.balance_cents : parseMoney(text)
    return { account, cents, difference: cents === null ? 0 : cents - account.balance_cents }
  })
}

/** What was corrected in weeks already closed, in words; null when nothing was (TC-027). */
export function lateChanges(late: WeekFigures): string | null {
  const parts = [
    change(late.spent_cents, 'gastado'),
    change(late.unplanned_cents, 'sin planear'),
    change(late.debt_paid_cents, 'abonado a deuda'),
  ].filter((part) => part !== null)
  return parts.length === 0 ? null : parts.join(', ')
}

function change(cents: number, what: string): string | null {
  return cents === 0 ? null : `${formatMoney(Math.abs(cents))} ${cents < 0 ? 'menos' : 'más'} ${what}`
}
