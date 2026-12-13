import { createContext, useContext } from 'react'
import type { LedgerType, Overview } from '../lib/types'

export interface LedgerState {
  type: LedgerType
  /** Data of the current ledger; null while the first load is on its way. */
  overview: Overview | null
  failure: string | null
  /** Path of the current ledger in the API. */
  url: string
  switchTo: (type: LedgerType) => void
  /** Reads the current ledger again, after a write or when coming back to the app. */
  refresh: () => Promise<Overview>
  /** Data of the other ledger, for movements that touch both. */
  peek: (type: LedgerType) => Promise<Overview>
  /** Path in the API of either ledger. */
  urlOf: (type: LedgerType) => string
}

export const LedgerContext = createContext<LedgerState | null>(null)

export function useLedgerState(): LedgerState {
  const value = useContext(LedgerContext)
  if (value === null) throw new Error('useLedgerState needs a LedgerProvider.')
  return value
}

/** For everything that only renders once the overview is loaded. */
export function useOverview(): LedgerState & { overview: Overview } {
  const state = useLedgerState()
  if (state.overview === null) throw new Error('useOverview needs a loaded overview.')
  return state as LedgerState & { overview: Overview }
}
