import { createContext, useContext } from 'react'
import type { PendingExpense } from '../lib/pending'
import type { Account, Benefit, Category, Client, ClosedWeek, Commitment, Debt, Envelope, Investment, Movement, Statement, WealthDebt, WealthGoal, WishItem } from '../lib/types'

/** Every sheet the app can open, with what it needs to start. */
export type SheetRequest =
  | { kind: 'breakdown' }
  | { kind: 'record'; payment?: Commitment; movement?: Movement; wish?: WishItem }
  | { kind: 'afford' }
  | { kind: 'debtPayment'; debtId?: number; payment?: Commitment }
  | { kind: 'payday' }
  | { kind: 'paySchedule' }
  | { kind: 'movePayday' }
  | { kind: 'commitment'; commitment?: Commitment }
  | { kind: 'account'; account?: Account; reserve?: boolean; longTerm?: boolean }
  | { kind: 'reconcile'; account: Pick<Account, 'id' | 'name' | 'currency' | 'balance_cents'>; owed?: boolean; target?: number }
  | { kind: 'debt'; debt?: Debt }
  | { kind: 'statement'; debt: Debt; statement?: Statement }
  | { kind: 'envelope'; envelope?: Envelope }
  | { kind: 'category'; category?: Category }
  | { kind: 'client'; client?: Client }
  | { kind: 'valuation'; investment: Pick<Investment, 'id' | 'name' | 'value_cents'> }
  | { kind: 'wealthGoal'; goal?: WealthGoal }
  | { kind: 'debtReview'; debt: WealthDebt }
  | { kind: 'benefit'; benefit?: Benefit }
  | { kind: 'wish'; wish?: WishItem }
  | { kind: 'pending'; item: PendingExpense }
  | { kind: 'rate' }
  | { kind: 'incomeTax' }
  | { kind: 'allocate' }
  | { kind: 'allocationRules' }
  | { kind: 'businessSplit' }
  | { kind: 'movement'; movement: Movement }
  | { kind: 'week'; week: ClosedWeek }
  | { kind: 'businessRecord'; mode: 'sale' | 'expense'; payment?: Commitment }
  | { kind: 'taxes' }
  | { kind: 'ownerTransfer'; mode: 'draw' | 'contribute' }
  | { kind: 'eraseExamples' }

export interface UiState {
  sheet: { id: number; request: SheetRequest; closing: boolean } | null
  open: (sheet: SheetRequest) => void
  close: () => void
  toast: (message: string) => void
  /** Grows after every write, so lists that load on their own know they changed. */
  version: number
  bump: () => void
}

export const UiContext = createContext<UiState | null>(null)

export function useUi(): UiState {
  const value = useContext(UiContext)
  if (value === null) throw new Error('useUi needs a UiProvider.')
  return value
}
